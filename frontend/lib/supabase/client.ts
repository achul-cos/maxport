import { createBrowserClient } from '@supabase/ssr';
import { supabaseAnonKey, supabaseUrl } from './env';

/** Browser client (Client Components). Acts as the signed-in user, so RLS applies. */
export function createClient() {
  return createBrowserClient(supabaseUrl(), supabaseAnonKey());
}
