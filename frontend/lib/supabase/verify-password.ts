import 'server-only';
import { createClient } from '@supabase/supabase-js';
import { supabaseAnonKey, supabaseUrl } from './env';

/**
 * Checks a password without touching the caller's session (laravel's
 * `current_password` rule). Uses a throwaway, non-persisting client so no
 * cookies are read or written.
 */
export async function verifyPassword(email: string, password: string): Promise<boolean> {
  const client = createClient(supabaseUrl(), supabaseAnonKey(), {
    auth: { persistSession: false, autoRefreshToken: false, detectSessionInUrl: false },
  });

  const { data, error } = await client.auth.signInWithPassword({ email, password });

  return !error && Boolean(data.user);
}
