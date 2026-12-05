-- MAXPORT: replaces Laravel's users / export_sessions tables and ExportSessionPolicy.
--
--   Laravel                          Supabase
--   -------------------------------  ------------------------------------------
--   users (+google_id, avatar_url)   auth.users / auth.identities + public.profiles
--   export_sessions.guest_token      gone: guests are anonymous auth users
--   ExportSessionPolicy              row level security below
--   ExportSessionFinalizer::claim    public.claim_guest_sessions()
--   DashboardController stats        public.export_session_stats()
--   cache / jobs / sessions tables   dropped (nothing queued; sessions are cookies)

-- ---------------------------------------------------------------------------
-- helpers
-- ---------------------------------------------------------------------------
create function public.set_updated_at()
returns trigger
language plpgsql
set search_path = ''
as $$
begin
  new.updated_at = now();
  return new;
end;
$$;

-- ---------------------------------------------------------------------------
-- profiles
-- ---------------------------------------------------------------------------
create table public.profiles (
  id uuid primary key references auth.users (id) on delete cascade,
  name text,
  avatar_url text,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create trigger profiles_set_updated_at
  before update on public.profiles
  for each row execute function public.set_updated_at();

-- Display name / avatar as Laravel's SocialiteController derived them:
-- the provider's name, else the local part of the email. Anonymous users
-- have neither, so both stay null until they register.
create function public.profile_defaults(meta jsonb, email text)
returns table (name text, avatar_url text)
language sql
immutable
set search_path = ''
as $$
  select
    coalesce(
      nullif(meta ->> 'full_name', ''),
      nullif(meta ->> 'name', ''),
      nullif(split_part(coalesce(email, ''), '@', 1), '')
    ),
    coalesce(nullif(meta ->> 'avatar_url', ''), nullif(meta ->> 'picture', ''));
$$;

create function public.handle_new_user()
returns trigger
language plpgsql
security definer
set search_path = ''
as $$
begin
  insert into public.profiles (id, name, avatar_url)
  select new.id, d.name, d.avatar_url
  from public.profile_defaults(new.raw_user_meta_data, new.email) d;

  return new;
end;
$$;

-- Fills a still-empty profile when an anonymous user is upgraded in place
-- (updateUser / linkIdentity update auth.users rather than insert). Never
-- overwrites a name the user has chosen.
create function public.handle_updated_user()
returns trigger
language plpgsql
security definer
set search_path = ''
as $$
begin
  update public.profiles p
  set name = coalesce(p.name, d.name),
      avatar_url = coalesce(p.avatar_url, d.avatar_url)
  from public.profile_defaults(new.raw_user_meta_data, new.email) d
  where p.id = new.id
    and (p.name is null or p.avatar_url is null);

  return new;
end;
$$;

create trigger on_auth_user_created
  after insert on auth.users
  for each row execute function public.handle_new_user();

create trigger on_auth_user_updated
  after update of email, raw_user_meta_data on auth.users
  for each row execute function public.handle_updated_user();

alter table public.profiles enable row level security;

create policy profiles_select_own on public.profiles
  for select to authenticated
  using (id = (select auth.uid()));

create policy profiles_update_own on public.profiles
  for update to authenticated
  using (id = (select auth.uid()))
  with check (id = (select auth.uid()));

-- Inserts come only from the trigger above; deletes only by cascade from auth.users.
revoke all on public.profiles from anon, authenticated;
grant select on public.profiles to authenticated;
grant update (name, avatar_url) on public.profiles to authenticated;

-- ---------------------------------------------------------------------------
-- export_sessions
-- ---------------------------------------------------------------------------
create table public.export_sessions (
  id uuid primary key default gen_random_uuid(),

  -- Always set: a guest is an anonymous auth user, so there is no null owner
  -- and no guest_token. Deleting an account removes its sessions (Laravel
  -- orphaned them with nullOnDelete, which is pointless now that nothing can
  -- ever claim an ownerless row).
  user_id uuid not null references auth.users (id) on delete cascade,

  category_key text not null,
  category_name text not null,
  material text not null,

  -- 'in_progress' while the user is answering; 'completed' once the engine
  -- produced a verdict. Text + check (not an enum) so a new status is a
  -- one-line constraint change.
  status text not null default 'in_progress'
    check (status in ('in_progress', 'completed')),

  -- Snapshot of the question set at creation time, so a session's history
  -- stays reproducible even if the dataset changes later.
  questions jsonb not null,

  -- Answers keyed by question key, autosaved as the user progresses so a
  -- session is resumable mid-questionnaire.
  answers jsonb not null default '{}'::jsonb
    check (jsonb_typeof(answers) = 'object' and pg_column_size(answers) <= 65536),

  -- { verdict: 'pass'|'fail', summary, issues[] } — 'pass' means "a candidate
  -- HS code was found", not "compliant".
  result jsonb,

  -- Which engine produced this session (support/debugging when it changes).
  engine text not null,

  submitted_at timestamptz,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),

  constraint export_sessions_completed_has_result
    check (status <> 'completed' or (result is not null and submitted_at is not null))
);

create index export_sessions_user_status_idx on public.export_sessions (user_id, status);
create index export_sessions_user_updated_idx on public.export_sessions (user_id, updated_at desc);

create trigger export_sessions_set_updated_at
  before update on public.export_sessions
  for each row execute function public.set_updated_at();

alter table public.export_sessions enable row level security;

-- ExportSessionPolicy::view
create policy export_sessions_select_own on public.export_sessions
  for select to authenticated
  using (user_id = (select auth.uid()));

-- ExportSessionPolicy::update — a completed session is immutable.
create policy export_sessions_update_own_in_progress on public.export_sessions
  for update to authenticated
  using (user_id = (select auth.uid()) and status = 'in_progress')
  with check (user_id = (select auth.uid()) and status = 'in_progress');

-- No insert/delete policies: sessions are created and finalized by Server
-- Actions with the service role (which bypasses RLS) after they verified the
-- caller. Column privileges are what stop a browser from forging a verdict —
-- RLS alone can't restrict columns:
revoke all on public.export_sessions from anon, authenticated;
grant select on public.export_sessions to authenticated;
grant update (answers) on public.export_sessions to authenticated;

-- ---------------------------------------------------------------------------
-- dashboard stats (DashboardController): one round trip, still under RLS
-- ---------------------------------------------------------------------------
create function public.export_session_stats()
returns table (total bigint, pending bigint, approved bigint)
language sql
stable
security invoker
set search_path = ''
as $$
  select
    count(*),
    count(*) filter (where status = 'in_progress'),
    count(*) filter (where status = 'completed' and result ->> 'verdict' = 'pass')
  from public.export_sessions;
$$;

revoke execute on function public.export_session_stats() from public, anon;
grant execute on function public.export_session_stats() to authenticated;

-- ---------------------------------------------------------------------------
-- guest -> account (ExportSessionFinalizer::claimPending)
--
-- Registering from an anonymous session upgrades the SAME auth user in place,
-- so nothing moves. This is only for the other case: a guest logs in to an
-- EXISTING account, which is a different user. Server-only, and it refuses to
-- move rows unless the source really is an anonymous user and the target a
-- real one — so a bug in the caller can't be used to take over an account's
-- sessions.
-- ---------------------------------------------------------------------------
create function public.claim_guest_sessions(from_user uuid, to_user uuid)
returns integer
language plpgsql
security definer
set search_path = ''
as $$
declare
  moved integer;
begin
  if from_user = to_user then
    return 0;
  end if;

  if not exists (select 1 from auth.users where id = from_user and coalesce(is_anonymous, false)) then
    raise exception 'claim_guest_sessions: source user is not an anonymous user' using errcode = '42501';
  end if;

  if not exists (select 1 from auth.users where id = to_user and not coalesce(is_anonymous, false)) then
    raise exception 'claim_guest_sessions: target user is not a registered user' using errcode = '42501';
  end if;

  update public.export_sessions
  set user_id = to_user
  where user_id = from_user;

  get diagnostics moved = row_count;

  return moved;
end;
$$;

revoke execute on function public.claim_guest_sessions(uuid, uuid) from public, anon, authenticated;
grant execute on function public.claim_guest_sessions(uuid, uuid) to service_role;
