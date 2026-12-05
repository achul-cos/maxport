# MAXPORT — frontend

Next.js (App Router) + Supabase. *Maximize Your Export, Minimize The Risk.*

Next.js hosts the UI and a thin server layer (Server Actions) for the few things that must not run in a
browser; Supabase provides Auth, Postgres and row level security. There is no other backend.

```
frontend/            this app (deployed to Vercel, Root Directory = frontend)
supabase/            migrations, config — the database schema lives here, in git
backend-ai/          the AI Engineer's dataset and Python prototype — read-only input, never edited here
```

## Run it locally

Prerequisites: Docker Desktop (for the local Supabase stack, and optionally for the app too) and, to run the
app without Docker, Node 24.

```bash
# 1. from the repo root — starts Postgres, Auth, etc. in Docker and applies supabase/migrations
npx supabase start          # prints the API URL, anon key and service_role key
```

Then run the app one of two ways. Both read the same variables, documented in [`.env.example`](../.env.example)
at the repo root.

**With Docker** (`docker-compose.yml`, `frontend/Dockerfile`):

```bash
cp .env.example .env        # repo root; paste the values printed above
docker compose up --build --watch   # http://localhost:3000
```

* Compose runs only the Next.js app. Supabase is *not* in the compose file: the Supabase CLI starts it, and the app
  just needs its URL. Inside the container `127.0.0.1` is the container itself, so `DOCKER_SUPABASE_URL` in `.env`
  (default `http://host.docker.internal:54321`) replaces `NEXT_PUBLIC_SUPABASE_URL` for the app. Leave it commented
  out when you point at a cloud project.
* `--watch` copies edited files into the container instead of bind-mounting the folder; bind mounts on Windows and
  macOS don't deliver file-change events, so hot reload would silently stop. Changing `package.json` rebuilds the image.
* The image is development-only. Production is Vercel, which builds from git and ignores the Dockerfile.

**Without Docker for the app:**

```bash
cp .env.example frontend/.env.local   # Next.js reads env from frontend/, not the repo root
cd frontend
npm install
npm run dev                           # http://localhost:3000
```

Sign-up emails from the local stack land in the Mailpit inbox printed by `supabase start`. Google sign-in is
optional: set `SUPABASE_AUTH_EXTERNAL_GOOGLE_CLIENT_ID` / `_SECRET` in `supabase/.env`, and
`NEXT_PUBLIC_GOOGLE_ENABLED=true` in `.env.local`.

`npm run dev`, `build` and `test` first copy the dataset from `backend-ai/usb-c-cable-dataset/` into
`lib/compliance/data/` (git-ignored). `backend-ai/` stays the single source of truth.

## Checks

```bash
npm run lint
npm run typecheck
npm test            # engine parity + RLS — needs no Docker and no Supabase project
npm run build
```

`npm test` includes two suites worth knowing about:

- **`lib/compliance/`** reproduces ~8,000 cases recorded from the original PHP engine
  (`__fixtures__/`, generated at git tag `laravel-final`). If you change engine behaviour on purpose, say so in the PR;
  otherwise a failing fixture means the port drifted.
- **`tests/rls.test.ts`** runs the real migrations in an in-process Postgres (PGlite) and attacks them: reading another
  user's session, forging a verdict, editing a completed session, calling the server-only functions as a browser.

> On Windows, run the tests from PowerShell or cmd, not Git Bash: Vitest loads modules twice when started from an
> `/c/...` path and fails with `Cannot read properties of undefined (reading 'config')`.

## How it fits together

- **Guests.** The questionnaire works without an account: starting one signs the visitor in anonymously. Registering
  or logging in creates/uses a *different* auth user, so `lib/guest.ts` moves the guest's sessions over
  (`public.claim_guest_sessions`, server-only and refuses anything but anonymous → registered).
- **Who can write what.** Browsers may only autosave `answers` of their own in-progress session (column privileges +
  RLS in `supabase/migrations`). Creating a session and scoring it happen in Server Actions with the service role
  (`lib/sessions.ts`), so a verdict can only come from the engine.
- **The engine.** `lib/compliance/` is a TypeScript port of the Laravel `BackendAiComplianceEngine`. It covers
  USB-C cables only; every other category is an honest "Coming soon". Gemini/Anthropic engines were not ported.
- **Auth checks.** `proxy.ts` only does optimistic redirects. Real checks are `lib/dal.ts` (`requireUser`) and RLS.

## Deploying (Vercel)

1. Import the repo, set **Root Directory** to `frontend`, and enable **Include source files outside of the Root
   Directory in the Build Step** (needed so the build can read `backend-ai/`).
2. Add the variables from [`.env.example`](../.env.example) (Production and Preview); skip `DOCKER_SUPABASE_URL`. `SUPABASE_SERVICE_ROLE_KEY` is server-only.
3. In Supabase → Authentication → URL Configuration, add `https://<your-domain>/auth/callback` as a redirect URL.
4. Apply the schema: `supabase link --project-ref <ref> && supabase db push`, or run the manual **db-push** job in the
   `MAXPORT` GitHub workflow.
5. Enable **Anonymous sign-ins**, and set up SMTP (Supabase's built-in email is rate-limited to a few messages/hour).
   Consider turning on a CAPTCHA provider in Auth settings: anonymous sign-ins can otherwise be used to fill `auth.users`.

Stale anonymous users are removed daily by a `pg_cron` job from the second migration.
