import 'server-only';
import { cache } from 'react';
import { redirect } from 'next/navigation';
import { isUuid } from '@/lib/redirects';
import { createClient } from '@/lib/supabase/server';
import type { ExportSession } from '@/lib/types';

/**
 * Data Access Layer: the single place pages read the current user and their
 * data from. Everything here re-verifies the user with the Auth server
 * (`getUser`) rather than trusting the cookie, and reads through the
 * user-scoped client so RLS has the final say.
 */

export interface CurrentUser {
  id: string;
  email: string | null;
  /** A guest who started the questionnaire without an account. */
  isAnonymous: boolean;
  name: string | null;
  avatarUrl: string | null;
  /** Has an email/password identity (Google-only accounts don't). */
  hasPassword: boolean;
}

export const getCurrentUser = cache(async (): Promise<CurrentUser | null> => {
  const supabase = await createClient();
  const {
    data: { user },
  } = await supabase.auth.getUser();

  if (!user) return null;

  const { data: profile } = await supabase
    .from('profiles')
    .select('name, avatar_url')
    .eq('id', user.id)
    .maybeSingle<{ name: string | null; avatar_url: string | null }>();

  return {
    id: user.id,
    email: user.email ?? null,
    isAnonymous: user.is_anonymous ?? false,
    name: profile?.name ?? null,
    avatarUrl: profile?.avatar_url ?? null,
    hasPassword: (user.identities ?? []).some((i) => i.provider === 'email'),
  };
});

/** Laravel's `auth` middleware: a registered account, not a guest. */
export async function requireUser(next?: string): Promise<CurrentUser> {
  const user = await getCurrentUser();

  if (!user || user.isAnonymous) {
    redirect(next ? `/login?next=${encodeURIComponent(next)}` : '/login');
  }

  return user;
}

export async function getExportSession(id: string): Promise<ExportSession | null> {
  if (!isUuid(id)) return null;

  const supabase = await createClient();
  const { data } = await supabase.from('export_sessions').select('*').eq('id', id).maybeSingle<ExportSession>();

  return data; // null when it isn't theirs: RLS hides other users' rows.
}

export async function listExportSessions(limit?: number): Promise<ExportSession[]> {
  const supabase = await createClient();
  let query = supabase.from('export_sessions').select('*').order('updated_at', { ascending: false });

  if (limit) query = query.limit(limit);

  const { data } = await query.returns<ExportSession[]>();

  return data ?? [];
}

export async function getStats(): Promise<{ total: number; pending: number; approved: number }> {
  const supabase = await createClient();
  const { data } = await supabase.rpc('export_session_stats');
  const row = Array.isArray(data) ? data[0] : data;

  return {
    total: Number(row?.total ?? 0),
    pending: Number(row?.pending ?? 0),
    approved: Number(row?.approved ?? 0),
  };
}

/** Badge wording shared by the dashboard and history (DashboardController's match()). */
export function describeStatus(session: Pick<ExportSession, 'status' | 'result'>): {
  label: 'In Progress' | 'Candidate Found' | 'Needs Review';
  tone: 'warning' | 'success' | 'danger';
} {
  if (session.status !== 'completed') return { label: 'In Progress', tone: 'warning' };
  if (session.result?.verdict === 'pass') return { label: 'Candidate Found', tone: 'success' };

  return { label: 'Needs Review', tone: 'danger' };
}
