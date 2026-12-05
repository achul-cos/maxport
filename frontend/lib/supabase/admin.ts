import 'server-only';
import { createClient } from '@supabase/supabase-js';
import { supabaseUrl } from './env';

/**
 * Service-role client: BYPASSES row level security. Server-only (the
 * `server-only` import turns an accidental import from a Client Component into
 * a build error). Always authenticate the caller with `createClient()` first
 * and scope every query to that user — never trust an id from the request.
 */
export function createAdminClient() {
  const key = process.env.SUPABASE_SERVICE_ROLE_KEY;

  if (!key) {
    throw new Error('Missing environment variable SUPABASE_SERVICE_ROLE_KEY (server-only; never prefix it with NEXT_PUBLIC_).');
  }

  return createClient(supabaseUrl(), key, {
    auth: { persistSession: false, autoRefreshToken: false },
  });
}
