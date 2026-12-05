import {
  asciiLower,
  filled,
  filterBoolean,
  isNumeric,
  looseCompare,
  phpTrim,
  toNumber,
} from './php-compat';
import type { Answers } from './types';

/**
 * Evaluates the `trigger`/`condition` strings authored in backend-ai's dataset
 * (usb-c-cable-dataset/02_clarification_questions.json) against the answers
 * collected so far. Port of app/Services/Compliance/TriggerEvaluator.php.
 *
 * Only a small, literal grammar is understood — clauses of the exact shape
 * `attribute <op> value`, joined by " AND ", where value is true/false, a
 * number, or a bare/quoted string:
 *
 *   "connector_present == true"
 *   "voltage_rating_v <= 1000"
 *   "connector_present == true AND voltage_rating_v <= 1000"
 *
 * Many triggers in the dataset are narrative instead ("classification remains
 * ambiguous", "shipment setup"). Those are NOT a claim this module invents
 * logic for: isParseable() reports whether a string matched the grammar at
 * all, and callers decide what "narrative" means for them.
 */

const OPERATORS = ['==', '!=', '<=', '>=', '<', '>'] as const;
type Operator = (typeof OPERATORS)[number];

type Clause = [attribute: string, operator: Operator, expected: boolean | number | string];

const CLAUSE_SEPARATOR = /[ \t\n\v\f\r]+AND[ \t\n\v\f\r]+/;

function splitClauses(trigger: string): string[] {
  return phpTrim(trigger).split(CLAUSE_SEPARATOR);
}

function parseValue(raw: string): boolean | number | string {
  const value = phpTrim(raw, '"\' \t');
  const lower = asciiLower(value);

  if (lower === 'true') return true;
  if (lower === 'false') return false;
  if (isNumeric(value)) return toNumber(value);

  return value;
}

function parseClause(clause: string): Clause | null {
  const text = phpTrim(clause);

  // Operators are checked in the array order above (longest/most specific
  // first), so the first one found anywhere in the clause is the right one.
  for (const operator of OPERATORS) {
    const pos = text.indexOf(operator);

    if (pos === -1) continue;

    const attribute = phpTrim(text.slice(0, pos));
    const rawValue = phpTrim(text.slice(pos + operator.length));

    if (attribute === '' || rawValue === '') return null;

    return [attribute, operator, parseValue(rawValue)];
  }

  return null;
}

function compare(actualInput: unknown, operator: Operator, expectedInput: boolean | number | string): boolean {
  let actual = actualInput;
  let expected: unknown = expectedInput;

  if (typeof expected === 'boolean') {
    actual = filterBoolean(actual) ?? actual;
  } else if (typeof expected === 'number' && isNumeric(actual)) {
    actual = toNumber(actual);
  } else if (typeof expected === 'string' && typeof actual === 'string') {
    actual = asciiLower(actual);
    expected = asciiLower(expected);
  }

  const result = looseCompare(actual, expected);

  switch (operator) {
    case '==':
      return result === 0;
    case '!=':
      return result !== 0;
    case '<=':
      return result <= 0;
    case '>=':
      return result >= 0;
    case '<':
      return result < 0;
    case '>':
      return result > 0;
  }
}

/** Own-property read: never resolves "constructor", "toString", … off the prototype. */
function answerFor(answers: Answers, attribute: string): unknown {
  return Object.hasOwn(answers, attribute) ? answers[attribute] : undefined;
}

export function evaluateTrigger(trigger: string, answers: Answers): boolean {
  for (const clause of splitClauses(trigger)) {
    const parsed = parseClause(clause);

    // A narrative clause inside an otherwise-parseable AND chain can't be
    // silently treated as satisfied — that would let a condition through
    // that was never actually checked.
    if (parsed === null) return false;

    const [attribute, operator, expected] = parsed;
    const actual = answerFor(answers, attribute);

    // filled(), not "key exists": the questionnaire form submits every field,
    // including ones the user never reached (empty string). Treating a
    // present-but-blank answer as "known" is the specific bug this guards —
    // PHP compares a non-numeric '' against a number as strings, so
    // '' <= 1000 is true, which used to make not-yet-answered questions look
    // satisfied.
    if (!filled(actual)) return false;

    if (!compare(actual, operator, expected)) return false;
  }

  return true;
}

/**
 * Whether every clause in `trigger` matches the `attribute op value` grammar.
 * False means a narrative/descriptive trigger this module has no basis to
 * evaluate.
 */
export function isParseableTrigger(trigger: string): boolean {
  return splitClauses(trigger).every((clause) => parseClause(clause) !== null);
}
