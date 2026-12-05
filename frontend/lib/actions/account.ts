'use server';

import { redirect } from 'next/navigation';
import { z } from 'zod';
import { requireUser } from '@/lib/dal';
import { createAdminClient } from '@/lib/supabase/admin';
import { createClient } from '@/lib/supabase/server';
import { verifyPassword } from '@/lib/supabase/verify-password';
import type { FormState } from '@/lib/types';

/** Replaces ProfileController and Auth\PasswordController. */

const fieldErrors = (error: z.ZodError) => z.flattenError(error).fieldErrors as Record<string, string[]>;

const profileSchema = z.object({
  name: z.string().trim().min(1, 'Enter your name.').max(255),
  email: z.email('Enter a valid email address.').max(255),
});

export async function updateProfile(_state: FormState, formData: FormData): Promise<FormState> {
  const user = await requireUser('/profile');
  const parsed = profileSchema.safeParse(Object.fromEntries(formData));

  if (!parsed.success) return { errors: fieldErrors(parsed.error) };

  const supabase = await createClient();
  const email = parsed.data.email.toLowerCase();

  const { error: nameError } = await supabase.from('profiles').update({ name: parsed.data.name }).eq('id', user.id);

  if (nameError) {
    console.error('[account] profile update failed', nameError);

    return { message: "We couldn't save your profile right now. Please try again." };
  }

  if (email !== user.email?.toLowerCase()) {
    const { error } = await supabase.auth.updateUser({ email });

    if (error) {
      if (error.code === 'email_exists') return { errors: { email: ['The email has already been taken.'] } };

      console.error('[account] email change failed', error);

      return { message: "We couldn't change your email right now. Please try again." };
    }
  }

  return { ok: true, message: 'Saved.' };
}

const passwordSchema = z
  .object({
    current_password: z.string().optional(),
    password: z.string().min(8, 'The password must be at least 8 characters.').max(72),
    password_confirmation: z.string(),
  })
  .refine((v) => v.password === v.password_confirmation, {
    path: ['password_confirmation'],
    message: 'The password confirmation does not match.',
  });

export async function updatePassword(_state: FormState, formData: FormData): Promise<FormState> {
  const user = await requireUser('/profile');
  const parsed = passwordSchema.safeParse(Object.fromEntries(formData));

  if (!parsed.success) return { errors: fieldErrors(parsed.error) };

  // A Google-only account has no password yet, so there is nothing to confirm.
  if (user.hasPassword) {
    if (!parsed.data.current_password || !user.email || !(await verifyPassword(user.email, parsed.data.current_password))) {
      return { errors: { current_password: ['The password is incorrect.'] } };
    }
  }

  const supabase = await createClient();
  const { error } = await supabase.auth.updateUser({ password: parsed.data.password });

  if (error) {
    if (error.code === 'weak_password' || error.code === 'same_password') return { errors: { password: [error.message] } };

    console.error('[account] password update failed', error);

    return { message: "We couldn't update your password right now. Please try again." };
  }

  return { ok: true, message: 'Saved.' };
}

/**
 * ProfileController::destroy. Laravel confirmed with the current password; a
 * Google-only account has none, so it confirms by typing its own email.
 * Deleting the auth user cascades to the profile and every export session.
 */
export async function deleteAccount(_state: FormState, formData: FormData): Promise<FormState> {
  const user = await requireUser('/profile');
  const confirmation = String(formData.get('confirmation') ?? '');

  if (user.hasPassword) {
    if (!user.email || !(await verifyPassword(user.email, confirmation))) {
      return { errors: { confirmation: ['The password is incorrect.'] } };
    }
  } else if (confirmation.trim().toLowerCase() !== (user.email ?? '').toLowerCase()) {
    return { errors: { confirmation: ['Type your email address exactly to confirm.'] } };
  }

  const { error } = await createAdminClient().auth.admin.deleteUser(user.id);

  if (error) {
    console.error('[account] delete failed', error);

    return { message: "We couldn't delete your account right now. Please try again." };
  }

  const supabase = await createClient();
  await supabase.auth.signOut();

  redirect('/');
}
