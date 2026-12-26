# InternLaunch — Online Startup Internship Application Portal

A streamlined, full-stack startup internship application portal built for **Web Technology Lab (`24CSL54`)**. Applicants fill a 4-step form, upload a resume, and receive private token-protected, printable Resume & Bio-Data pages tied to an unguessable access token.

**Tech stack:** PHP 8 (procedural) · SQLite via PDO · HTML5/CSS3 · vanilla JavaScript · jQuery · Lenis/GSAP · Docker on Render

---

## 📑 Table of Contents

- [Repository Layout](#repository-layout)
- [Features](#features)
- [How It Works](#how-it-works)
- [Database Schema](#database-schema)
- [Security & Validation](#security--validation)
- [Quick Start (Local)](#quick-start-local)
- [Deployment (Render)](#deployment-render)
- [Developer Tools](#developer-tools)
- [Project Structure Diagrams](#project-structure-diagrams)
- [Submission Details](#submission-details)
- [License](#license)

---

## 🗂 Repository Layout

```
INTERNSHIP-PORTAL-WEB-LAB-ASSIGNMENT/
├── public/                         # Web entry points & frontend assets
│   ├── index.php                   # Home page — hero, role cards, 4-step workflow
│   ├── apply.php                   # 4-step application wizard
│   ├── process.php                 # Server-side processor (validation, upload, DB, PRG)
│   ├── confirmation.php            # Private acknowledgement (?t=TOKEN)
│   ├── my-resume.php               # Private generated Resume (?t=TOKEN)
│   ├── my-biodata.php              # Private generated Bio-Data (?t=TOKEN)
│   ├── 404.php                     # Branded 404 page
│   ├── health.php                  # JSON health-check endpoint
│   ├── router.php                  # (root) PHP built-in server router
│   ├── assets/css/style.css        # Light/dark CSS3 design system
│   ├── assets/js/app.js            # Theme, nav, smooth scroll, print
│   ├── assets/js/validation.js     # Client validation + wizard controller
│   ├── assets/js/motion.js         # Lenis/GSAP motion layer
│   ├── assets/js/jquery.min.js     # Local jQuery fallback
│   ├── assets/img/favicon.svg      # Inline SVG favicon
│   ├── manifest.json               # PWA web app manifest
│   └── robots.txt                  # Search engine directives
├── includes/                       # Shared PHP (header, footer, functions, db)
│   ├── header.php
│   ├── footer.php
│   ├── functions.php
│   └── db.php
├── database/                       # SQLite DB (auto-created, gitignored)
│   ├── .gitkeep
│   └── .htaccess
├── uploads/                        # Uploaded resumes (gitignored, .htaccess guarded)
│   ├── .gitkeep
│   ├── .htaccess
│   └── index.php
├── docs/                           # Course documentation
│   ├── CODE_WALKTHROUGH.md
│   ├── DEMO_SCRIPT.md
│   ├── PROJECT_REPORT.md
│   ├── SUBMISSION_SHEET_CONTENT.md
│   ├── VIVA_NOTES.md
│   └── Web_Programming_Project_Cover_Sheet_Completed.pdf
├── tools/                          # Developer utilities
│   ├── show_db.py                  # Read-only SQLite terminal viewer
│   ├── run_local.ps1               # One-command local launcher (PowerShell)
│   └── verify_setup.php            # Environment sanity checker
├── diagrams/                       # Architecture diagrams (Mermaid)
│   └── system-architecture.md
├── .htaccess                       # Apache guards (root)
├── .dockerignore
├── .gitignore
├── Dockerfile                      # php:8.2-apache for Render
├── render.yaml                     # Render Blueprint (free tier)
├── DEPLOY.md                       # Step-by-step Render deployment guide
└── README.md
```

---

## ✨ Features

| Area | What it does |
|------|--------------|
| **Home page** | Editorial hero, CSS-only layered application preview, 6 startup internship role cards (each pre-fills a role in the form), 4-step workflow overview |
| **4-step wizard** | Applicant details → Education → Interests & role → Projects & resume. Progressive enhancement — every input stays visible and typeable even if JavaScript fails |
| **Dual validation** | Instant inline client validation (jQuery) + independent server re-validation in `process.php` — zero `alert()` popups |
| **Secure resume upload** | 6-layer defense: upload provenance, size cap (2 MB), extension whitelist, `finfo` MIME, magic-byte / OOXML ZIP signature, random 32-hex stored filename |
| **Private output pages** | Confirmation, Resume, and Bio-Data pages require an unguessable 32-hex `access_token`; wrong/missing token → branded HTTP 404; `noindex`/`no-store` headers |
| **Atomic SQLite writes** | Application + 1–5 projects inserted inside one PDO transaction; rollback + orphan-file cleanup on failure |
| **Post-Redirect-GET** | HTTP 303 redirect after submission so Refresh never duplicates rows |
| **Print-ready** | `@media print` forces crisp light-theme A4 output for Resume, Bio-Data, and Acknowledgement |
| **Dark mode** | CSS custom properties, persisted in `localStorage`, synced with OS preference |
| **Containerized** | `Dockerfile` (`php:8.2-apache`) + `render.yaml` Blueprint for one-click deploy on Render |

---

## 🔧 How It Works

1. **`public/index.php`** — Home page. Lists open roles; clicking **Apply** on a role card opens `apply.php?role=<title>` with that role pre-selected.
2. **`public/apply.php`** — 4-step wizard (details → education → interests → projects & resume). CSRF token + honeypot field included. Posts to `process.php`.
3. **`public/process.php`** — Accepts `POST` only. Verifies CSRF (`hash_equals`) and honeypot, re-validates every field server-side, verifies the resume (6 checks), stores it under a random hex name, inserts application + projects inside one SQLite transaction, generates a 32-hex `access_token`, and redirects (HTTP 303) to `confirmation.php?t=TOKEN`.
4. **`public/confirmation.php`** — Private acknowledgement page. Fetches the submission by token; invalid token → branded 404. Links to private Resume and Bio-Data.
5. **`public/my-resume.php` / `public/my-biodata.php`** — Private generated Resume and Bio-Data pages, print-ready via `@media print`.
6. **`includes/db.php`** — Zero-config PDO SQLite connection; auto-creates `database/`, `uploads/`, `.htaccess` guards, tables, and safely migrates older databases.

---

## 🗄 Database Schema

```text
APPLICATIONS 1 ─< APPLICATION_PROJECTS (1 to 5 projects per application)

applications:
  id, application_code (INT-2026-0001), access_token (32-hex), full_name,
  email, phone, dob, gender, city, linkedin_url, github_url, degree, college,
  branch, year_semester, score_type, score_value, twelfth_percent,
  tenth_percent, interests_json, preferred_role, preferred_duration,
  preferred_mode, skills_tags, motivation, resume_original_name,
  resume_stored_name, resume_mime, resume_size, declaration_accepted, created_at

application_projects:
  id, application_id (FK → applications.id ON DELETE CASCADE), title,
  tech_stack, description, project_url
```

View it safely from the terminal: `python tools/show_db.py schema`

---

## 🔒 Security & Validation

**Validation (client + server):**
- Name 2–80 chars; valid email; 10-digit Indian mobile (6–9); age ≥ 17
- CGPA 0–10 or Percentage 0–100; 10th/12th 0–100; `http/https` URLs
- ≥1 technical interest; 1–15 skill tags; 1–5 projects (title 3–100, tech 2–140, desc 30–600)
- Resume `.pdf/.doc/.docx` ≤ 2 MB; motivation 50–1000 chars; declaration accepted

**Security controls:**
- CSRF (`hash_equals` constant-time compare), off-screen honeypot
- `e()` output escaping against XSS; PDO prepared statements (`ATTR_EMULATE_PREPARES => false`) against SQLi
- 6-layer upload check: `is_uploaded_file()`, size, ext whitelist, `finfo` MIME, magic-byte/ZIP check, random hex name + `.htaccess` block in `uploads/`
- HTTP 303 PRG; `X-Forwarded-Proto`-aware secure session cookies; unguessable `access_token` preventing IDOR; `noindex`/`no-store` headers; read-only SQLite CLI (`mode=ro`)

---

## 🚀 Quick Start (Local)

Requires PHP 8.1+ with `pdo_sqlite`, `fileinfo`, `mbstring`.

```powershell
# From the project root
powershell -ExecutionPolicy Bypass -File tools/run_local.ps1
```

Open <http://localhost:8000>. Press `Ctrl+C` to stop.

First run auto-creates `database/internlaunch.sqlite` and the `uploads/` directory.

Verify the environment before running:

```powershell
php tools/verify_setup.php
```

Inspect the database from the terminal (read-only, never modifies data):

```powershell
python tools/show_db.py                 # file path, size, row counts
python tools/show_db.py schema          # table DDL, columns, foreign keys
python tools/show_db.py applications    # all submissions
python tools/show_db.py join            # applications LEFT JOIN projects
python tools/show_db.py count           # totals per role
```

---

## ☁ Deployment (Render)

Push to GitHub, connect the repo to Render as a **Blueprint** using `render.yaml` (Docker, free tier, health check `/public/index.php`). Render supplies `$PORT` at runtime.

```powershell
git add .
git commit -m "feat: ..."
git push origin main
```

See [`DEPLOY.md`](DEPLOY.md) for the step-by-step guide and the pre-viva checklist.

> **Free-tier note:** Render's free disk is ephemeral, so the SQLite DB and uploads reset on restart/redeploy. `includes/db.php` recreates the schema automatically on first request. For persistent demo data, run locally and use `tools/show_db.py`.

---

## 🧰 Developer Tools

| Tool | Purpose |
|------|---------|
| `tools/show_db.py` | Python 3 stdlib read-only (`mode=ro`) SQLite CLI viewer |
| `tools/run_local.ps1` | One-command local launcher detecting `php.exe` and `ext/` |
| `tools/verify_setup.php` | CLI sanity check for extensions, writable dirs, schema |

---

## 📐 Project Structure Diagrams

See [`diagrams/system-architecture.md`](diagrams/system-architecture.md) for Mermaid diagrams covering:

1. **Data flow** — browser → processor → SQLite/uploads → private token pages
2. **Database schema** — entity relationship diagram
3. **Page/component map** — `public/`, `includes/`, `assets/`, config, docs
4. **Security layers** — L1 transport → L4 storage & privacy
5. **Request lifecycle** — submission → confirmation sequence
6. **Deployment architecture** — GitHub → Render Blueprint → Docker → free tier

---

## 🎓 Submission Details

| Field | Value |
|-------|-------|
| **Project** | InternLaunch – Online Startup Internship Application Portal |
| **Problem** | #62 |
| **Student** | Yuvan Harshaj (`1EP24CS181`) |
| **College** | East Point College of Engineering & Technology, Bengaluru (VTU) |
| **Semester / Section** | V / C |
| **Department** | CSE |
| **Academic Year** | 2026–2027 |
| **Faculty In-Charge** | Mrs. Rashmi T V |
| **Back-end** | PHP 8 + SQLite (PDO) |
| **Cloud Platform** | Render (Docker — `php:8.2-apache`) |
| **Hosted URL** | `[PLACEHOLDER — Add live Render URL after deployment]` |

All 8 required lab components are implemented:
1. Home Page — `public/index.php`
2. Resume Webpage — `public/my-resume.php?t=TOKEN`
3. Bio-Data Webpage — `public/my-biodata.php?t=TOKEN`
4. Online Registration Form — `public/apply.php`
5. Form Validation — `public/assets/js/validation.js` + `public/process.php`
6. PHP Form Processing — `public/process.php`, `includes/db.php`, `includes/functions.php`
7. Submission Confirmation Page — `public/confirmation.php?t=TOKEN`
8. Cloud Deployment — `Dockerfile`, `render.yaml`, `DEPLOY.md`

---

## 📄 License

Academic course project — East Point College of Engineering & Technology, Department of CSE.
