import clarificationQuestions from './data/02_clarification_questions.json';
import sources from './data/07_sources.json';

/**
 * The dataset the AI Engineer's team authored at backend-ai/usb-c-cable-dataset/
 * — the real, current source of what MAXPORT can honestly screen. Nothing here
 * is duplicated into MAXPORT's own database or source tree: scripts/
 * sync-dataset.mjs copies it into ./data/ (git-ignored) before every
 * dev/build/test run, and it is imported statically so it is part of the
 * server bundle (no filesystem access at runtime).
 */

export interface RawQuestion {
  id?: string;
  attribute: string;
  question: string;
  answer_type: string;
  priority: number;
  trigger?: string | null;
  reason?: string | null;
  unit?: string | null;
  options?: string[] | null;
  source_ids?: string[] | null;
}

export interface RawSource {
  id: string;
  authority?: string;
  [key: string]: unknown;
}

export function getClarificationQuestions(): RawQuestion[] {
  return clarificationQuestions as unknown as RawQuestion[];
}

export function getSource(id: string): RawSource | undefined {
  return (sources as unknown as RawSource[]).find((s) => s.id === id);
}
