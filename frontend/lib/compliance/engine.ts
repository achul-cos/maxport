import { getClarificationQuestions, getSource } from './dataset';
import { asciiLower, asFloat, filterBoolean, phpString, ucfirst } from './php-compat';
import {
  type Answers,
  type ComplianceEngine,
  type Issue,
  type Question,
  type Questionnaire,
  ScreeningNotAvailableError,
  type Verdict,
} from './types';

/**
 * Sources questions and the candidate-classification verdict from the AI
 * Engineer's actual dataset (backend-ai/usb-c-cable-dataset/), not fabricated
 * content. Port of app/Services/Compliance/BackendAiComplianceEngine.php; the
 * original's behaviour is pinned by __fixtures__/ (generated from the PHP
 * engine at git tag `laravel-final`).
 *
 * That dataset — and backend-ai's own SYSTEM_PROMPT — only covers one product
 * today: USB-C cable. Every other category/material throws
 * ScreeningNotAvailableError rather than pretending to have content for it.
 *
 * The verdict this produces is a *candidate* HS classification plus export
 * checks to run next — never a pass/fail compliance decision. That mirrors
 * backend-ai/app/ai.py's own constraint: "You are NOT a customs official and
 * must not state a Candidate HS Code as an official determination."
 *
 * classify() is a direct port of backend-ai/app/classifier.py's
 * connector/voltage → 8544.42 rule, extended with
 * 03_classification_rules.json's insulation/diameter branches (CLS004–CLS007).
 * Nothing here is a rule this module invented.
 */

const SUPPORTED_CATEGORY = 'wires-cables';
const SUPPORTED_MATERIAL = 'USB-C Cable';

interface Classification {
  status: 'candidate' | 'needs_review';
  heading: string | null;
  subheading: string | null;
  hs: string | null;
  summary: string;
}

function isNonNull<T>(value: T | null | undefined): value is T {
  return value !== null && value !== undefined;
}

/** `$answers[$key] ?? null` — own properties only, undefined/null folded to null. */
function pick(answers: Answers, key: string): unknown {
  return Object.hasOwn(answers, key) ? (answers[key] ?? null) : null;
}

export function isAvailable(categoryKey: string, material: string): boolean {
  return categoryKey === SUPPORTED_CATEGORY && material === SUPPORTED_MATERIAL;
}

function ensureAvailable(categoryKey: string, material: string): void {
  if (!isAvailable(categoryKey, material)) {
    throw new ScreeningNotAvailableError(
      `Screening isn't available yet for ${material} (${categoryKey}). ` +
        "The AI Engineer's rule engine currently only covers USB-C cable.",
    );
  }
}

function mapQuestion(raw: ReturnType<typeof getClarificationQuestions>[number]): Question {
  const mapped: Question = {
    key: raw.attribute,
    label: raw.question,
    type: raw.answer_type,
    trigger: raw.trigger ?? null,
    reason: raw.reason ?? null,
  };

  if (isNonNull(raw.unit)) {
    mapped.unit = raw.unit;
  }

  if (isNonNull(raw.options)) {
    // The dataset only stores raw values ("plastic", "unknown", …) — ucfirst
    // is enough now that backend-ai's own question text is English too; no
    // separate translation table to keep in sync.
    mapped.options = raw.options.map((value) => ({ value, label: ucfirst(value) }));
  }

  if (raw.source_ids && raw.source_ids.length > 0) {
    const authorities = raw.source_ids.map((id) => getSource(id)?.authority ?? id);
    mapped.source = [...new Set(authorities)].join(', ');
  }

  return mapped;
}

/**
 * Port of classifier.py's classify_product(), extended with
 * 03_classification_rules.json CLS004–CLS007 for the finer 8-digit candidate
 * (classifier.py itself stops at the 6-digit subheading).
 */
function classify(answers: Answers): Classification {
  const connectorPresent = filterBoolean(pick(answers, 'connector_present'));
  const voltage = asFloat(pick(answers, 'voltage_rating_v'));
  const insulationRaw = pick(answers, 'insulation_material');
  const insulation = typeof insulationRaw === 'string' ? asciiLower(insulationRaw) : null;
  const coreDiameter = asFloat(pick(answers, 'core_diameter_mm'));

  // CLS008 — mirrors classifier.py: connector_present/voltage are the
  // load-bearing facts for even the 6-digit candidate.
  if (connectorPresent !== true || voltage === null || voltage > 1000) {
    return {
      status: 'needs_review',
      heading: null,
      subheading: null,
      hs: null,
      summary:
        "Based on your answers, this doesn't yet match the prototype's classification branch (connector + ≤1000V). " +
        'This needs a manual review rather than an automated candidate.',
    };
  }

  // CLS001 + CLS002
  const heading = '8544';
  const subheading = '8544.42';
  let hs: string | null = null;

  // CLS004–CLS007 — only reachable once insulation/diameter are known;
  // otherwise the candidate stops at the 6-digit subheading honestly, rather
  // than guessing the last two digits.
  if (insulation === 'plastic' && coreDiameter !== null) {
    hs = coreDiameter <= 5 ? '8544.42.94' : coreDiameter <= 19.5 ? '8544.42.95' : '8544.42.96';
  } else if (insulation === 'rubber' || insulation === 'paper') {
    hs = '8544.42.97';
  }

  const summary = hs
    ? `Candidate classification: ${hs} — this is a candidate only, not an official HS ruling.`
    : `Candidate classification: ${subheading} — the 8-digit code needs the insulation material and core diameter to narrow further.`;

  return { status: 'candidate', heading, subheading, hs, summary };
}

/**
 * Advisory checklist from 04_indonesia_lartas_rules.json and
 * 05_singapore_import_rules.json — informational next steps, not pass/fail
 * issues. LRT001's ATM-cable scope is matched with a plain keyword check
 * against intended_use, exactly as the dataset's own CASE003 example implies;
 * everything else is a fixed reminder since this MVP's destination is always
 * Singapore.
 */
function nextSteps(answers: Answers, classification: Classification): Issue[] {
  const steps: Issue[] = [];

  const intendedUse = asciiLower(phpString(pick(answers, 'intended_use')));
  const mentionsAtm = intendedUse.includes('atm') || intendedUse.includes('automated teller');

  if (mentionsAtm) {
    steps.push({
      title: 'Possible restricted-goods match (LRT001)',
      detail:
        "Your stated use mentions ATM machines. Indonesia's export-restriction list has a specific " +
        'entry (ex 8544.42.99) for power cables with connectors for ATM machines — compare your product ' +
        'against that exact scope before exporting.',
    });
  } else {
    steps.push({
      title: 'Confirm export restriction status (LRT002)',
      detail:
        'Run a current official Indonesian export-restriction (Lartas) lookup using the candidate ' +
        "HS code above — restriction lists change and this prototype doesn't check them live.",
    });
  }

  const telecom = pick(answers, 'telecommunication_use');

  if (telecom !== null && filterBoolean(telecom) === true) {
    steps.push({
      title: 'Check telecommunications-specific subheadings (CLS003)',
      detail:
        'You indicated this cable is used for telecommunications. Some 8544.42 subheadings ' +
        'distinguish telecommunications use specifically — verify the candidate code against those.',
    });
  }

  steps.push({
    title: "Confirm Singapore's HS/AHTN code",
    detail:
      "Determine Singapore's 8-digit HS/AHTN code for this product using Singapore Customs' HS " +
      'classification guidance, then run it through the HS/CA Product Code Checker.',
  });

  if (classification.status === 'candidate') {
    steps.push({
      title: 'Identify a Competent Authority if controlled',
      detail:
        "If the HS/CA checker flags this as controlled, identify the relevant Competent Authority " +
        'and the authorisation it requires before shipping.',
    });
  } else {
    steps.push({
      title: 'Consider an official classification ruling',
      detail:
        "Since classification remains uncertain from the answers given, Singapore Customs' " +
        'classification ruling service can provide a definitive answer.',
    });
  }

  return steps;
}

export class BackendAiComplianceEngine implements ComplianceEngine {
  isAvailable(categoryKey: string, material: string): boolean {
    return isAvailable(categoryKey, material);
  }

  generateQuestionnaire(categoryKey: string, _categoryName: string, material: string): Questionnaire {
    ensureAvailable(categoryKey, material);

    const questions = [...getClarificationQuestions()]
      .sort((a, b) => a.priority - b.priority)
      .map(mapQuestion);

    return { questions };
  }

  evaluate(
    categoryKey: string,
    _categoryName: string,
    material: string,
    _questions: Question[],
    answers: Answers,
  ): Verdict {
    ensureAvailable(categoryKey, material);

    const classification = classify(answers);

    return {
      // Kept as 'pass'/'fail' so the rest of the app (dashboard stats,
      // history badges) doesn't need its own vocabulary — but it means "a
      // candidate HS code was found", not "your product is compliant".
      verdict: classification.status === 'candidate' ? 'pass' : 'fail',
      summary: classification.summary,
      issues: nextSteps(answers, classification),
    };
  }
}
