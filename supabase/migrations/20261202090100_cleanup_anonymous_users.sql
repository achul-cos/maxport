-- Guests are real rows in auth.users (anonymous sign-in), so abandoned ones
-- must be swept or the table fills with them. Deleting the user cascades to
-- their profile and export_sessions.
--
-- Scheduled with pg_cron where it exists (hosted Supabase, local stack). The
-- guard keeps this migration from failing on a Postgres without the extension
-- (e.g. a bare test database); in that case schedule the delete some other way.

create function public.delete_stale_anonymous_users(older_than interval default interval '30 days')
returns integer
language plpgsql
security definer
set search_path = ''
as $$
declare
  removed integer;
begin
  delete from auth.users
  where coalesce(is_anonymous, false)
    and coalesce(last_sign_in_at, created_at) < now() - older_than;

  get diagnostics removed = row_count;

  return removed;
end;
$$;

revoke execute on function public.delete_stale_anonymous_users(interval) from public, anon, authenticated;
grant execute on function public.delete_stale_anonymous_users(interval) to service_role;

do $$
begin
  if exists (select 1 from pg_available_extensions where name = 'pg_cron') then
    create extension if not exists pg_cron;

    perform cron.schedule(
      'maxport-delete-stale-anonymous-users',
      '17 3 * * *',
      'select public.delete_stale_anonymous_users()'
    );
  else
    raise notice 'pg_cron not available; schedule public.delete_stale_anonymous_users() manually';
  end if;
end;
$$;
