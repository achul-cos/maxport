import { filled } from './php-compat';
import { evaluateTrigger, isParseableTrigger } from './trigger-evaluator';
import type { Answers, Question } from './types';

/**
 * Pure parts of app/Services/ExportSessionFinalizer.php. The persistence parts
 * (claiming a guest session, writing the result) live in the Server Actions
 * and Supabase — see lib/actions/.
 */

/**
 * Whether `question` should be shown/required given the answers gathered so
 * far. A question with no trigger, or a narrative one backend-ai didn't write
 * in the `attribute == value` grammar ("shipment setup", "classification
 * remains ambiguous"), always applies — there's no basis to invent a gate for
 * it. Only a trigger the evaluator can actually parse conditionally skips one.
 */
export function questionApplies(question: Pick<Question, 'trigger'>, answers: Answers): boolean {
  const trigger = question.trigger;

  // PHP's `! $trigger` is also true for the string "0".
  if (!trigger || trigger === '0' || !isParseableTrigger(trigger)) return true;

  return evaluateTrigger(trigger, answers);
}

/**
 * Keys of every applicable question in `questions` that `answers` doesn't yet
 * answer. A `boolean_plus_text` question additionally requires its
 * "{key}_detail" companion field.
 */
export function missingAnswers(questions: Question[], answers: Answers): string[] {
  const answer = (key: string): unknown => (Object.hasOwn(answers, key) ? answers[key] : undefined);

  return questions
    .filter((q) => questionApplies(q, answers))
    .filter((q) => {
      if (!filled(answer(q.key))) return true;

      if (q.type === 'boolean_plus_text') return !filled(answer(`${q.key}_detail`));

      return false;
    })
    .map((q) => q.key);
}
