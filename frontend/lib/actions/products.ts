'use server';

import { redirect } from 'next/navigation';
import { z } from 'zod';
import { createSessionSchema } from '@/lib/compliance/catalog';
import { missingAnswers } from '@/lib/compliance/finalizer';
import { getExportSession } from '@/lib/dal';
import { isUuid } from '@/lib/redirects';
import { createSession, finalizeSession, saveAnswers } from '@/lib/sessions';
import { createClient } from '@/lib/supabase/server';
import type { FormState } from '@/lib/types';

/**
 * Replaces ProductScreeningController. The whole Category → Questionnaire flow
 * works for guests: a guest is an anonymous Supabase user, created on demand
 * here. Only the final submit needs a registered account.
 *
 * Autosave of partial answers (saveProgress) does not need an action: the
 * browser updates `answers` directly, which RLS + column privileges allow for
 * the owner's in-progress sessions and nothing else.
 */

/** Step 1 → creates the session and its questionnaire, then enters it (ProductScreeningController::store). */
export async function startScreening(_state: FormState, formData: FormData): Promise<FormState> {
  const parsed = createSessionSchema.safeParse(Object.fromEntries(formData));

  if (!parsed.success) return { errors: { material: ['Choose a category and a material to continue.'] } };

  const supabase = await createClient();
  let {
    data: { user },
  } = await supabase.auth.getUser();

  if (!user) {
    const { data, error } = await supabase.auth.signInAnonymously();

    if (error || !data.user) {
      console.error('[products] anonymous sign-in failed', error);

      return { message: "We couldn't start a session right now. Please try again in a moment." };
    }

    user = data.user;
  }

  const created = await createSession(user.id, parsed.data.category_key, parsed.data.material);

  if (!created.ok) return { errors: { [created.field ?? 'material']: [created.error] } };

  redirect(`/products/${created.value}`);
}

// Answers arrive as `answers[<question key>]` form fields, all strings — including
// '' for questions the user never reached, exactly like the Blade form.
const answersSchema = z.record(z.string().max(255), z.string().max(2000)).refine((a) => Object.keys(a).length <= 100, 'Too many answers.');

function readAnswers(formData: FormData): Record<string, string> {
  const answers: Record<string, string> = {};

  for (const [name, value] of formData.entries()) {
    const match = /^answers\[(.+)\]$/.exec(name);

    if (match && typeof value === 'string') answers[match[1]] = value;
  }

  return answers;
}

/**
 * Final submission (ProductScreeningController::submit). A registered user is
 * scored immediately. A guest has their answers saved and is sent to create an
 * account first; signing up finalizes this exact session (see
 * afterAuthentication in lib/actions/auth.ts).
 */
export async function submitScreening(sessionId: string, _state: FormState, formData: FormData): Promise<FormState> {
  if (!isUuid(sessionId)) redirect('/products/new');

  const supabase = await createClient();
  const {
    data: { user },
  } = await supabase.auth.getUser();

  if (!user) redirect('/products/new');

  const session = await getExportSession(sessionId); // RLS: only the owner's

  if (!session) redirect('/products/new');
  if (session.status === 'completed') redirect(`/products/${sessionId}`);

  const parsed = answersSchema.safeParse(readAnswers(formData));

  if (!parsed.success) return { errors: { submit: ['Please check your answers and try again.'] } };

  if (missingAnswers(session.questions, parsed.data).length > 0) {
    return { errors: { submit: ['Please answer every question before submitting.'] } };
  }

  if (user.is_anonymous) {
    if (!(await saveAnswers(user.id, sessionId, parsed.data))) {
      return { errors: { submit: ["We couldn't save your answers. Please try again."] } };
    }

    redirect(`/register?pending=${sessionId}&notice=guest-submitted`);
  }

  const result = await finalizeSession(user.id, sessionId, parsed.data);

  if (!result.ok) return { errors: { [result.field ?? 'submit']: [result.error] } };

  redirect(`/products/${sessionId}`);
}
