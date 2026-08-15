<img src="public/logo/maxport-lockup-tagline.png" alt="MAXPORT" height="72">

# MAXPORT

> **Maximize Your Export, Minimize The Risk**

*Export Readiness Assistant for Indonesian Entrepreneurs* · [www.maxport.my.id](https://www.maxport.my.id) · Built for **MATRIX Hackathon**

---

## 1. Project Overview

**MAXPORT** is a web application that helps beginner exporters — particularly those exporting **electronic products from Indonesia to Singapore** (a common route being Batam → Singapore) — perform an initial screening before starting the export process.

![MAXPORT dashboard](public/screenshot/dashboard.png)

### Problem

* Beginner exporters often don't know whether their product specifications meet export requirements.
* Regulatory, safety, or standards information is scattered and hard to piece together.
* Exporters struggle to identify which documents need to be prepared, and how their product should even be classified (HS code) for customs.

> **Beginner exporters often fail or get delayed in the export process because of bureaucratic complexity, decentralized export information, and product specifications that don't match applicable standards.**

### Solution

MAXPORT performs **specification-based screening** through a one-question-at-a-time questionnaire tailored to the product category selected. Today that screening is real and working end-to-end for **one product**: USB-C cables under Insulated Wires/Cables (see [§4](#4-whats-actually-built) for exactly why, and what's not there yet).

For a screened product, MAXPORT returns:

* **Candidate HS classification** — a candidate Harmonized System code (heading → subheading → 8-digit code) derived from the answers given. This is explicitly a *candidate*, not an official customs ruling.
* **Next steps** — an advisory checklist (Indonesian export-restriction/Lartas check, Singapore HS/AHTN lookup, Competent Authority identification, etc.) built from the answers, not a generic list.

**Document Preparation** — a guided checklist of export documents to prepare — is part of the original product vision but **is not built yet**. It's listed under [§7 Roadmap](#7-roadmap), not presented here as a shipped feature.

---

## 2. How It Works

```text
┌──────────────────────┐
│   Select Category    │   5 categories listed; only Insulated Wires/Cables
│     & Material        │   → USB-C Cable is actually screenable today
└──────────┬───────────┘
           ▼
┌──────────────────────┐
│  Questionnaire        │   One question per screen, some conditional on
│  (one Q at a time)    │   earlier answers, resumable, works for guests
└──────────┬───────────┘
           ▼
┌──────────────────────┐
│  Candidate HS         │   Classification + advisory next steps —
│  Classification       │   never a pass/fail "compliant" verdict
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

This section exists so the README doesn't oversell the prototype. Built and working:

* **Product Screening** for USB-C Cable — category picker, one-question-at-a-time questionnaire (with conditional/skippable questions), autosave + resume, candidate HS classification, advisory next steps.
* **Guest-accessible flow** — category selection and the full questionnaire work without an account; only the final submit requires login/register, and the in-progress session is claimed and scored automatically right after.
* **Google login** (optional, shows only if configured) and **email/password auth** via Laravel Breeze. Email verification is intentionally not required.
* **reCAPTCHA v2** on login/register (optional, shows only if configured).
* **History** — list of past screening sessions per user, resumable if still in progress.
* **Dashboard** — total exports, pending count, candidate-found count, recent activity.
* Two **alternative AI-driven compliance drivers** (`gemini`, `anthropic`) exist behind the same interface as the default rule-based engine, for experimentation — see [§6](#6-product-screening--backend-ai-integration).

Not built yet (see [§7 Roadmap](#7-roadmap)): Document Preparation, the other 4 product categories, an "Export Readiness Score," a documents checklist, and the "Verification" nav item visible (as "Soon") in the sidebar.

---

## 5. Technical & System Details

**Architecture**

* **Laravel 13 (PHP 8.4)** — the entire application: frontend (Blade + Alpine.js + Tailwind), backend, and business logic. There is no separate API service; Laravel serves everything.
* **Rule engine** — `App\Services\Compliance\BackendAiComplianceEngine` reads the clarification questions and classification rules straight from JSON files in [backend-ai/usb-c-cable-dataset/](backend-ai/usb-c-cable-dataset/) and runs a PHP port of that logic. **Nothing here calls Python at request time** — `backend-ai/app/classifier.py` and `ai.py` are the AI Engineer team's Python reference implementation (the dataset and the rules were designed there), but MAXPORT's live rule evaluation is pure PHP reading static JSON. `backend-ai/app/main.py` is currently an empty file, so there is no running Python service to call even optionally.
* **Gemini / Anthropic (optional)** — `GeminiComplianceEngine` and `AnthropicComplianceEngine` implement the same `ComplianceEngine` contract and can generate questions/verdicts via an LLM instead of the static dataset. Neither is the default; Gemini in particular hasn't been verified end-to-end against Google's current API (see [§6](#6-product-screening--backend-ai-integration)).
* **MySQL 8** — stores users and `export_sessions` (category, material, the questionnaire snapshot, the user's answers, and the final result). It does **not** store the questions or classification rules themselves — those are read live from the JSON dataset every time, specifically so MAXPORT can never drift from what the AI Engineer team's dataset actually says.

**Application Flow**

```text
User → Laravel Web App → ComplianceEngine (interface)
                              │
                 ┌────────────┴────────────┐
                 ▼                         ▼
      BackendAiComplianceEngine   Gemini / Anthropic driver
      (default — reads JSON        (optional — calls an LLM)
       dataset, pure PHP logic)
                 │                         │
                 └────────────┬────────────┘
                              ▼
                   Candidate classification
                     + advisory next steps
```

**Environment & Requirements**

* PHP ≥ 8.3 and Composer (production image uses PHP 8.4)
* Node 20+ (Vite build for Tailwind/Alpine assets)
* MySQL 8
* A web server — the shipped `Dockerfile` bundles nginx + php-fpm; deployed today on **Railway**
* Optional, only if the corresponding driver is enabled: `GEMINI_API_KEY` or `ANTHROPIC_API_KEY`
* Optional: `GOOGLE_CLIENT_ID`/`SECRET` (Google login), `CAPTCHA_SITE_KEY`/`SECRET_KEY` (reCAPTCHA)
* Python is **not** required to run MAXPORT itself — it's only relevant if you want to work on `backend-ai/`'s own reference scripts directly (see its `requirements.txt`)

---

## 6. Product Screening — backend-ai Integration

The "New Export" flow (Products → Questionnaire → Results) is persisted in the database, not just held in the browser, and the questionnaire shows **one question per screen**.

Today, real screening is available for exactly **one combination**: category *Insulated Wires/Cables* → material **USB-C Cable** — precisely the coverage the AI Engineer team's dataset and rule engine actually have ([backend-ai/](backend-ai/)). Every other category/material is honestly marked **"Coming Soon"** in the UI (see `ProductScreeningController::CATEGORIES` / `MATERIALS`) instead of a fallback that pretends to have a questionnaire.

* **`export_sessions`** — one row per screening session: category, material, the snapshotted questionnaire, the user's answers (can be partial), and the final classification result. Status is `in_progress` or `completed`.
* **Resumable** — answers autosave on every question (`PATCH /products/{session}/progress` via `fetch()` from Alpine). Leave and come back → open the same session from **History** and the questionnaire picks up from the first unanswered question. Completed sessions remain viewable any time.
* **`BackendAiDataset`** — reads the JSON files in [backend-ai/usb-c-cable-dataset/](backend-ai/usb-c-cable-dataset/) directly (clarification questions, classification rules, Indonesian export-restriction/Lartas rules, Singapore import rules, source list) — **not** duplicated into MAXPORT's own database, so there's never a drift risk between the AI Engineer team's dataset and what MAXPORT shows. Cached for 5 minutes (`Cache::remember`), not stored permanently.
* **Answer format follows the dataset's schema exactly** — not forced into fixed multiple-choice. Each question's `answer_type` in [02_clarification_questions.json](backend-ai/usb-c-cable-dataset/02_clarification_questions.json) maps as-is to the UI input: `boolean` (Yes/No), `enum` (dropdown from the provided `options`), `text` (free typing), `number`/`integer` (numeric input, with a unit where given), and `boolean_plus_text` (a Yes/No choice plus a free-text explanation — used for questions like "Is this cable for telecommunications use? Please describe...").
* **Conditional questions (`trigger`)** — some questions only appear depending on how an earlier one was answered, e.g. `"voltage_rating_v <= 1000"`. `TriggerEvaluator` (PHP, [app/Services/Compliance/TriggerEvaluator.php](app/Services/Compliance/TriggerEvaluator.php)) and its JS counterpart in [products/show.blade.php](resources/views/products/show.blade.php) parse the exact same `attribute op value` grammar — only a clause that actually parses is used as a skip gate; narrative triggers ("shipment setup", "classification remains ambiguous") aren't guessed at, and those questions are always shown. Both sides treat a *present but blank* answer as "not yet answered," not as satisfying the condition — a subtle bug class that surfaced once and is now covered by regression tests.
* **`App\Contracts\ComplianceEngine`** — the source of the questionnaire (`generateQuestionnaire()`) and the classification result (`evaluate()`). Three implementations, selected via `COMPLIANCE_ENGINE`:
  * `BackendAiComplianceEngine` (default, `backend_ai`) — reads from `BackendAiDataset` above, a direct port of `backend-ai/app/classifier.py`'s logic (heading 8544 → subheading 8544.42 → 8-digit HS code based on insulation material + core diameter). The result is a **candidate HS classification**, never an official customs decision — see the disclaimer on the results page. For any category/material other than USB-C Cable, it throws `ScreeningNotAvailableException` instead of pretending to have an answer. This is what the test suite and offline demos use — no internet connection required.
  * `GeminiComplianceEngine` (`gemini`) — calls Google Gemini (Interactions API, structured output). Requires `GEMINI_API_KEY`. **Not verified end-to-end** against Google's current public API — passes its own mocked test suite, but hasn't been confirmed working live.
  * `AnthropicComplianceEngine` (`anthropic`) — calls the Anthropic Messages API (tool-use, structured output). Requires `ANTHROPIC_API_KEY`.
  * The active implementation is bound in `AppServiceProvider` based on `config('compliance.driver')` — the controller and views don't know or care which one is running.
* **Testing** — `BackendAiDatasetTest` and `BackendAiComplianceEngineTest` ([tests/Feature/Services/](tests/Feature/Services/)) read the *real* dataset files (not fixtures) and exercise every branch of `classify()`/`nextSteps()`; `TriggerEvaluatorTest` ([tests/Unit/Services/](tests/Unit/Services/)) tests the trigger grammar, including that every real narrative trigger in the dataset is correctly unparseable. `GeminiComplianceEngineTest` and `AnthropicComplianceEngineTest` are tested with `Http::fake()` (success, missing API key, non-2xx, unexpected payload shape, connection errors) without ever calling a real API.

---

## 7. Roadmap

Beyond the current MVP, MAXPORT could grow toward a fuller export-readiness platform:

* **Document Preparation** — the second half of the original two-phase vision (screening → document checklist), not yet built.
* Screening for the other 4 product categories (Electrical Machines, Telecommunications, Semiconductors, Capacitors).
* Support for export destinations beyond Singapore.
* An "Export Readiness Score" and a dynamic document checklist.
* Deeper integration with official regulatory sources, and AI-assisted explanation of regulations.
* User/product profile persistence across sessions.
* The **Verification** nav item already reserved in the sidebar (currently shown as "Soon").

---

## 8. Disclaimer

MAXPORT is a **prototype / hackathon project**. The screening results and information it provides are **not an official decision from a regulator or trade authority**. Users must still verify current regulations and requirements through official sources before acting on them — the results page repeats this next to every classification.

---

## 9. Tech Stack & Development

| Layer    | Technology                                            |
| -------- | ------------------------------------------------------ |
| Backend  | Laravel 13 (PHP 8.4)                                   |
| Database | MySQL 8                                                 |
| Frontend | Blade + Tailwind CSS 3 + Alpine.js (Vite)               |
| Auth     | Laravel Breeze (Blade) + Socialite (Google, optional)   |
| Rule data | Static JSON dataset from `backend-ai/`, read at runtime |
| Deploy   | Railway (Docker build)                                  |

### Running Locally

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate

mysql -u root -p -e "CREATE DATABASE maxport_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed   # --seed only creates a demo user; the Product Screening
                              # questionnaire is read live from backend-ai/, nothing to seed

npm run dev          # terminal 1
php artisan serve    # terminal 2 → http://localhost:8000
```

Run tests: `php artisan test` (107 tests as of this writing, SQLite in-memory).

### Design System

Colors are taken directly from the UI/UX mockup ([ui/3-52-pm](ui/3-52-pm)) — a Material 3 scheme with source color blue `#0051D5`.

| Role                      | Token            | Hex       |
| -------------------------- | ---------------- | --------- |
| Primary (CTA, active nav)  | `brand-600`      | `#0051D5` |
| Primary container          | `brand-100`      | `#DBE1FF` |
| Card & sidebar              | `surface`        | `#FCF8FA` |
| Content background          | `canvas`         | `#F8FAFC` |
| Filled field                 | `surface-field`  | `#EEEAEC` |
| Primary text                 | `ink`            | `#1B1B1D` |
| Secondary text                | `ink-muted`      | `#45464D` |
| Marketing headline             | `ink-navy`       | `#131B2E` |
| Success                         | `success-50/700` | `#DCFCE7` / `#15803D` |
| Danger                           | `danger-100/700` | `#FFDAD6` / `#93000A` |
| Auth page hero panel               | `hero`           | `#C8C9D6` |

Structure:

* Color/font/radius/shadow tokens — [tailwind.config.js](tailwind.config.js)
* Component classes (`btn-*`, `field-*`, `card`, `badge-*`, `alert-*`, `side-link`) — [resources/css/app.css](resources/css/app.css)
* Blade components — [resources/views/components/](resources/views/components/) (`x-icon`, `x-card`, `x-badge`, `x-stat`, `x-empty-state`, `x-form.field`, `x-form.password`, `x-user-avatar`, `x-side-link`, `x-nav-link`)
* Navigation is defined once in [config/maxport.php](config/maxport.php)

Don't write raw colors in Blade — use the tokens above so every page stays on one theme. Adding a new page just needs `<x-app-layout>` plus the existing components.

### Logo & Brand Assets

The logo reuses the same shape as the app's own icon: a `brand-600` tile with a shield (compliance) and an upward line (maximize) inside it.

| File                                          | Used for                                     |
| ---------------------------------------------- | ---------------------------------------------- |
| `public/logo/maxport-mark.svg`                 | **Master** — source for every other asset      |
| `public/logo/maxport-mark-bold.svg`            | Bold master variant, for sizes ≤48px           |
| `public/logo/maxport-mark-{80,192,512}.png`    | Mark PNG (used by `<x-application-logo>`)      |
| `public/logo/maxport-lockup.png`               | Mark + wordmark, transparent background        |
| `public/logo/maxport-lockup-tagline.png`       | Lockup with the "Export Compliance" tagline (used at the top of this README) |
| `public/screenshot/dashboard.png`              | Dashboard screenshot (used in [§1](#1-project-overview)) |
| `public/favicon.ico`                           | Favicon, 16+32+48 in one file                  |
| `public/favicon-{16x16,32x32,48x48}.png`       | Favicon PNG                                    |
| `public/apple-touch-icon.png`                  | iOS home-screen icon (180px)                   |
| `public/site.webmanifest`                      | PWA manifest                                   |

Favicon tags and the manifest are wired up once in [resources/views/partials/head.blade.php](resources/views/partials/head.blade.php), included by every layout.

Changing the logo? Edit the master SVG, then rebuild every derived asset:

```bash
npm i -D puppeteer-core   # once, needs Chrome/Edge installed
npm run logo
```

### Deployment

See [DEPLOYMENT.md](DEPLOYMENT.md). Production runs on **Railway** ([www.maxport.my.id](https://www.maxport.my.id)), building directly from the same `Dockerfile` used locally ([railway.json](railway.json), [railway.worker.json](railway.worker.json)).

---

## Project

**MAXPORT**

**Export Readiness Assistant for Indonesian Entrepreneurs**

Built for **MATRIX Hackathon** · [www.maxport.my.id](https://www.maxport.my.id)

> **Maximize Your Export, Minimize The Risk.**
