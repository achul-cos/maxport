import 'server-only';
import { missingAnswers } from '@/lib/compliance/finalizer';
import { getEngine } from '@/lib/compliance/engine-factory';
import { ComplianceEngineError, ScreeningNotAvailableError } from '@/lib/compliance/types';
import { createAdminClient } from '@/lib/supabase/admin';
import type { ExportSession } from '@/lib/types';
import { findCategory, isSelectable } from '@/lib/compliance/catalog';

/**
 * Writes to export_sessions. These go through the service role on purpose:
 * browsers may only autosave `answers` (column privileges, see the migration),
 * so `questions`, `result` and `status` can only ever come from this file.
 * Every function takes the already-authenticated user's id and scopes by it.
 */

export type SessionResult<T = void> =
  | { ok: true; value: T }
  | { ok: false; error: string; field?: string; notFound?: true };

/** ProductScreeningController::store */
export async function createSession(userId: string, categoryKey: string, material: string): Promise<SessionResult<string>> {
  const category = findCategory(categoryKey);

  if (!category || !isSelectable(categoryKey, material)) {
    return {
      ok: false,
      field: 'material',
      error: `${material} isn't available for screening yet — the rule engine currently only covers USB-C cables.`,
    };
  }

  let questions;
  let engineName;

  try {
    const { engine, name } = getEngine();
    engineName = name;
    ({ questions } = await engine.generateQuestionnaire(category.key, category.name, material));
  } catch (error) {
    if (error instanceof ScreeningNotAvailableError) {
      return { ok: false, field: 'material', error: `${material} isn't available for screening yet.` };
    }

    console.error('[sessions] could not generate questionnaire', error);

    return { ok: false, field: 'material', error: "Couldn't prepare the questionnaire right now. Please try again in a moment." };
  }

  const { data, error } = await createAdminClient()
    .from('export_sessions')
    .insert({
      user_id: userId,
      category_key: category.key,
      category_name: category.name,
      material,
      status: 'in_progress',
      questions,
      answers: {},
      engine: engineName,
    })
    .select('id')
    .single<{ id: string }>();

  if (error || !data) {
    console.error('[sessions] insert failed', error);

    return { ok: false, field: 'material', error: "Couldn't start the session right now. Please try again in a moment." };
  }

  return { ok: true, value: data.id };
}

/**
 * ExportSessionFinalizer::finalize + the checks around it in
 * ProductScreeningController::submit. Idempotent: an already-completed session
 * is left alone.
 */
export async function finalizeSession(userId: string, sessionId: string, answers?: Record<string, unknown>): Promise<SessionResult> {
  const admin = createAdminClient();

  const { data: session } = await admin
    .from('export_sessions')
    .select('*')
    .eq('id', sessionId)
    .eq('user_id', userId)
    .maybeSingle<ExportSession>();

  if (!session) return { ok: false, error: 'Session not found.', notFound: true };
  if (session.status === 'completed') return { ok: true, value: undefined };

  const finalAnswers = answers ?? session.answers;

  if (missingAnswers(session.questions, finalAnswers).length > 0) {
    return { ok: false, field: 'submit', error: 'Please answer every question before submitting.' };
  }

  let verdict;

  try {
    const { engine } = getEngine();
    verdict = await engine.evaluate(session.category_key, session.category_name, session.material, session.questions, finalAnswers);
  } catch (error) {
    if (!(error instanceof ComplianceEngineError)) console.error('[sessions] evaluate failed', error);
    else console.error('[sessions] engine error', error);

    return { ok: false, field: 'submit', error: "Couldn't score your submission right now. Please try again in a moment." };
  }

  const { error } = await admin
    .from('export_sessions')
    .update({ answers: finalAnswers, result: verdict, status: 'completed', submitted_at: new Date().toISOString() })
    .eq('id', sessionId)
    .eq('user_id', userId)
    .eq('status', 'in_progress');

  if (error) {
    console.error('[sessions] finalize update failed', error);

    return { ok: false, field: 'submit', error: "Couldn't score your submission right now. Please try again in a moment." };
  }

  return { ok: true, value: undefined };
}

/** Saves answers without scoring (a guest's final submit, before they have an account). */
export async function saveAnswers(userId: string, sessionId: string, answers: Record<string, unknown>): Promise<boolean> {
  const { error, count } = await createAdminClient()
    .from('export_sessions')
    .update({ answers }, { count: 'exact' })
    .eq('id', sessionId)
    .eq('user_id', userId)
    .eq('status', 'in_progress');

  return !error && (count ?? 0) > 0;
}
