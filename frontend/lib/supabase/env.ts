/**
 * Supabase connection settings. `NEXT_PUBLIC_*` values must be read as literal
 * `process.env.NEXT_PUBLIC_X` expressions so Next can inline them into the
 * browser bundle — do not refactor these into a dynamic lookup.
 */

function required(name: string, value: string | undefined): string {
  if (!value) {
    throw new Error(`Missing environment variable ${name}. Copy .env.example (repo root) to frontend/.env.local, or to .env when using docker compose, and fill it in.`);
  }
  return value;
}

export function supabaseUrl(): string {
  return required('NEXT_PUBLIC_SUPABASE_URL', process.env.NEXT_PUBLIC_SUPABASE_URL);
}

/** Public by design: safe in the browser ONLY because every table has row level security. */
export function supabaseAnonKey(): string {
  return required('NEXT_PUBLIC_SUPABASE_ANON_KEY', process.env.NEXT_PUBLIC_SUPABASE_ANON_KEY);
}
