import 'server-only';

/**
 * Verifies a Google reCAPTCHA v2 (checkbox) token (port of app/Rules/Recaptcha.php).
 *
 * A no-op (always passes) when CAPTCHA_SECRET_KEY isn't configured, so local
 * dev and CI never need real reCAPTCHA credentials. The widget itself is only
 * rendered when NEXT_PUBLIC_CAPTCHA_SITE_KEY is set.
 */
export async function verifyRecaptcha(token: unknown): Promise<{ ok: true } | { ok: false; error: string }> {
  const secret = process.env.CAPTCHA_SECRET_KEY;

  if (!secret) return { ok: true };

  if (typeof token !== 'string' || token === '') {
    return { ok: false, error: 'Please confirm the CAPTCHA before continuing.' };
  }

  try {
    const response = await fetch('https://www.google.com/recaptcha/api/siteverify', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ secret, response: token }),
      signal: AbortSignal.timeout(8000),
    });

    const body = (await response.json()) as { success?: boolean };

    if (response.ok && body.success) return { ok: true };
  } catch {
    // fall through to the failure below
  }

  return { ok: false, error: 'The CAPTCHA verification failed. Please try again.' };
}
