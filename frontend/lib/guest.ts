import 'server-only';
import { createHmac, timingSafeEqual } from 'node:crypto';
import { cookies } from 'next/headers';
import { createAdminClient } from '@/lib/supabase/admin';
import { createClient } from '@/lib/supabase/server';

/**
 * Guest → account hand-over (replaces ExportSessionFinalizer::claimPending and
 * the `guest_token` column).
 *
 * A guest is an anonymous Supabase user. When they register or log in they
 * become a *different* auth user, so the sessions they built must move. The
 * flow is the same for every way of authenticating (password, sign-up, Google):
 *
 *   1. before authenticating: rememberGuest()   -> signed, short-lived cookie
 *   2. after authenticating:  claimRememberedGuest(newUserId)
 *
 * The cookie is HMAC-signed so a browser can only ever claim the anonymous
 * user it was actually issued for; the SQL function public.claim_guest_sessions
 * additionally refuses unless the source is anonymous and the target registered.
 */

const COOKIE = 'maxport_guest';
const TTL_SECONDS = 15 * 60;

function secret(): string {
  const value = process.env.GUEST_CLAIM_SECRET ?? process.env.SUPABASE_SERVICE_ROLE_KEY;

  if (!value) throw new Error('Set GUEST_CLAIM_SECRET (or SUPABASE_SERVICE_ROLE_KEY) to sign guest hand-over cookies.');

  return value;
}

function sign(payload: string): string {
  return createHmac('sha256', secret()).update(payload).digest('base64url');
}

/** Exported for tests. */
export function encodeGuestToken(anonymousUserId: string, expiresAtSeconds: number): string {
  const payload = `${anonymousUserId}.${expiresAtSeconds}`;
  return `${payload}.${sign(payload)}`;
}

/** Exported for tests. Returns the anonymous user id, or null if forged/expired/malformed. */
export function decodeGuestToken(token: string, nowSeconds = Math.floor(Date.now() / 1000)): string | null {
  const parts = token.split('.');

  if (parts.length !== 3) return null;

  const [userId, expires, signature] = parts;
  const expected = Buffer.from(sign(`${userId}.${expires}`));
  const actual = Buffer.from(signature);

  if (expected.length !== actual.length || !timingSafeEqual(expected, actual)) return null;
  if (!/^\d+$/.test(expires) || Number(expires) < nowSeconds) return null;

  return userId;
}

/** Call BEFORE signing in / up. No-op unless the current user is an anonymous guest. */
export async function rememberGuest(): Promise<void> {
  const supabase = await createClient();
  const {
    data: { user },
  } = await supabase.auth.getUser();

  if (!user?.is_anonymous) return;

  const jar = await cookies();

  jar.set(COOKIE, encodeGuestToken(user.id, Math.floor(Date.now() / 1000) + TTL_SECONDS), {
    httpOnly: true,
    sameSite: 'lax',
    secure: process.env.NODE_ENV === 'production',
    path: '/',
    maxAge: TTL_SECONDS,
  });
}

/**
 * Call AFTER authenticating, with the id of the user who just signed in.
 * Moves the remembered guest's sessions to them and removes the guest user.
 * Never throws: a failed hand-over must not block signing in.
 */
export async function claimRememberedGuest(registeredUserId: string): Promise<number> {
  const jar = await cookies();
  const token = jar.get(COOKIE)?.value;

  if (!token) return 0;

  jar.delete(COOKIE);

  const guestId = decodeGuestToken(token);

  if (!guestId || guestId === registeredUserId) return 0;

  try {
    const admin = createAdminClient();
    const { data, error } = await admin.rpc('claim_guest_sessions', { from_user: guestId, to_user: registeredUserId });

    if (error) throw error;

    // Everything is moved; the anonymous user has nothing left worth keeping.
    await admin.auth.admin.deleteUser(guestId);

    return typeof data === 'number' ? data : 0;
  } catch (error) {
    console.error('[guest] could not hand over guest sessions', error);
    return 0;
  }
}
