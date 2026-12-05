export type Answers = Record<string, unknown>;

export interface QuestionOption {
  value: string;
  label: string;
}

/**
 * `type` is deliberately not a closed union: engines pass backend-ai's own
 * answer_type values through verbatim (boolean, text, number, integer, enum,
 * boolean_plus_text) and the questionnaire UI must be extended when a new one
 * appears rather than invent a fallback.
 *
 * `trigger` is a raw condition string ("attribute == value", possibly
 * narrative/non-parseable) — see trigger-evaluator.ts.
 */
export interface Question {
  key: string;
  label: string;
  type: string;
  trigger: string | null;
  reason: string | null;
  unit?: string;
  options?: QuestionOption[];
  source?: string;
}

export interface Questionnaire {
  questions: Question[];
}

export interface Issue {
  title: string;
  detail: string;
}

/**
 * 'pass' means "a candidate HS code was found", NOT "compliant"; 'fail' means
 * the answers didn't match the classification branch and need manual review.
 * Kept as pass/fail so dashboard stats and history badges need no vocabulary
 * of their own.
 */
export interface Verdict {
  verdict: 'pass' | 'fail';
  summary: string;
  issues: Issue[];
}

/**
 * Source of the questionnaire content and the compliance verdict (port of
 * app/Contracts/ComplianceEngine.php). Methods may be sync or async so an
 * LLM-backed engine can implement the same contract later.
 */
export interface ComplianceEngine {
  generateQuestionnaire(
    categoryKey: string,
    categoryName: string,
    material: string,
  ): Questionnaire | Promise<Questionnaire>;

  evaluate(
    categoryKey: string,
    categoryName: string,
    material: string,
    questions: Question[],
    answers: Answers,
  ): Verdict | Promise<Verdict>;
}

/** The requested category/material has no real questionnaire behind it yet ("Coming Soon"). */
export class ScreeningNotAvailableError extends Error {
  constructor(message: string) {
    super(message);
    this.name = 'ScreeningNotAvailableError';
  }
}

/** The engine failed in a way that is worth retrying (network, upstream model, …). */
export class ComplianceEngineError extends Error {
  constructor(message: string, options?: { cause?: unknown }) {
    super(message, options);
    this.name = 'ComplianceEngineError';
  }
}
