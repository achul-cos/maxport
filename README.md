<img src="frontend/public/logo/maxport-lockup-tagline.png" alt="MAXPORT" height="72">

# MAXPORT

> **Maximize Your Export, Minimize The Risk**

*Export Readiness Assistant for Indonesian Entrepreneurs* · [www.maxport.my.id](https://www.maxport.my.id) · Built for **MATRIX Hackathon**

---

## 1. Project Overview

**MAXPORT** is a web application that helps beginner exporters — particularly those exporting **electronic products from Indonesia to Singapore** (a common route being Batam → Singapore) — perform an initial screening before starting the export process.

### Problem

* Beginner exporters often don't know whether their product specifications meet export requirements.
* Regulatory, safety, or standards information is scattered and hard to piece together.
* Exporters struggle to identify which documents need to be prepared, and how their product should even be classified (HS code) for customs.

> **Beginner exporters often fail or get delayed in the export process because of bureaucratic complexity, decentralized export information, and product specifications that don't match applicable standards.**

### Solution

MAXPORT performs **specification-based screening** through a questionnaire tailored to the product category selected. Today that screening is real and working for **one product**: USB-C cables under Insulated Wires/Cables (see [§4](#4-whats-actually-built) for exactly why, and what's not there yet).

For a screened product, MAXPORT returns:

* **Candidate HS classification** — a candidate Harmonized System code (heading → subheading → 8-digit code) derived from the answers given. This is explicitly a *candidate*, not an official customs ruling.
* **Next steps** — an advisory checklist (Indonesian export-restriction/Lartas check, Singapore HS/AHTN lookup, Competent Authority identification, etc.) built from the answers, not a generic list.

**Document Preparation** — a guided checklist of export documents to prepare — is part of the original product vision but **is not built yet**. It's listed under [§7 Roadmap](#7-roadmap), not presented here as a shipped feature.

---

## 2. How It Works

```text
┌──────────────────────┐
│   Select Category    │   5 categories listed; only Insulated Wires/Cables
│     & Material       │   → USB-C Cable is actually screenable today
└──────────┬───────────┘
           ▼
┌──────────────────────┐
│    Questionnaire     │   Some questions only appear depending on earlier
│                      │   answers; autosaved, resumable, works for guests
└──────────┬───────────┘
           ▼
┌──────────────────────┐
│    Candidate HS      │   Classification + advisory next steps —
│    Classification    │   never a pass/fail "compliant" verdict
└──────────────────────┘
```

Guests can go all the way through category selection and the questionnaire without an account — only the final submit asks them to log in or register, and their in-progress answers are carried over automatically once they do.

---

## 3. Initial Product Scope

To keep the MVP focused, MAXPORT targets **electrical/electronic product groups** with real Indonesia–Singapore trade volume:

| # | Product Group                 | Singapore Import Value from Indonesia, 2025* | Screenable Today |
| - | ------------------------------ | -------------------------------------------: | :---------------: |
| 1 | Electrical machines/apparatus  |                                   ~US$1.52 B  | Coming Soon |
| 2 | Telecommunications apparatus   |                                  ~US$697.7 M  | Coming Soon |
| 3 | Semiconductor devices          |                                  ~US$640.1 M  | Coming Soon |
| 4 | Electrical capacitors          |                                  ~US$432.6 M  | Coming Soon |
| 5 | Insulated wires/cables         |                                  ~US$351.3 M  | ✅ USB-C Cable only |

> *Figures were used to justify product scope during early MVP planning and may be refreshed as the team's data sources are updated.

Every category and material is shown in the UI regardless of status — unavailable ones are honestly labeled **"Coming Soon"** rather than faked with placeholder questions.

---

## 4. What's Actually Built

This section exists so the README doesn't oversell the prototype.

**Built:**

* **Product Screening** for USB-C Cable — category picker, questionnaire with conditional questions, autosave + resume, candidate HS classification, advisory next steps.
* **Guest-accessible flow** — category selection and the full questionnaire work without an account; only the final submit requires login/register, and the in-progress session is handed over and scored automatically right after.
* **Email/password auth** and optional **Google login** (shown only if configured), via Supabase Auth. Email verification is intentionally not required.
* **reCAPTCHA v2** on login/register (optional, shown only if configured).
* **History** — list of past screening sessions per user, resumable if still in progress.
* **Dashboard** — total screenings, in-progress count, candidate-found count, recent activity.

**Not built yet** (see [§7 Roadmap](#7-roadmap)): Document Preparation, the other 4 product categories, an "Export Readiness Score," a documents checklist, and the "Verification" nav item that shows as unavailable in the sidebar.

**Changed in the move from Laravel** (the previous implementation is kept at git tag `laravel-final`):

* The questionnaire now shows all applicable questions on one page. The Laravel UI's one-question-per-screen wizard has **not** been ported.
* The optional Gemini and Anthropic compliance drivers were **not** ported. The rule-based `backend_ai` engine is the only one.
* The Laravel email-verification and confirm-password screens are gone (verification was never enforced).
* **Not yet verified end to end:** the sign-up, Google, and guest-hand-over flows are covered by unit and database-security tests, but have not yet been exercised against a live Supabase project.

---

## 5. Technical & System Details

**Architecture**

* **Next.js 16 (App Router)** in [frontend/](frontend/) — the UI, plus a thin server layer (Server Actions) for the few things that must not run in a browser: creating and scoring sessions, reCAPTCHA verification, and account deletion. Built to deploy on **Vercel**.
* **Supabase** — Auth (email/password, Google, anonymous sign-in for guests), Postgres, and row level security. The schema lives in [supabase/migrations/](supabase/migrations/). There is no other backend service.
* **Rule engine** — [frontend/lib/compliance/](frontend/lib/compliance/) is a TypeScript port of the Laravel `BackendAiComplianceEngine`. It reads the clarification questions straight from [backend-ai/usb-c-cable-dataset/](backend-ai/usb-c-cable-dataset/) and applies the classification logic. **Nothing calls Python at runtime** — `backend-ai/app/classifier.py` and `ai.py` are the AI Engineer team's Python reference implementation (the dataset and the rules were designed there), and `backend-ai/` is treated as read-only input.
* **What's stored** — users (Supabase Auth), a profile row each, and `export_sessions` (category, material, the questionnaire snapshot, the user's answers, and the final result). The questions and classification rules are **not** copied into the database: a build step ([frontend/scripts/sync-dataset.mjs](frontend/scripts/sync-dataset.mjs)) copies them from `backend-ai/` into the app, so MAXPORT can never drift from what the AI Engineer team's dataset says.

**Application Flow**

```text
Browser ──► Next.js (Server Components, Server Actions) ──► Supabase (Auth + Postgres/RLS)
                          │
                          ▼
              ComplianceEngine (lib/compliance)
              reads the backend-ai dataset, pure TypeScript
                          │
                          ▼
              Candidate classification + advisory next steps
```

**Environment & Requirements**

* Node 24
* A Supabase project (or Docker Desktop for the local stack: `npx supabase start`)
* Optional: `GOOGLE` OAuth credentials (Google login), reCAPTCHA keys
* Python is **not** required to run MAXPORT — it's only relevant if you want to work on `backend-ai/`'s own reference scripts (see its `requirements.txt`)

Setup, scripts and deployment steps: [frontend/README.md](frontend/README.md). Environment variables: [.env.example](.env.example).

---

## 6. Product Screening — backend-ai Integration

The screening flow (Products → Questionnaire → Results) is persisted in the database, not just held in the browser.

Today, real screening is available for exactly **one combination**: category *Insulated Wires/Cables* → material **USB-C Cable** — precisely the coverage the AI Engineer team's dataset and rule engine actually have ([backend-ai/](backend-ai/)). Every other category/material is honestly marked **"Coming Soon"** in the UI ([frontend/lib/compliance/catalog.ts](frontend/lib/compliance/catalog.ts)) instead of a fallback that pretends to have a questionnaire.

* **`export_sessions`** — one row per screening session: category, material, the snapshotted questionnaire, the user's answers (can be partial), and the final result. Status is `in_progress` or `completed`.
* **Who can write what** — a browser may only autosave the `answers` of its own in-progress session; creating a session and scoring it happen on the server. Both rules are enforced by the database (column privileges + row level security), so a verdict can only ever come from the engine.
* **Resumable** — answers autosave as the user types. Leave and come back → open the same session from **History** and pick up where you left off. Completed sessions remain viewable any time and can't be edited.
* **Guests** — a guest is an anonymous Supabase user. Registering or logging in hands their sessions over to the real account ([frontend/lib/guest.ts](frontend/lib/guest.ts), `claim_guest_sessions` in the migrations), which refuses to move anything except anonymous → registered.
* **Answer format follows the dataset's schema exactly** — each question's `answer_type` in [02_clarification_questions.json](backend-ai/usb-c-cable-dataset/02_clarification_questions.json) maps as-is to the UI input: `boolean` (Yes/No), `enum` (dropdown from the provided `options`), `text`, `number`/`integer` (numeric input, with a unit where given), and `boolean_plus_text` (a Yes/No choice plus a free-text explanation).
* **Conditional questions (`trigger`)** — some questions only appear depending on how an earlier one was answered, e.g. `"voltage_rating_v <= 1000"`. [trigger-evaluator.ts](frontend/lib/compliance/trigger-evaluator.ts) parses the exact same `attribute op value` grammar the dataset uses — only a clause that actually parses is used as a skip gate; narrative triggers ("shipment setup", "classification remains ambiguous") aren't guessed at, and those questions are always shown. A *present but blank* answer counts as "not yet answered", not as satisfying the condition.
* **The engine** — `generateQuestionnaire()` and `evaluate()` ([engine.ts](frontend/lib/compliance/engine.ts)): a direct port of `backend-ai/app/classifier.py`'s logic (heading 8544 → subheading 8544.42 → 8-digit HS code based on insulation material + core diameter). The result is a **candidate HS classification**, never an official customs decision — see the disclaimer on the results page. For any other category/material it throws `ScreeningNotAvailableError` instead of pretending to have an answer. `COMPLIANCE_ENGINE` accepts only `backend_ai`; anything else fails loudly.
* **Testing** — `npm test` in [frontend/](frontend/) runs 79 tests with no Docker or Supabase project needed:
  * ~8,000 **parity cases** recorded from the original PHP engine at git tag `laravel-final` ([__fixtures__/](frontend/lib/compliance/__fixtures__/)); the TypeScript port must reproduce every one exactly.
  * **Database-security tests** that run the real migrations in an in-process Postgres and try to break them: reading another user's session, forging a verdict, editing a completed session, calling server-only functions as a browser.
  * Tests for the guest hand-over token, redirect safety and reCAPTCHA verification.

---

## 7. Roadmap

Beyond the current MVP, MAXPORT could grow toward a fuller export-readiness platform:

* **Document Preparation** — the second half of the original two-phase vision (screening → document checklist), not yet built.
* Screening for the other 4 product categories (Electrical Machines, Telecommunications, Semiconductors, Capacitors).
* Support for export destinations beyond Singapore.
* An "Export Readiness Score" and a dynamic document checklist.
* Deeper integration with official regulatory sources, and AI-assisted explanation of regulations.
* The one-question-per-screen questionnaire from the previous UI, and optional LLM-backed drivers behind the same engine interface.
* The **Verification** nav item already reserved in the sidebar (currently shown as unavailable).

---

## 8. Disclaimer

MAXPORT is a **prototype / hackathon project**. The screening results and information it provides are **not an official decision from a regulator or trade authority**. Users must still verify current regulations and requirements through official sources before acting on them — the results page repeats this next to every classification.

---

## 9. Tech Stack & Development

| Layer     | Technology                                              |
| --------- | -------------------------------------------------------- |
| Frontend  | Next.js 16 (App Router), React 19, Tailwind CSS 4        |
| Backend   | Next.js Server Actions + Supabase                        |
| Database  | Supabase Postgres, row level security                    |
| Auth      | Supabase Auth (email/password, Google, anonymous guests) |
| Rule data | Static JSON dataset from `backend-ai/`, synced at build  |
| Tests     | Vitest (+ PGlite for database security tests)            |
| Deploy    | Vercel (app) + Supabase (database/auth) — target         |

### Running Locally

```bash
npx supabase start            # needs Docker Desktop; prints the URL and keys
cp .env.example .env          # paste the values printed above
docker compose up --build --watch   # http://localhost:3000
```

Or without Docker for the app itself:

```bash
cp .env.example frontend/.env.local
cd frontend && npm install && npm run dev
```

The compose file runs only the Next.js app; Supabase is started separately by its CLI. Details and caveats: [frontend/README.md](frontend/README.md).

Run tests: `npm test` (from [frontend/](frontend/)). On Windows use PowerShell or cmd rather than Git Bash — see [frontend/README.md](frontend/README.md).

### Design System

Colors are taken directly from the designer's UI/UX mockup (no longer kept in the repo; it is in git history before the Next.js migration) — a Material 3 scheme with source color blue `#0051D5`.

| Role                      | Token            | Hex       |
| -------------------------- | ---------------- | --------- |
| Primary (CTA, active nav)  | `brand-600`      | `#0051D5` |
| Primary container          | `brand-100`      | `#DBE1FF` |
| Card & sidebar             | `surface`        | `#FCF8FA` |
| Content background         | `canvas`         | `#F8FAFC` |
| Filled field               | `surface-field`  | `#EEEAEC` |
| Primary text               | `ink`            | `#1B1B1D` |
| Secondary text             | `ink-muted`      | `#45464D` |
| Marketing headline         | `ink-navy`       | `#131B2E` |
| Success                    | `success-50/700` | `#DCFCE7` / `#15803D` |
| Danger                     | `danger-100/700` | `#FFDAD6` / `#93000A` |
| Auth page hero panel       | `hero`           | `#C8C9D6` |

Structure:

* Color/font/radius/shadow tokens and component classes (`btn-*`, `field-*`, `card`, `badge-*`, `alert-*`, `side-link`) — [frontend/app/globals.css](frontend/app/globals.css) (Tailwind 4 `@theme` / `@utility`)
* Shared form pieces — [frontend/components/form.tsx](frontend/components/form.tsx)
* Navigation — [frontend/app/(app)/layout.tsx](frontend/app/(app)/layout.tsx)

Don't write raw colors in components — use the tokens above so every page stays on one theme.

### Logo & Brand Assets

The logo reuses the same shape as the app's own icon: a `brand-600` tile with a shield (compliance) and an upward line (maximize) inside it.

| File                                                   | Used for                                     |
| ------------------------------------------------------- | ---------------------------------------------- |
| `frontend/public/logo/maxport-mark.svg`                 | **Master** — source for every other asset      |
| `frontend/public/logo/maxport-mark-bold.svg`            | Bold master variant, for sizes ≤48px           |
| `frontend/public/logo/maxport-mark-{80,192,512}.png`    | Mark PNG                                       |
| `frontend/public/logo/maxport-lockup.png`               | Mark + wordmark, transparent background        |
| `frontend/public/logo/maxport-lockup-tagline.png`       | Lockup with the "Export Compliance" tagline (used at the top of this README) |
| `frontend/app/favicon.ico`                              | Favicon, 16+32+48 in one file                  |
| `frontend/public/favicon-{16x16,32x32,48x48}.png`       | Favicon PNG                                    |
| `frontend/app/apple-icon.png`                           | iOS home-screen icon (180px)                   |
| `frontend/public/site.webmanifest`                      | PWA manifest                                   |

Changing the logo? Edit the master SVG, then rebuild every derived asset (needs Chrome or Edge installed):

```bash
cd frontend
npm i --no-save puppeteer-core
node scripts/build-logo.mjs
```

### Deployment

See the *Deploying* section of [frontend/README.md](frontend/README.md). The app is set up to deploy on **Vercel** with **Supabase**; nothing in this repository switches [www.maxport.my.id](https://www.maxport.my.id) over from the previous Railway deployment, which is a manual cutover step. CI lives in [.github/workflows/maxport.yml](.github/workflows/maxport.yml).

---

## Project

**MAXPORT**

**Export Readiness Assistant for Indonesian Entrepreneurs**

Built for **MATRIX Hackathon** · [www.maxport.my.id](https://www.maxport.my.id)

> **Maximize Your Export, Minimize The Risk.**
