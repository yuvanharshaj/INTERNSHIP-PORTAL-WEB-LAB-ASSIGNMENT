# InternLaunch

A minimal internship application portal for a Web Technology Lab project. Applicants fill a 4-step form, upload a resume, and get a private confirmation page plus printable Resume and Bio-Data pages tied to an unguessable token.

**Tech:** PHP 8 (procedural), SQLite via PDO, plain HTML/CSS/JS (jQuery, Lenis, GSAP), Docker on Render.

## Quick Start

Requires PHP 8.1+ with `pdo_sqlite`, `fileinfo`, `mbstring`.

```powershell
# Windows
powershell -ExecutionPolicy Bypass -File tools/run_local.ps1
```

Open <http://localhost:8000>. (Press `Ctrl+C` to stop.)

First run auto-creates `database/internlaunch.sqlite` and the uploads directory.

To check the environment before running:

```powershell
php tools/verify_setup.php
```

To inspect the database from the terminal (read-only, never modifies data):

```powershell
python tools/show_db.py            # file path, size, row counts
python tools/show_db.py schema     # table DDL, columns, foreign keys
python tools/show_db.py applications
python tools/show_db.py join       # applications LEFT JOIN projects (FK demo)
python tools/show_db.py count      # totals per role
```

## How It Works

1. `apply.php` — 4-step form (details → education → interests → projects + resume upload). Client-side validation for UX; every rule is re-checked server-side in `process.php`.
2. `process.php` — validates input, verifies the upload (extension, MIME via `finfo`, magic bytes), writes the file to `uploads/` under a random name, and inserts the application + its projects inside one SQLite transaction. Then redirects (HTTP 303) to `confirmation.php?t=TOKEN`.
3. `confirmation.php`, `my-resume.php`, `my-biodata.php` — private pages. Without a valid 32-hex token they return a branded 404. They send `noindex`/`no-store` headers.
4. `health.php` — JSON endpoint confirming PHP extensions and writable storage.

## Repository Layout

```
index.php              home page with open roles
apply.php              4-step application form
process.php            server-side validation, upload, DB insert, redirect
confirmation.php       private submission acknowledgement (token)
my-resume.php          private generated resume (token)
my-biodata.php         private generated bio-data (token)
404.php                branded 404 (bad/missing token)
health.php             JSON health check
includes/              shared PHP: db.php (schema/connection), functions.php (helpers, CSRF, headers), header.php/footer.php (layout)
assets/                css/style.css, js/{app,motion,validation}.js, img/favicon.svg
database/              SQLite file (gitignored) + .htaccess guard
uploads/               uploaded resumes (gitignored) + .htaccess guard
api/                   no longer used (Vercel removed)
tools/                 run_local.ps1, show_db.py, verify_setup.php
docs/                  walkthrough, viva notes, demo script, submission sheet, report
Dockerfile, render.yaml, router.php, robots.txt, manifest.json, .htaccess
```

## Deployment (Render, recommended)

Push to GitHub, connect the repo to Render as a **Blueprint** using `render.yaml` (Docker, free tier, health check `/index.php`). Render supplies `$PORT` at runtime. See `DEPLOY.md` for the step-by-step.

**Free-tier caveat:** Render's free disk is ephemeral, so the SQLite DB and uploads reset on restart/redeploy. `includes/db.php` recreates the schema automatically. For demoing data, run locally and use `tools/show_db.py` on your laptop.

## Docs

- `DEPLOY.md` — deployment steps + pre-viva checklist
- `docs/CODE_WALKTHROUGH.md` — every file explained
- `docs/VIVA_NOTES.md` — 30 Q&A
- `docs/DEMO_SCRIPT.md` — 5-minute demo script
- `docs/SUBMISSION_SHEET_CONTENT.md` — values for the submission sheet
- `docs/PROJECT_REPORT.md` — course report