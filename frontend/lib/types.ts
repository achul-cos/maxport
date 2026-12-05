import type { Answers, Question, Verdict } from '@/lib/compliance/types';

/** A row of public.export_sessions (see supabase/migrations). */
export interface ExportSession {
  id: string;
  user_id: string;
  category_key: string;
  category_name: string;
  material: string;
  status: 'in_progress' | 'completed';
  questions: Question[];
  answers: Answers;
  result: Verdict | null;
  engine: string;
  submitted_at: string | null;
  created_at: string;
  updated_at: string;
}

export type FormState =
  | {
      /** Field-level messages, keyed by input name. */
      errors?: Record<string, string[] | undefined>;
      /** Form-level message (a failure, or a success notice when `ok`). */
      message?: string;
      ok?: boolean;
    }
  | undefined;
