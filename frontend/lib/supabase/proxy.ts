import { createServerClient } from '@supabase/ssr';
import { NextResponse, type NextRequest } from 'next/server';
import { supabaseAnonKey, supabaseUrl } from './env';

/** Pages that need a registered (non-guest) account. Mirrors the `auth` middleware group in routes/web.php. */
const PROTECTED = ['/dashboard', '/history', '/profile'];

/** Pages a signed-in user has no business seeing (Laravel's `guest` middleware). */
const GUEST_ONLY = ['/login', '/register', '/forgot-password'];

const matches = (pathname: string, prefixes: string[]) =>
  prefixes.some((p) => pathname === p || pathname.startsWith(`${p}/`));

/**
 * Refreshes the Supabase session cookies on every request and does the
 * *optimistic* redirects. This is a convenience, not the security boundary:
 * data access is enforced by RLS and by lib/dal.ts, which re-verify the user.
 */
export async function updateSession(request: NextRequest) {
  let response = NextResponse.next({ request });

  const supabase = createServerClient(supabaseUrl(), supabaseAnonKey(), {
    cookies: {
      getAll() {
        return request.cookies.getAll();
      },
      setAll(cookiesToSet) {
        for (const { name, value } of cookiesToSet) request.cookies.set(name, value);

        response = NextResponse.next({ request });

        for (const { name, value, options } of cookiesToSet) response.cookies.set(name, value, options);
      },
    },
  });

  // Must run right after creating the client: it is what refreshes the tokens.
  const { data } = await supabase.auth.getClaims();
  const claims = data?.claims;
  const registered = Boolean(claims) && claims?.is_anonymous !== true;

  const { pathname, search } = request.nextUrl;

  const redirectTo = (path: string, params?: Record<string, string>) => {
    const url = request.nextUrl.clone();
    url.pathname = path;
    url.search = '';
    for (const [k, v] of Object.entries(params ?? {})) url.searchParams.set(k, v);

    const redirect = NextResponse.redirect(url);
    // Carry over any refreshed session cookies.
    for (const cookie of response.cookies.getAll()) redirect.cookies.set(cookie);
    return redirect;
  };

  if (!registered && matches(pathname, PROTECTED)) {
    return redirectTo('/login', { next: pathname + search });
  }

  if (registered && matches(pathname, GUEST_ONLY)) {
    return redirectTo('/dashboard');
  }

  return response;
}
