import { NextResponse, type NextRequest } from 'next/server';
import { claimRememberedGuest } from '@/lib/guest';
import { isUuid, safeNext } from '@/lib/redirects';
import { finalizeSession } from '@/lib/sessions';
import { createClient } from '@/lib/supabase/server';

/**
 * Where Supabase sends the browser back to after Google sign-in and after the
 * password-reset email link (SocialiteController::callback). Exchanges the
 * one-time code for a session, then does what afterAuthentication() does for
 * password logins.
 */
export async function GET(request: NextRequest) {
  const { searchParams, origin } = request.nextUrl;
  const code = searchParams.get('code');
  const next = safeNext(searchParams.get('next'));
  const pending = searchParams.get('pending');

  if (!code) return NextResponse.redirect(`${origin}/login?error=callback`);

  const supabase = await createClient();
  const { data, error } = await supabase.auth.exchangeCodeForSession(code);

  if (error || !data.user) {
    console.error('[auth] code exchange failed', error);

    return NextResponse.redirect(`${origin}/login?error=callback`);
  }

  // A password-reset link must land on the form, not trigger a guest hand-over.
  if (next !== '/reset-password') {
    await claimRememberedGuest(data.user.id);

    if (isUuid(pending)) {
      const result = await finalizeSession(data.user.id, pending);

      if (result.ok || !result.notFound) return NextResponse.redirect(`${origin}/products/${pending}`);
    }
  }

  return NextResponse.redirect(`${origin}${next}`);
}
