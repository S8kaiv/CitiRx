# CitiRx

**Adaptive Learning and Predictive Board-Readiness Platform for PhLE Reviewees**

CitiRx is a role-based web application built for Pharmacy Licensure Examination (PhLE) review and academic capstone research. It combines a 60-item diagnostic assessment, adaptive practice, Bayesian Knowledge Tracing (BKT), board-readiness analytics, personalized study guidance, faculty interventions, controlled research-form versioning, and gamified study progression.

> [!IMPORTANT]
> **Research & Academic Notice:** Software readiness does not make question content or study instruments valid. Before official data collection, qualified pharmacy reviewers must approve the questions, blueprint assignments, rationales, cognitive levels, source permissions, scoring rules, and research protocol. The Dean reviews and approves each complete Form A and Form B version inside CitiRx before an Administrator publishes it.

---

## Table of Contents

- [Who Uses CitiRx?](#who-uses-citirx)
- [Quick Start: Run CitiRx on Your PC (Beginner Guide)](#quick-start-run-citirx-on-your-pc-beginner-guide)
- [Sample Demo Accounts](#sample-demo-accounts)
- [Troubleshooting](#troubleshooting)
- [PhLE Table of Specifications](#phle-table-of-specifications)
- [How Research Forms & Readiness Work](#how-research-forms--readiness-work)
- [Technology Stack](#technology-stack)
- [Developer & Deployment Reference](#developer--deployment-reference)
- [Academic Use](#academic-use)

---

## Screenshots

| Landing Page | Student Dashboard & Study Coach |
|---|---|
| ![CitiRx Landing Page](docs/screenshots/01-landing.png) | ![Student Dashboard](docs/screenshots/02-student-dashboard.png) |

| Adaptive Practice / Assessment | Faculty & Dean Analytics |
|---|---|
| ![Assessment Mode](docs/screenshots/03-assessment.png) | ![Faculty and Dean Dashboard](docs/screenshots/04-faculty-dean.png) |

| Admin Research Analytics & Audit Center |
|---|
| ![Admin Analytics](docs/screenshots/05-admin-analytics.png) |

> Read the full engineering breakdown in the **[CitiRx Case Study](docs/CASE_STUDY.md)**.

---

## Who Uses CitiRx?

### Student
- **Onboarding & Security:** Account registration, email validation, cross-device email verification (auto-redirects once verified, with Admin manual verification as fallback), password reset, and profile settings.
- **Diagnostic (Form A):** 60-item baseline pre-test with autosave and resume support, scored against the official PhLE Table of Specifications.
- **Board Readiness & Study Coach:** Competency-level Bayesian Knowledge Tracing (BKT), estimated board-readiness score (`0–100%`), personalized study plans, and Study Coach guidance.
- **Adaptive Practice:** Immediate feedback with research-form questions automatically excluded.
- **Mock Board (Form B):** Timed 100-question / 100-minute post-test with autosave, server-enforced timer, and resume support.
- **Study Tools:** Rx Vault (mistakes, bookmarks, notes, focused drills), Micro Pearls library, domain/topic Flashcards, cohort leaderboard, XP, levels, badges, and unlockable themes (Theme Locker).

### Faculty
- **Cohort Hub & Dashboard:** Cohort-level performance overview (`/faculty/cohorts`) restricted to their assigned cohort.
- **Weakness Triage:** Domain and competency weakness summaries.
- **Student Interventions:** Create, track, and complete targeted student support notes.
- **Micro Pearls:** Author, bulk-import, and submit Micro Pearls for review.

### Dean
- **Dedicated Workspace:** Split across **Dashboard**, **Students (+ Name Requests)**, **Roster**, **Cohorts**, **Interventions**, **Practice Questions**, **Item Analysis**, **Research Reviews**, and **Form Editor**.
- **Student Records & Enrollment:** Bulk-upload official enrolled student rosters (`.xlsx`/`.csv`), manage cohort class codes, edit official student names, and approve/decline student name-change requests.
- **Research Form Governance:** Author Form A (60 items) and Form B (100 items) in-app, review blueprint alignment, and approve a complete version to **Validated** (or return it to **Draft** with notes).
- **Clear Boundaries:** Account/role management, research analytics, audit logs, system health, and form publication remain Administrator-only.

### Administrator
- **User, Roster & Cohort Management:** Search, role-safe updates, audited manual email verification fallback, soft delete/restore, official enrolled student roster imports, cohort creation/archiving, cohort class codes, post-test windows, and audited bulk student cohort assignment.
- **Question Bank & Research Forms:** Question editing/locking, immutable Form A & Form B version lifecycle, readiness audits, and password-confirmed publication.
- **Research Analytics:** Participant inclusion/exclusion/withdrawal (with audited bulk inclusion), descriptive statistics, MAE/RMSE, Wilcoxon signed-rank analysis, and multi-sheet Excel (`.xlsx`) export.
- **Operations:** Micro Pearl publication workflows, immutable audit logs with CSV export, and read-only System Health monitoring (`/admin/system-health`).

---

## Quick Start: Run CitiRx on Your PC (Beginner Guide)

Follow these steps if you want to run a local copy of CitiRx on a Windows or macOS computer. No prior Laravel experience is required.

### Step 0: Install the required free tools

1. **PHP 8.4+, Composer, and MySQL 8**
   - **Windows (easiest):** Install **[Laragon](https://laragon.org/download/)** — it bundles PHP, Composer, and MySQL in one app. Click **Start All** inside Laragon so MySQL is running.
   - *(Alternative: install [Laravel Herd](https://herd.laravel.com/) for PHP + Composer, and [MySQL Community Server](https://dev.mysql.com/downloads/installer/) for the database.)*
2. **Node.js 22 (LTS)** — Download from **[nodejs.org](https://nodejs.org/)** and run the installer with default options.
3. **Git** — Download from **[git-scm.com](https://git-scm.com/downloads)** *(or click the green **Code → Download ZIP** button at the top of this GitHub page and extract the folder)*.

---

### Step 1: Download the project

Open **PowerShell** (Windows) or **Terminal** (macOS) and run:

```powershell
git clone https://github.com/S8kaiv/CitiRx.git
Set-Location CitiRx
```

*(If you downloaded the ZIP instead, extract it, open PowerShell inside the extracted `CitiRx` folder, and skip to Step 2.)*

---

### Step 2: Install the app's libraries

This downloads the PHP and JavaScript packages CitiRx depends on (takes 1–2 minutes):

```powershell
composer install
npm ci
```

---

### Step 3: Create the local settings file (`.env`)

Copy the example settings file and generate a security key:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

---

### Step 4: Create the MySQL database

1. Make sure **MySQL is running** (in Laragon, click **Start All**).
2. Open your database tool (in Laragon click **Database**, or open **phpMyAdmin** / **MySQL Workbench**).
3. Create a new empty database named:
   - **`citirx`** *(required to run the app)*
   - **`citirx_testing`** *(only needed if you plan to run automated tests)*
   *(If you prefer SQL, run `CREATE DATABASE citirx;`.)*
4. Open the `.env` file in Notepad or VS Code and check that the database lines match your MySQL login (Laragon's default is `root` with an empty password):

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=citirx
DB_USERNAME=root
DB_PASSWORD=
```

> [!CAUTION]
> Never commit `.env` to Git — it holds your local passwords and keys.

---

### Step 5: Set up the database tables, sample data, and interface

Run these two commands to create all tables, add sample accounts/questions, and build the styling:

```powershell
php artisan migrate:fresh --seed
npm run build
```

> [!WARNING]
> `migrate:fresh` erases and rebuilds the database configured in `.env`. Only run it on a local test database — never on live pilot or production data.

---

### Step 6: Start CitiRx

Run this single command:

```powershell
php artisan serve
```

Open your browser and go to **[http://127.0.0.1:8000](http://127.0.0.1:8000)**.
Press **`Ctrl + C`** in the terminal whenever you want to stop the server.

---

## Sample Demo Accounts

After running `php artisan migrate:fresh --seed`, you can log in right away with these local-only accounts:

| Role | Email | Password |
|---|---|---|
| **Administrator** | `admin@citirx.test` | `password` |
| **Faculty** | `faculty@citirx.test` | `password` |
| **Student** | `juan@citirx.test` | `password` |

*These accounts exist only in `local` and `testing` environments. Never reuse these passwords in production.*

---

## Troubleshooting

| Problem | Quick Fix |
|---|---|
| **`SQLSTATE[HY000] [2002] Connection refused`** | MySQL is not running. Open Laragon (or your MySQL service) and click **Start All**. |
| **`Unknown database 'citirx'`** | Create an empty MySQL database named `citirx` (Step 4), then re-run Step 5. |
| **Page looks plain / unstyled** | Run `npm run build` and refresh your browser. |
| **Port `8000` is already in use** | Run `php artisan serve --port=8001` and open `http://127.0.0.1:8001`. |
| **Testing student signup locally** | By default (`MAIL_MAILER=log`), verification links are written to `storage/logs/laravel.log`, or you can log in as **Admin → Users** to manually verify the student. |

---

## PhLE Table of Specifications

CitiRx tracks **6 PhLE domains** and **20 competencies** totaling **100%**:

| No. | Domain | Weight | Competencies |
|---:|---|---:|---:|
| 1 | Pharmaceutical Chemistry | 20.0% | 3 |
| 2 | Pharmacognosy/Biochemistry | 15.0% | 2 |
| 3 | Practice of Pharmacy | 17.5% | 4 |
| 4 | Pharmacology-Pharmacokinetics | 15.0% | 3 |
| 5 | Pharmaceutics | 17.5% | 4 |
| 6 | Quality Control/Quality Assurance | 15.0% | 4 |
| | **Total** | **100%** | **20** |

---

## How Research Forms & Readiness Work

- **Strict separation of instruments:** Standard questions power Adaptive Practice, **Form A** (`pre_test_a`, 60 items — 10 per domain) is the diagnostic/pre-test, and **Form B** (`post_test_b`, 100 items / 100 minutes — provisional allocation `20, 15, 18, 15, 17, 15` across Domains 1–6) is the Mock Board/post-test.
- **Immutable versions:** Published or previously served versions cannot be edited in place; changes require copying to a new Draft, completing all items (in-app or via **Question Bank → Import research CSV**), getting **Dean approval** (which moves it to **Validated**), and having an **Administrator** publish it with password confirmation.
- **Bayesian Knowledge Tracing (BKT) & Readiness:** Every diagnostic and adaptive practice response updates competency-level mastery (`P(L)`), weighted against the official PhLE Table of Specifications to compute an estimated board-readiness percentage (`0–100%`) and personalized Study Coach recommendations.

---

## Technology Stack

- **Backend:** PHP 8.5, Laravel 13, Eloquent ORM, Service-oriented domain architecture (50 services, 36 models)
- **Frontend:** Blade templates, Alpine.js 3, Tailwind CSS 3, Vite 8
- **Database:** MySQL 8.4 (local & CI), TiDB Serverless over TLS (production)
- **Imports / Exports & Mail:** OpenSpout (`.xlsx`/`.csv` roster, question, pearl, and analytics workbooks), Resend (transactional email)
- **Quality & Testing:** Pest 5 (530+ feature & unit tests), Playwright browser tests, Laravel Pint, GitHub Actions CI
- **Deployment:** Railway (web + scheduler worker)

---

## Developer & Deployment Reference

### Key Engineering Decisions
- **Database integrity:** Strict foreign keys (`restrictOnDelete` on historical/research tables) paired with `SoftDeletes` and PII anonymization on account deactivation so audit logs and research records remain intact.
- **Security controls:** Role-based middleware (`student`, `faculty`, `dean`, `admin`, `research-editor`, `pearl-editor`), server-side resource ownership checks on every assessment/bookmark/import route, rate-limited spreadsheet uploads, email domain allow/blocklist enforcement, and `PreventAuthenticatedPageCaching` headers.
- **CI/CD guardrails:** Every push/PR to `main` runs `composer audit --locked`, `vendor/bin/pint --test`, `npm run build`, `migrate:fresh`, Pest tests against MySQL 8.4, and headless Chromium browser tests.

### Automated Tests & Code Style
```bash
# Run Pest feature & unit tests (requires `citirx_testing` MySQL database)
php artisan test

# Run browser tests (Playwright + Chromium)
php vendor/bin/pest tests/Browser

# Check formatting
php vendor/bin/pint --test
```

### Production Deployment (Railway + TiDB)
- **Pre-deploy command:** `sh railway/init-app.sh` (clears stale config and runs `php artisan migrate --force`)
- **Scheduler worker:** `sh railway/run-scheduler.sh` (`php artisan schedule:work` for mock-board expiration, import pruning, model pruning, and heartbeat checks)
- **Required production env vars:** `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `SESSION_SECURE_COOKIE=true`, `DB_*` + `MYSQL_ATTR_SSL_CA`, `MAIL_MAILER=resend`, `RESEND_API_KEY`

---

## Academic Use

CitiRx was developed as an academic capstone and full-stack engineering project for Pharmacy Licensure Examination (PhLE) preparation. Question content, research-form blueprints, and study instruments must be reviewed and approved by qualified pharmacy faculty/deans before official academic or research deployment.
