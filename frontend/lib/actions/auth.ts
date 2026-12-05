'use server';

import { headers } from 'next/headers';
import { redirect } from 'next/navigation';
import { z } from 'zod';
import { claimRememberedGuest, rememberGuest } from '@/lib/guest';
import { verifyRecaptcha } from '@/lib/recaptcha';
import { isUuid, safeNext } from '@/lib/redirects';
import { finalizeSession } from '@/lib/sessions';
import { createClient } from '@/lib/supabase/server';
import type { FormState } from '@/lib/types';

/**
 * Replaces the Laravel Auth controllers (RegisteredUserController,
 * AuthenticatedSessionController, SocialiteController, PasswordResetLinkController,
 * NewPasswordController). Supabase Auth does the credential work; this file adds
 * what MAXPORT layers on top: reCAPTCHA, and handing a guest's questionnaire
 * over to the account they just signed in to (lib/guest.ts).
 */

const email = z.email('Enter a valid email address.').max(255);

const registerSchema = z
  .object({
    name: z.string().trim().min(1, 'Enter your name.').max(255),
    email,
    password: z.string().min(8, 'The password must be at least 8 characters.').max(72, 'The password may not be greater than 72 characters.'),
    password_confirmation: z.string(),
  })
  .refine((v) => v.password === v.password_confirmation, {
    path: ['password_confirmation'],
    message: 'The password confirmation does not match.',
  });

const loginSchema = z.object({ email, password: z.string().min(1, 'Enter your password.') });

const fieldErrors = (error: z.ZodError) => z.flattenError(error).fieldErrors as Record<string, string[]>;

/** Public origin of this deployment, for OAuth / email links. */
async function siteOrigin(): Promise<string> {
  if (process.env.NEXT_PUBLIC_SITE_URL) return process.env.NEXT_PUBLIC_SITE_URL.replace(/\/$/, '');

  const h = await headers();
  const host = h.get('x-forwarded-host') ?? h.get('host') ?? 'localhost:3000';
  const proto = h.get('x-forwarded-proto') ?? (host.startsWith('localhost') || host.startsWith('127.') ? 'http' : 'https');

  return `${proto}://${host}`;
}

/**
 * Runs after ANY successful sign-in/sign-up: hands the guest's sessions over,
 * then lands the user where they were going — straight on their result when
 * they came from the end of the questionnaire (ExportSessionFinalizer::claimPending).
 */
async function afterAuthentication(userId: string, destination: { next?: unknown; pending?: unknown }): Promise<never> {
  await claimRememberedGuest(userId);

  if (isUuid(destination.pending)) {
    const result = await finalizeSession(userId, destination.pending);

    // Scored, or claimed-but-not-scored: either way the session page is the
    // right place (an unscored one lets them press Submit again).
    if (result.ok || !result.notFound) redirect(`/products/${destination.pending}`);
  }

  redirect(safeNext(destination.next));
}

export async function register(_state: FormState, formData: FormData): Promise<FormState> {
  const parsed = registerSchema.safeParse(Object.fromEntries(formData));

  if (!parsed.success) return { errors: fieldErrors(parsed.error) };

  const captcha = await verifyRecaptcha(formData.get('g-recaptcha-response'));

  if (!captcha.ok) return { errors: { captcha: [captcha.error] } };

  await rememberGuest();

  const supabase = await createClient();
  const { data, error } = await supabase.auth.signUp({
    email: parsed.data.email.toLowerCase(),
    password: parsed.data.password,
    options: { data: { name: parsed.data.name } },
  });

  if (error) {
    if (error.code === 'user_already_exists' || error.code === 'email_exists') {
      return { errors: { email: ['The email has already been taken.'] } };
    }

    if (error.code === 'weak_password') return { errors: { password: [error.message] } };

    console.error('[auth] sign up failed', error);

    return { message: "We couldn't create your account right now. Please try again in a moment." };
  }

  // No session means the project requires email confirmation first.
  if (!data.session || !data.user) {
    return { ok: true, message: 'Check your email to confirm your account, then sign in.' };
  }

  return afterAuthentication(data.user.id, { next: formData.get('next'), pending: formData.get('pending') });
}

export async function login(_state: FormState, formData: FormData): Promise<FormState> {
  const parsed = loginSchema.safeParse(Object.fromEntries(formData));

  if (!parsed.success) return { errors: fieldErrors(parsed.error) };

  const captcha = await verifyRecaptcha(formData.get('g-recaptcha-response'));

  if (!captcha.ok) return { errors: { captcha: [captcha.error] } };

  await rememberGuest();

  const supabase = await createClient();
  const { data, error } = await supabase.auth.signInWithPassword({
    email: parsed.data.email.toLowerCase(),
    password: parsed.data.password,
  });

  if (error || !data.user) {
    if (error && error.status && error.status >= 500) console.error('[auth] sign in failed', error);

    // Same wording as Laravel's auth.failed — never say which half was wrong.
    return { errors: { email: ['These credentials do not match our records.'] } };
  }

  return afterAuthentication(data.user.id, { next: formData.get('next'), pending: formData.get('pending') });
}

/** Starts Google sign-in (SocialiteController::redirect). Finished by app/auth/callback/route.ts. */
export async function signInWithGoogle(formData: FormData): Promise<void> {
  await rememberGuest();

  const callback = new URL('/auth/callback', await siteOrigin());
  const next = formData.get('next');
  const pending = formData.get('pending');

  if (typeof next === 'string') callback.searchParams.set('next', safeNext(next));
  if (isUuid(pending)) callback.searchParams.set('pending', pending);

  const supabase = await createClient();
  const { data, error } = await supabase.auth.signInWithOAuth({
    provider: 'google',
    options: { redirectTo: callback.toString() },
  });

  if (error || !data.url) {
    console.error('[auth] google sign in could not start', error);
    redirect('/login?error=google');
  }

  redirect(data.url);
}

export async function signOut(): Promise<void> {
  const supabase = await createClient();
  await supabase.auth.signOut();

  redirect('/');
}

export async function requestPasswordReset(_state: FormState, formData: FormData): Promise<FormState> {
  const parsed = z.object({ email }).safeParse(Object.fromEntries(formData));

  if (!parsed.success) return { errors: fieldErrors(parsed.error) };

  const supabase = await createClient();
  const redirectTo = new URL('/auth/callback', await siteOrigin());
  redirectTo.searchParams.set('next', '/reset-password');

  const { error } = await supabase.auth.resetPasswordForEmail(parsed.data.email.toLowerCase(), {
    redirectTo: redirectTo.toString(),
  });

  if (error) console.error('[auth] password reset email failed', error);

  // Deliberately identical whether or not the address exists.
  return { ok: true, message: 'If that address has an account, we have emailed a password reset link.' };
}

const resetSchema = z
  .object({
    password: z.string().min(8, 'The password must be at least 8 characters.').max(72),
    password_confirmation: z.string(),
  })
  .refine((v) => v.password === v.password_confirmation, {
    path: ['password_confirmation'],
    message: 'The password confirmation does not match.',
  });

/** NewPasswordController: runs with the short-lived recovery session from the emailed link. */
export async function resetPassword(_state: FormState, formData: FormData): Promise<FormState> {
  const parsed = resetSchema.safeParse(Object.fromEntries(formData));

  if (!parsed.success) return { errors: fieldErrors(parsed.error) };

  const supabase = await createClient();
  const {
    data: { user },
  } = await supabase.auth.getUser();

  if (!user || user.is_anonymous) {
    return { message: 'This password reset link is invalid or has expired. Request a new one.' };
  }

  const { error } = await supabase.auth.updateUser({ password: parsed.data.password });

  if (error) {
    if (error.code === 'weak_password' || error.code === 'same_password') return { errors: { password: [error.message] } };

    console.error('[auth] password reset failed', error);

    return { message: "We couldn't reset your password right now. Please try again." };
  }

  await supabase.auth.signOut();

  redirect('/login?status=password-reset');
}
