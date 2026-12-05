import { PGlite } from '@electric-sql/pglite';
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { afterAll, beforeAll, beforeEach, describe, expect, it } from 'vitest';

/**
 * Runs the REAL migrations in supabase/migrations/ against an in-process
 * Postgres (PGlite) and checks the security properties the app depends on:
 * row ownership, immutability of completed sessions, and — most importantly —
 * that a browser (role `authenticated`) cannot forge a verdict.
 *
 * Only Supabase's own scaffolding is stubbed (roles, auth.users, auth.uid());
 * policies, grants, triggers and functions are exactly what ships.
 */

const MIGRATIONS = join(__dirname, '..', '..', 'supabase', 'migrations');

const SUPABASE_STUB = `
  create role anon nologin;
  create role authenticated nologin;
  create role service_role nologin bypassrls;

  create schema auth;
  create table auth.users (
    id uuid primary key default gen_random_uuid(),
    email text,
    raw_user_meta_data jsonb not null default '{}'::jsonb,
    is_anonymous boolean not null default false,
    last_sign_in_at timestamptz,
    created_at timestamptz not null default now()
  );
  create function auth.uid() returns uuid language sql stable as
    $$ select nullif(current_setting('request.jwt.claim.sub', true), '')::uuid $$;

  grant usage on schema public, auth to anon, authenticated, service_role;

  -- Supabase hands every new public table to all three API roles; the
  -- migration has to take that away explicitly, so emulate it.
  alter default privileges in schema public grant all on tables to anon, authenticated, service_role;
`;

const QUESTIONS = [{ key: 'connector_present', label: 'x', type: 'boolean', trigger: null, reason: null }];

let db: PGlite;

async function as<T>(role: 'authenticated' | 'anon' | 'service_role', userId: string | null, fn: () => Promise<T>): Promise<T> {
  await db.query(`select set_config('request.jwt.claim.sub', $1, false)`, [userId ?? '']);
  await db.exec(`set role ${role}`);
  try {
    return await fn();
  } finally {
    await db.exec('reset role');
  }
}

async function newUser(opts: { email?: string | null; anonymous?: boolean; meta?: object; lastSignIn?: string } = {}) {
  const r = await db.query<{ id: string }>(
    `insert into auth.users (email, is_anonymous, raw_user_meta_data, last_sign_in_at)
     values ($1, $2, $3::jsonb, $4) returning id`,
    [opts.email ?? null, opts.anonymous ?? false, JSON.stringify(opts.meta ?? {}), opts.lastSignIn ?? null],
  );
  return r.rows[0].id;
}

async function newSession(userId: string, extra: { status?: 'in_progress' | 'completed' } = {}) {
  const completed = extra.status === 'completed';
  const r = await db.query<{ id: string }>(
    `insert into public.export_sessions
       (user_id, category_key, category_name, material, status, questions, engine, result, submitted_at)
     values ($1, 'wires-cables', 'Insulated Wires / Cables', 'USB-C Cable', $2, $3::jsonb, 'backend_ai', $4::jsonb, $5)
     returning id`,
    [
      userId,
      completed ? 'completed' : 'in_progress',
      JSON.stringify(QUESTIONS),
      completed ? JSON.stringify({ verdict: 'pass', summary: 's', issues: [] }) : null,
      completed ? new Date().toISOString() : null,
    ],
  );
  return r.rows[0].id;
}

const sessionRow = async (id: string) =>
  (await db.query<Record<string, unknown>>(`select * from public.export_sessions where id = $1`, [id])).rows[0];

beforeAll(async () => {
  db = new PGlite();
  await db.exec(SUPABASE_STUB);

  for (const file of readdirSync(MIGRATIONS).filter((f) => f.endsWith('.sql')).sort()) {
    await db.exec(readFileSync(join(MIGRATIONS, file), 'utf8'));
  }
});

afterAll(async () => {
  await db.close();
});

beforeEach(async () => {
  await db.exec('truncate auth.users cascade');
});

describe('profiles', () => {
  it('is created for every new user, named like Laravel did (provider name, else email local part)', async () => {
    const google = await newUser({ email: 'a@example.com', meta: { full_name: 'Ada Lovelace', picture: 'https://x/y.png' } });
    const plain = await newUser({ email: 'bob@example.com' });
    const guest = await newUser({ anonymous: true });

    const rows = (await db.query<{ id: string; name: string | null; avatar_url: string | null }>(`select * from public.profiles`)).rows;
    const by = Object.fromEntries(rows.map((r) => [r.id, r]));

    expect(by[google]).toMatchObject({ name: 'Ada Lovelace', avatar_url: 'https://x/y.png' });
    expect(by[plain]).toMatchObject({ name: 'bob', avatar_url: null });
    expect(by[guest]).toMatchObject({ name: null, avatar_url: null });
  });

  it('fills an empty profile when an anonymous user is upgraded in place, but never overwrites a chosen name', async () => {
    const id = await newUser({ anonymous: true });

    await db.query(`update auth.users set email = 'carol@example.com', is_anonymous = false where id = $1`, [id]);
    expect((await db.query<{ name: string }>(`select name from public.profiles where id = $1`, [id])).rows[0].name).toBe('carol');

    await db.query(`update public.profiles set name = 'Carol C.' where id = $1`, [id]);
    await db.query(`update auth.users set email = 'other@example.com' where id = $1`, [id]);
    expect((await db.query<{ name: string }>(`select name from public.profiles where id = $1`, [id])).rows[0].name).toBe('Carol C.');
  });

  it('lets a user read and rename only their own profile', async () => {
    const a = await newUser({ email: 'a@example.com' });
    const b = await newUser({ email: 'b@example.com' });

    const visible = await as('authenticated', a, async () => (await db.query<{ id: string }>(`select id from public.profiles`)).rows);
    expect(visible.map((r) => r.id)).toEqual([a]);

    const renamed = await as('authenticated', a, async () =>
      db.query(`update public.profiles set name = 'New Name' where id = $1`, [a]),
    );
    expect(renamed.affectedRows).toBe(1);

    const stolen = await as('authenticated', a, async () =>
      db.query(`update public.profiles set name = 'Hacked' where id = $1`, [b]),
    );
    expect(stolen.affectedRows).toBe(0);

    await expect(
      as('authenticated', a, () => db.query(`update public.profiles set id = gen_random_uuid() where id = $1`, [a])),
    ).rejects.toThrow(/permission denied/);
  });
});

describe('export_sessions: ownership (ExportSessionPolicy::view)', () => {
  it("never shows one user's sessions to another", async () => {
    const a = await newUser({ email: 'a@example.com' });
    const b = await newUser({ email: 'b@example.com' });
    const sa = await newSession(a);
    await newSession(b);

    const seenByA = await as('authenticated', a, async () => (await db.query<{ id: string }>(`select id from public.export_sessions`)).rows);
    expect(seenByA.map((r) => r.id)).toEqual([sa]);
  });

  it('works the same for a guest (anonymous user) as for a registered one', async () => {
    const guest = await newUser({ anonymous: true });
    const mine = await newSession(guest);

    const seen = await as('authenticated', guest, async () => (await db.query<{ id: string }>(`select id from public.export_sessions`)).rows);
    expect(seen.map((r) => r.id)).toEqual([mine]);
  });

  it('gives the unauthenticated anon role nothing at all', async () => {
    const a = await newUser({ email: 'a@example.com' });
    await newSession(a);

    await expect(as('anon', null, () => db.query(`select * from public.export_sessions`))).rejects.toThrow(/permission denied/);
    await expect(as('anon', null, () => db.query(`select * from public.profiles`))).rejects.toThrow(/permission denied/);
  });
});

describe('export_sessions: a browser cannot forge a verdict', () => {
  it('cannot insert or delete sessions', async () => {
    const a = await newUser({ email: 'a@example.com' });
    const mine = await newSession(a);

    await expect(
      as('authenticated', a, () =>
        db.query(
          `insert into public.export_sessions (user_id, category_key, category_name, material, questions, engine)
           values ($1, 'x', 'x', 'x', '[]', 'x')`,
          [a],
        ),
      ),
    ).rejects.toThrow(/permission denied/);

    await expect(as('authenticated', a, () => db.query(`delete from public.export_sessions where id = $1`, [mine]))).rejects.toThrow(
      /permission denied/,
    );
  });

  it.each(['result', 'status', 'questions', 'engine', 'submitted_at', 'user_id', 'material'])(
    'cannot update column %s',
    async (column) => {
      const a = await newUser({ email: 'a@example.com' });
      const id = await newSession(a);

      const value: Record<string, string> = {
        result: `'{"verdict":"pass","summary":"forged","issues":[]}'::jsonb`,
        status: `'completed'`,
        questions: `'[]'::jsonb`,
        engine: `'forged'`,
        submitted_at: `now()`,
        user_id: `gen_random_uuid()`,
        material: `'forged'`,
      };

      await expect(
        as('authenticated', a, () => db.query(`update public.export_sessions set ${column} = ${value[column]} where id = $1`, [id])),
      ).rejects.toThrow(/permission denied/);
    },
  );

  it('can autosave answers on its own in-progress session', async () => {
    const a = await newUser({ email: 'a@example.com' });
    const id = await newSession(a);

    const r = await as('authenticated', a, () =>
      db.query(`update public.export_sessions set answers = '{"connector_present":"true"}'::jsonb where id = $1`, [id]),
    );

    expect(r.affectedRows).toBe(1);
    expect((await sessionRow(id)).answers).toEqual({ connector_present: 'true' });
  });

  it("cannot autosave into someone else's session", async () => {
    const a = await newUser({ email: 'a@example.com' });
    const b = await newUser({ email: 'b@example.com' });
    const bs = await newSession(b);

    const r = await as('authenticated', a, () =>
      db.query(`update public.export_sessions set answers = '{"x":1}'::jsonb where id = $1`, [bs]),
    );

    expect(r.affectedRows).toBe(0);
    expect((await sessionRow(bs)).answers).toEqual({});
  });

  it('cannot change answers once the session is completed (ExportSessionPolicy::update)', async () => {
    const a = await newUser({ email: 'a@example.com' });
    const id = await newSession(a, { status: 'completed' });

    const r = await as('authenticated', a, () =>
      db.query(`update public.export_sessions set answers = '{"tampered":true}'::jsonb where id = $1`, [id]),
    );

    expect(r.affectedRows).toBe(0);
    expect((await sessionRow(id)).answers).toEqual({});
  });
});

describe('export_sessions: data integrity', () => {
  it('only allows a completed session to exist with a result and a submit time', async () => {
    const a = await newUser({ email: 'a@example.com' });

    await expect(
      db.query(
        `insert into public.export_sessions (user_id, category_key, category_name, material, status, questions, engine)
         values ($1, 'x', 'x', 'x', 'completed', '[]', 'x')`,
        [a],
      ),
    ).rejects.toThrow(/export_sessions_completed_has_result/);
  });

  it('rejects unknown statuses, non-object answers and oversized answers', async () => {
    const a = await newUser({ email: 'a@example.com' });
    const id = await newSession(a);

    await expect(db.query(`update public.export_sessions set status = 'weird' where id = $1`, [id])).rejects.toThrow(/check constraint/);
    await expect(db.query(`update public.export_sessions set answers = '[1]'::jsonb where id = $1`, [id])).rejects.toThrow(/check constraint/);
    await expect(
      db.query(`update public.export_sessions set answers = jsonb_build_object('k', repeat('x', 70000)) where id = $1`, [id]),
    ).rejects.toThrow(/check constraint/);
  });

  it('bumps updated_at on change', async () => {
    const a = await newUser({ email: 'a@example.com' });
    const id = await newSession(a);
    await db.query(`update public.export_sessions set updated_at = now() - interval '1 day' where id = $1`, [id]);
    const before = (await sessionRow(id)).updated_at as Date;

    await db.query(`update public.export_sessions set answers = '{"a":1}'::jsonb where id = $1`, [id]);

    expect(((await sessionRow(id)).updated_at as Date).getTime()).toBeGreaterThan(before.getTime());
  });

  it("deleting an account removes the user's profile and sessions", async () => {
    const a = await newUser({ email: 'a@example.com' });
    await newSession(a);

    await db.query(`delete from auth.users where id = $1`, [a]);

    expect((await db.query(`select 1 from public.export_sessions`)).rows).toHaveLength(0);
    expect((await db.query(`select 1 from public.profiles`)).rows).toHaveLength(0);
  });
});

describe('export_session_stats() (DashboardController)', () => {
  it('counts total / pending / approved under RLS', async () => {
    const a = await newUser({ email: 'a@example.com' });
    const b = await newUser({ email: 'b@example.com' });

    await newSession(a); // pending
    await newSession(a); // pending
    await newSession(a, { status: 'completed' }); // approved (verdict: pass)
    const needsReview = await newSession(a, { status: 'completed' });
    await db.query(`update public.export_sessions set result = '{"verdict":"fail"}'::jsonb where id = $1`, [needsReview]);
    await newSession(b); // someone else's: must not count

    const stats = await as('authenticated', a, async () =>
      (await db.query<{ total: string; pending: string; approved: string }>(`select * from public.export_session_stats()`)).rows[0],
    );

    expect({ total: Number(stats.total), pending: Number(stats.pending), approved: Number(stats.approved) }).toEqual({
      total: 4,
      pending: 2,
      approved: 1,
    });
  });
});

describe('claim_guest_sessions() (ExportSessionFinalizer::claimPending)', () => {
  it('moves a guest\'s sessions to the account they logged in to', async () => {
    const guest = await newUser({ anonymous: true });
    const account = await newUser({ email: 'a@example.com' });
    const s = await newSession(guest);

    const moved = await as('service_role', null, async () =>
      (await db.query<{ claim_guest_sessions: number }>(`select public.claim_guest_sessions($1, $2)`, [guest, account])).rows[0].claim_guest_sessions,
    );

    expect(moved).toBe(1);
    expect((await sessionRow(s)).user_id).toBe(account);
  });

  it('is not callable from the browser', async () => {
    const guest = await newUser({ anonymous: true });
    const victim = await newUser({ email: 'victim@example.com' });
    const attacker = await newUser({ email: 'attacker@example.com' });
    await newSession(victim);

    for (const role of ['authenticated', 'anon'] as const) {
      await expect(
        as(role, attacker, () => db.query(`select public.claim_guest_sessions($1, $2)`, [guest, attacker])),
      ).rejects.toThrow(/permission denied/);
    }
  });

  it("refuses to move a registered user's sessions, or into an anonymous user", async () => {
    const real1 = await newUser({ email: 'one@example.com' });
    const real2 = await newUser({ email: 'two@example.com' });
    const guest = await newUser({ anonymous: true });
    const s = await newSession(real1);

    const call = (from: string, to: string) =>
      as('service_role', null, () => db.query(`select public.claim_guest_sessions($1, $2)`, [from, to]));

    await expect(call(real1, real2)).rejects.toThrow(/source user is not an anonymous user/);
    await expect(call(guest, guest)).resolves.toBeDefined(); // same user: no-op
    await expect(call(guest, await newUser({ anonymous: true }))).rejects.toThrow(/target user is not a registered user/);

    expect((await sessionRow(s)).user_id).toBe(real1);
  });
});

describe('delete_stale_anonymous_users()', () => {
  it('removes only old anonymous users (and their data)', async () => {
    const oldGuest = await newUser({ anonymous: true, lastSignIn: '2020-01-01T00:00:00Z' });
    const freshGuest = await newUser({ anonymous: true, lastSignIn: new Date().toISOString() });
    const oldRegistered = await newUser({ email: 'old@example.com', lastSignIn: '2020-01-01T00:00:00Z' });
    await newSession(oldGuest);

    const removed = await as('service_role', null, async () =>
      (await db.query<{ n: number }>(`select public.delete_stale_anonymous_users() as n`)).rows[0].n,
    );

    expect(removed).toBe(1);
    const left = (await db.query<{ id: string }>(`select id from auth.users`)).rows.map((r) => r.id).sort();
    expect(left).toEqual([freshGuest, oldRegistered].sort());
    expect((await db.query(`select 1 from public.export_sessions`)).rows).toHaveLength(0);
  });

  it('is not callable from the browser', async () => {
    const a = await newUser({ email: 'a@example.com' });
    await expect(as('authenticated', a, () => db.query(`select public.delete_stale_anonymous_users()`))).rejects.toThrow(/permission denied/);
  });
});
