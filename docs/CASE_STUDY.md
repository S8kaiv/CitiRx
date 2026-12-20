# CitiRx — Engineering Case Study

**Role:** Full-Stack Web Developer
**Stack:** PHP 8.5, Laravel 13, Blade, Alpine.js 3, Tailwind CSS 3, Vite 8, MySQL 8.4 / TiDB, OpenSpout, Resend, Pest 5, Playwright, Railway, GitHub Actions

---

## 1. The Problem
Pharmacy students preparing for the Philippine Pharmacy Licensure Examination (PhLE) typically study using static reviewers that treat every learner the same. They lack a reliable way to measure readiness across the official 6-domain / 20-competency PhLE Table of Specifications (TOS), while faculty and deans lack structured tools to spot at-risk cohorts, intervene early, and govern validated research assessments without leaking exam questions.

## 2. The Solution
CitiRx is a multi-role adaptive review and academic assessment platform built for four distinct roles—**Students**, **Faculty**, **Deans**, and **Administrators**:
- **Students** take a 60-item Form A Diagnostic, receive competency-level Bayesian Knowledge Tracing (BKT) readiness estimates (`0–100%`) and Study Coach recommendations, drill weak areas via Adaptive Practice and Rx Vault (mistakes/bookmarks/flashcards/Micro Pearls), and take a timed 100-item Form B Mock Board.
- **Faculty** monitor their assigned cohort's domain/competency mastery, run item analysis, export student analysis workbooks, and log/complete targeted interventions.
- **Deans** oversee multi-cohort analytics, bulk-import official enrolled student rosters, manage cohort class codes, review student official-name requests, and author/approve research assessment versions.
- **Administrators** manage users, roles, question banks, immutable Form A/B publication workflows, research analytics (MAE/RMSE, Wilcoxon signed-rank, multi-sheet `.xlsx` exports), audit logs, and system health monitoring.

## 3. Architecture & Key Technical Decisions

### Service-Oriented Domain Architecture
Business logic is separated from thin HTTP controllers into dedicated services (50 services, 36 Eloquent models, 7 role-scoped route files) covering BKT mastery calculation, readiness scoring, adaptive question selection, research form versioning, Excel/CSV import workflows, and audit logging.

### Strict Assessment & Research Governance
- **Instrument separation:** Standard practice questions are strictly isolated from Form A (pre-test) and Form B (post-test) items so research instruments are never exposed during practice.
- **Immutable form versions:** Published or previously served research forms cannot be edited in place; changes require copying to a new draft, passing blueprint validation, Dean approval, and password-confirmed Admin publication.
- **Fullscreen & timer enforcement:** Mock Boards enforce server-side deadlines with scheduled background finalization (`mock-board:finalize-expired`), paired with client-side autosave and focus-mode guards.

### Data Integrity, Privacy & Security
- **Referential safety:** Foreign keys use `restrictOnDelete` across historical, research, and audit tables paired with `SoftDeletes` and transactional PII anonymization on account deactivation—preserving audit trails and research records without retaining deleted users' personal data.
- **Defense in depth:** Every role group uses custom middleware (`student`, `faculty`, `dean`, `admin`, `research-editor`, `pearl-editor`) **plus** server-side resource ownership and cohort-scope checks on sessions, bookmarks, imports, and interventions.
- **Abuse & policy controls:** Rate limiting (`throttle:10,1`) on spreadsheet upload preview endpoints, email domain allow/blocklist enforcement across registration and profile updates, `PreventAuthenticatedPageCaching` headers to block back-button leaks after logout, and strict `Model::preventLazyLoading()` enabled in non-production environments to prevent N+1 queries.

## 4. Verification & Deployment
- **Automated testing:** 536 Pest unit and feature tests (4,997 assertions) running against MySQL 8.4, plus Playwright headless Chromium browser tests covering authentication/back-button security and fullscreen practice flows.
- **CI/CD:** GitHub Actions ([quality.yml](../.github/workflows/quality.yml)) enforces `composer audit --locked`, Laravel Pint formatting, Vite asset builds, fresh migrations, Pest tests, and Playwright browser tests on every PR to `main`.
- **Production infrastructure:** Deployed on Railway (web service + dedicated scheduler worker running `schedule:work`) backed by TiDB over TLS and Resend for transactional email.
