<div align="center">

# InternLaunch

**Online Startup Internship Application Portal**

A full-stack, zero-framework web application built for **Web Technology Lab (`24CSL54`)** — combining semantic HTML5, plain CSS3 with Light/Dark theming, JavaScript & jQuery validation, Lenis + GSAP motion, hardened PHP 8 processing, SQLite (PDO), and Dockerized deployment for Render.

[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![SQLite](https://img.shields.io/badge/Database-SQLite%20%28PDO%29-003B57?style=flat-square&logo=sqlite&logoColor=white)](https://www.sqlite.org/)
[![HTML5 & CSS3](https://img.shields.io/badge/Frontend-HTML5%20%7C%20CSS3-D97757?style=flat-square&logo=html5&logoColor=white)](https://developer.mozilla.org/)
[![jQuery 3.7](https://img.shields.io/badge/Scripting-JS%20%2B%20jQuery%203.7-0769AD?style=flat-square&logo=jquery&logoColor=white)](https://jquery.com/)
[![Lenis + GSAP](https://img.shields.io/badge/Motion-Lenis%20%2B%20GSAP-1F1E1D?style=flat-square)](https://gsap.com/)
[![Docker](https://img.shields.io/badge/Container-Docker%20%28Apache%29-2496ED?style=flat-square&logo=docker&logoColor=white)](https://www.docker.com/)
[![Render](https://img.shields.io/badge/Cloud-Render%20Free%20Tier-46E3B7?style=flat-square&logo=render&logoColor=1F1E1D)](https://render.com/)

**Live Demo:** `[PLACEHOLDER — Add Render URL after deploying via DEPLOY.md]`

[UI Showcase](#ui-showcase) · [Architecture](#system-architecture) · [Submission Flow](#request--submission-flow) · [Database](#database-design) · [Key Terms Explained](#key-engineering-concepts-explained-simply) · [Quick Start](#quick-start)

</div>

---

## Overview

Early-stage startups often receive internship applications through plain emails with missing academic details, inconsistent project descriptions, or unverified attachments. **InternLaunch** replaces that friction with a guided **4-step application portal** that validates every input twice (client and server), verifies uploaded resumes at the byte level, saves normalized records inside an atomic SQLite transaction, and issues a printable acknowledgement receipt (`INT-2026-XXXX`).

### Academic Context

| Field | Details |
| :--- | :--- |
| **Course** | Web Technology Lab (`24CSL54`) |
| **Assigned Problem (#62)** | *Design an online startup internship application website with applicant details, educational qualifications, technical interests, project experience and resume upload.* |
| **Student** | Yuvan Harshaj (`1EP24CS181`) |
| **Semester & Section** | V / C &middot; Dept. of Computer Science & Engineering |
| **Institution** | East Point College of Engineering & Technology, Bengaluru *(VTU Autonomous)* |
| **Faculty In-Charge** | Mrs. Rashmi T V |
| **Academic Year** | 2026–2027 |

---

## UI Showcase

No external UI frameworks (no Bootstrap or Tailwind) were used — every layout, token, card, and print stylesheet is crafted with plain CSS3, **Newsreader** (display serif), and **Hanken Grotesk** (body sans).

### Light & Dark Mode Hero

| Light Theme (`#FAF9F5` + Clay `#D97757`) | Dark Theme (`#1F1E1D` + Terracotta `#E8896A`) |
| :---: | :---: |
| ![InternLaunch Hero Light Mode](docs/screenshots/hero-light.png) | ![InternLaunch Hero Dark Mode](docs/screenshots/hero-dark.png) |

### Application Wizard, Confirmation & Footer

| Step 4 — Dynamic Projects & Upload Validation | Printable Acknowledgement (`INT-2026-XXXX`) |
| :---: | :---: |
| ![Application Wizard Step 4 Dark Mode](docs/screenshots/wizard-step4-dark.png) | ![Submission Confirmation Dark Mode](docs/screenshots/confirmation-dark.png) |

| Pre-Footer CTA & 4-Column Footer (Dark Mode) | Mobile Viewport (`375px` — Zero Overflow) |
| :---: | :---: |
| ![Footer Dark Mode](docs/screenshots/footer-dark.png) | ![Mobile 375px Hero Dark Mode](docs/screenshots/mobile-hero-dark.png) |

### Print-from-Dark Output (Always Forces Crisp Light A4)

![Resume Print Preview triggered while Dark Mode is active](docs/screenshots/resume-print.png)

> *Note: Screenshots show sample/placeholder data only. The Admin Console screenshot is omitted intentionally to avoid displaying local test applicant contact info.*

---

## Required Components Checklist

All **8 mandatory lab components** plus production-minded extras are implemented:

| # | Component | Route / File | What It Does |
| :---: | :--- | :--- | :--- |
| **1** | **Home Page** | `index.php` | Editorial hero with layered CSS mock-up, metrics strip, 6 startup role cards (pre-fills `?role=` on Apply), 4-step workflow, CTA band, 4-column footer |
| **2** | **Resume Webpage** | `resume.php` | Structured CSE resume (FlyRank Backend AI Engineering & AI Fluency tracks, technical stack, clearly marked placeholders) + **Print / Save as PDF** |
| **3** | **Bio-Data Webpage** | `biodata.php` | Formal tabular bio-data with passport photo frame, education history, declaration, and signature line + print CSS |
| **4** | **Online Registration Form** | `apply.php` | 4-step wizard with animated progress bar: Details → Education (CGPA/% toggle) → Interests/Role/Tag Input → Dynamic Projects (jQuery, 1–5) + Drag-and-Drop Resume Upload |
| **5** | **Dual-Layer Validation** | `assets/js/validation.js` & `process.php` | Instant inline red/green errors in JS/jQuery (no `alert()` popups, Submit disabled until valid) + independent PHP 8 re-validation on the server |
| **6** | **PHP Form Processing** | `process.php` | Trimming, output-only escaping, CSRF check, honeypot bot trap, MIME + signature upload verification, PDO prepared statements, transaction, HTTP `303` PRG |
| **7** | **Confirmation Page** | `confirmation.php` | Unique ID (`INT-2026-0001`), IST timestamp, cards/tables of all submitted fields, session/admin privacy check, **Print Acknowledgement** |
| **8** | **Cloud Deployment** | `Dockerfile`, `render.yaml`, `DEPLOY.md` | `php:8.2-apache` container with dynamic `$PORT`, auto-initialized SQLite & `uploads/`, and Render free-tier Blueprint |
| **+** | **Admin Console** *(Extra)* | `admin.php` & `download.php` | Env-var password auth (`ADMIN_PASSWORD`), 5-attempt lockout, parameterized search/filter, authenticated download proxy |
| **+** | **Custom 404** *(Extra)* | `404.php` | Branded HTTP `404` page wired into Apache (`ErrorDocument 404`) and local `router.php` |
| **+** | **Theming & Motion** *(Extra)* | `style.css`, `app.js`, `motion.js` | Flash-free Light/Dark toggle, WCAG AA contrast, local jQuery fallback, Lenis smooth scroll + GSAP `ScrollTrigger` |

---

## System Architecture

How browsers, shared PHP modules, storage layers, and cloud deployment connect together:

```mermaid
flowchart TD
    subgraph Client["Client Layer (Browser)"]
        UI["HTML5 + Plain CSS3 (Light/Dark Variables)"]
        JQ["Vanilla JS + jQuery 3.7 (CDN + Local Fallback)"]
        MT["Lenis Smooth Scroll + GSAP ScrollTrigger"]
    end

    subgraph Server["Application Layer (PHP 8 + Apache / Docker)"]
        HDR["includes/header.php (Pre-Paint Theme + Nav)"]
        PAGES["index / resume / biodata / apply / 404"]
        PROC["process.php (Zero-Trust Validator & Uploader)"]
        CONF["confirmation.php (Session/Admin Guarded View)"]
        ADM["admin.php (Auth + Lockout + Search)"]
        DL["download.php (Auth + realpath Proxy)"]
    end

    subgraph Storage["Persistence Layer (Auto-Created on Startup)"]
        DB[("SQLite DB (database/internlaunch.sqlite)")]
        UP["uploads/ (Random Hex Files + .htaccess Lock)"]
    end

    UI --> PAGES
    JQ -->|"POST multipart/form-data + CSRF + Honeypot"| PROC
    HDR --> PAGES
    PROC -->|"PDO Prepared Statements (Transaction)"| DB
    PROC -->|"MIME + Magic Bytes Verified"| UP
    PROC -->|"HTTP 303 Redirect (PRG)"| CONF
    DB --> CONF
    ADM --> DB
    ADM --> DL
    DL --> UP
```

---

## Request & Submission Flow

End-to-end lifecycle of a single internship application using the **Post-Redirect-Get (PRG)** pattern so hitting Refresh (`F5`) never creates duplicate rows:

```mermaid
sequenceDiagram
    actor Student
    participant Browser as Browser (apply.php)
    participant Server as PHP Processor (process.php)
    participant Disk as uploads/ Folder
    participant DB as SQLite (PDO)
    participant View as confirmation.php

    Student->>Browser: Fill 4-step wizard + attach resume
    Browser->>Browser: Validate inline (JS + jQuery, no alerts)
    Student->>Browser: Click Submit Application
    Browser->>Server: POST form + CSRF token + honeypot + file
    Server->>Server: Verify POST, CSRF (hash_equals), empty honeypot
    Server->>Server: Independently re-validate every field & file bytes
    alt Any Validation Error
        Server-->>Browser: HTTP 303 Redirect -> apply.php (errors + old inputs in session)
    else All Checks Pass
        Server->>Disk: Move file as random 32-hex name
        Server->>DB: BEGIN -> INSERT application -> UPDATE code -> INSERT projects -> COMMIT
        Server->>Server: Rotate CSRF token & authorize session for ID
        Server-->>View: HTTP 303 Redirect -> confirmation.php?id=INT-2026-0001
        View->>DB: Fetch application & projects via prepared statement
        View-->>Student: Render printable acknowledgement sheet (IST)
    end
```

---

## Database Design

InternLaunch uses a **normalized two-table SQLite schema** with `PRAGMA foreign_keys = ON`. Separating projects into a child table eliminates repeating columns (`project1`, `project2`, ...) and cleanly supports **1–5 dynamic project entries** per application.

```mermaid
erDiagram
    APPLICATIONS ||--o{ APPLICATION_PROJECTS : "has 1 to 5"

    APPLICATIONS {
        int id PK "AUTOINCREMENT"
        text application_code UK "INT-2026-0001"
        text full_name
        text email
        text phone "10-digit Indian mobile"
        text dob "YYYY-MM-DD (age >= 17)"
        text gender
        text city
        text linkedin_url "optional"
        text github_url "optional"
        text degree
        text college
        text branch
        text year_semester
        text score_type "cgpa or percentage"
        real score_value "0-10 or 0-100"
        real twelfth_percent "0-100"
        real tenth_percent "0-100"
        text interests_json "JSON array"
        text preferred_role
        text preferred_duration
        text preferred_mode
        text skills_tags "CSV tags (1-15)"
        text motivation "50-1000 chars"
        text resume_original_name "sanitized display name"
        text resume_stored_name "random hex filename"
        text resume_mime "finfo detected"
        int resume_size "bytes (<= 2 MB)"
        int declaration_accepted "1"
        text created_at "UTC ISO-8601 (shown in IST)"
    }

    APPLICATION_PROJECTS {
        int id PK "AUTOINCREMENT"
        int application_id FK "ON DELETE CASCADE"
        text title
        text tech_stack
        text description "30-600 chars"
        text project_url "optional"
    }
```

---

## 6-Layer Resume Upload Defense

Attackers often rename a malicious PHP script (e.g., `shell.php`) to `resume.pdf` and bypass JavaScript checks. `process.php` runs every uploaded file through six independent gates:

```mermaid
flowchart LR
    A["1. Upload Check<br/>(is_uploaded_file & ERR_OK)"] --> B["2. Size Gate<br/>(1 B to 2 MB)"]
    B --> C["3. Extension Whitelist<br/>(.pdf / .doc / .docx)"]
    C --> D["4. Byte Inspection<br/>(finfo MIME + Magic Bytes / ZIP)"]
    D --> E["5. Random Rename<br/>(32-hex random_bytes)"]
    E --> F["6. Locked Storage<br/>(uploads/.htaccess + download.php)"]
```

---

## Theme Engine & Motion Flow

```mermaid
flowchart LR
    A["Browser parses head tag"] --> B{"Saved choice in<br/>localStorage?"}
    B -- Yes --> D["Set data-theme on html tag<br/>BEFORE first paint"]
    B -- No --> C["Read OS prefers-color-scheme"]
    C --> D
    D --> E["CSS variables paint Light or Dark<br/>(Zero white flash)"]
    E --> F["Post-load: app.js adds .theme-ready<br/>(smooth 200ms toggle transitions)"]
    E --> G["motion.js: Lenis + GSAP<br/>(skipped if prefers-reduced-motion)"]
    E --> H["@media print: forces Light tokens<br/>(always black-on-white A4)"]
```

---

## Key Engineering Concepts Explained Simply

A quick plain-English guide to every technical term used in this codebase:

| Technical Term | Simple Meaning | Where Used |
| :--- | :--- | :--- |
| **Dual-Layer Validation** | Checking form data twice — once in the browser for instant UX feedback, and again on the server because users can bypass JavaScript. | `assets/js/validation.js`, `process.php` |
| **PDO Prepared Statements** | Sending SQL queries and user values separately so SQLite always treats input as plain text, never as executable SQL commands (prevents **SQL Injection**). | `includes/db.php`, `process.php`, `admin.php` |
| **Output Escaping (XSS Defense)** | Converting `<`, `>`, `&`, and quotes into harmless HTML entities via `htmlspecialchars()` right when printing, so injected `<script>` tags cannot execute. | `e()` in `includes/functions.php` |
| **CSRF Token** | A secret random number stored in the user's session and hidden inside forms; blocks fake requests triggered from other websites. Checked with constant-time `hash_equals()`. | `get_csrf_token()`, `verify_csrf_token()` |
| **Honeypot Field** | An invisible off-screen input real humans never touch; automated spam bots fill every input, letting the server silently catch and reject them. | `website_url` in `apply.php`, `process.php` |
| **Post-Redirect-GET (PRG)** | After handling a `POST` form, the server responds with HTTP `303` redirecting to a `GET` page — so refreshing the browser never re-submits the form. | `process.php` → `confirmation.php` |
| **Atomic Transaction** | Wrapping multiple database writes in `BEGIN` / `COMMIT` / `ROLLBACK` so either *everything* saves or *nothing* saves (no half-written records). | `process.php` |
| **Database Normalization** | Splitting repeating data (`projects`) into a linked child table instead of cramming everything into one wide row. | `applications` + `application_projects` |
| **IDOR Protection** | Blocking strangers from guessing URLs like `?id=INT-2026-0001` to read someone else's private info by checking session ownership or admin login. | `confirmation.php`, `download.php` |
| **Path Traversal Guard** | Using `basename()` + `realpath()` prefix checks so crafted paths like `../../etc/passwd` can never escape the allowed directory. | `download.php`, `router.php` |
| **Brute-Force Lockout** | Temporarily pausing sign-in attempts after 5 consecutive wrong passwords to slow down automated password guessing. | `admin.php` |
| **FOUC Prevention** | Running a tiny inline `<head>` script before CSS renders so dark-mode users never see a brief white flash on page load. | `includes/header.php` |
| **CSS Custom Properties** | Named theme variables (`--bg`, `--surface`, `--text`, `--accent`) defined once on `:root` and swapped via `[data-theme="dark"]` without duplicating rules. | `assets/css/style.css` |
| **Progressive Enhancement** | Core HTML/CSS/PHP works everywhere first; extra layers (jQuery fallback, Lenis smooth scroll, GSAP animations) enhance the experience gracefully without breaking the site if blocked. | `includes/footer.php`, `assets/js/motion.js` |
| **Single-Ticker Sync** | Driving both Lenis scroll inertia and GSAP `ScrollTrigger` from one shared animation clock to eliminate scroll stutter. | `assets/js/motion.js` |
| **Ephemeral Storage** | Cloud free-tier containers wipe local files whenever they restart; `includes/db.php` recovers automatically by recreating `database/` and `uploads/` on first request. | `includes/db.php`, `DEPLOY.md` |

---

## Validation Matrix

All rules below are enforced **independently** on both client and server:

| Step | Field | Validation Rule |
| :---: | :--- | :--- |
| **1** | Full Name | Required · 2–80 chars · letters, spaces, dots, hyphens, apostrophes |
| **1** | Email | Required · email regex (client) + `FILTER_VALIDATE_EMAIL` (server) |
| **1** | Indian Mobile | Required · 10 digits matching `/^[6-9]\d{9}$/` |
| **1** | Date of Birth | Required · valid past date · exact age **≥ 17 years** (month/day accurate) |
| **1** | Gender & City | Required · whitelisted gender · city 2–60 chars |
| **1** | LinkedIn / GitHub | Optional · valid `http://` or `https://` URL when provided |
| **2** | Degree, Semester | Required · strictly checked against predefined whitelists |
| **2** | College & Branch | Required · college 3–120 chars · branch 2–80 chars |
| **2** | Current Score | Required · `0–10` (CGPA) or `0–100` (Percentage) |
| **2** | 12th % & 10th % | Required · numeric `0–100` |
| **3** | Technical Interests | Required · ≥ 1 checkbox from 8 whitelisted domains |
| **3** | Role, Duration, Mode | Required · strictly matched against shared catalogs |
| **3** | Languages & Tools | Required · interactive tag input (1–15 unique tags) |
| **4** | Projects (1–5) | Required (≥ 1) · Title 3–100 · Tech 2–140 · Desc 30–600 chars · optional valid URL |
| **4** | Resume Upload | Required · `.pdf` / `.doc` / `.docx` · `1 B – 2 MB` · `finfo` MIME + magic-byte check |
| **4** | Motivation | Required · 50–1000 chars with live counter |
| **4** | Declaration | Required · checkbox must be accepted |

---

## Tech Stack

| Layer | Technologies |
| :--- | :--- |
| **Markup & Styling** | HTML5 (semantic, ARIA-accessible), Plain CSS3 (Custom Properties, Flexbox, Grid, Media Queries, `@media print`) |
| **Typography & Palette** | Google Fonts **Newsreader** (display serif) + **Hanken Grotesk** (body sans) · Light `#FAF9F5` / `#D97757` · Dark `#1F1E1D` / `#E8896A` |
| **Client Scripting** | Vanilla JavaScript, jQuery 3.7.1 (CDN with SRI + local `jquery.min.js` fallback), Lenis `1.1.20`, GSAP `3.12.7` + `ScrollTrigger` |
| **Server Scripting** | PHP 8 (compatible with PHP 8.2–8.5, no framework) |
| **Database & Storage** | SQLite via PDO (`applications` + `application_projects`) + protected `uploads/` directory |
| **DevOps & Cloud** | Docker (`php:8.2-apache`), `.dockerignore`, `render.yaml` Blueprint (Render Free Tier) |

---

## Quick Start

### Option 1 — Run Locally with PHP Built-in Server

Ensure PHP has `pdo_sqlite`, `fileinfo`, and `mbstring` enabled.

```powershell
# Windows PowerShell
$env:ADMIN_PASSWORD = "choose-a-strong-password"
php -S localhost:8000 router.php
```

```bash
# macOS / Linux
export ADMIN_PASSWORD="choose-a-strong-password"
php -S localhost:8000 router.php
```

Visit **http://localhost:8000**. (`router.php` mimics Apache `.htaccess` locally so `/database`, `/includes`, `/uploads`, and `/docs` return `403` and unknown routes serve `404.php`.)

### Option 2 — Run with Docker (Exact Production Parity)

```bash
docker build -t internlaunch .
docker run --rm -p 8080:80 -e ADMIN_PASSWORD="choose-a-strong-password" internlaunch
```

Visit **http://localhost:8080**.

### Environment Variables

| Variable | Default | Purpose |
| :--- | :--- | :--- |
| `ADMIN_PASSWORD` | *(none — required)* | Unlocks `/admin.php`. Never hardcoded in source code. |
| `APP_ENV` | `development` | Set to `production` in `render.yaml`. |
| `DB_PATH` | `database/internlaunch.sqlite` | Override SQLite file location. |
| `UPLOAD_DIR` | `uploads/` | Override resume storage folder. |
| `PORT` | `80` | Injected dynamically by Render; validated numeric at container start. |

---

## Project Structure

```text
INTERNSHIP-PORTAL-WEB-LAB-ASSIGNMENT/
├── index.php                       # Component 1: Home page & editorial hero
├── resume.php                      # Component 2: Resume webpage (print-ready)
├── biodata.php                     # Component 3: Formal bio-data (print-ready)
├── apply.php                       # Component 4: 4-step application wizard
├── process.php                     # Component 6: Server validator, uploader & PRG handler
├── confirmation.php                # Component 7: Printable acknowledgement sheet
├── admin.php                       # Extra: Admin dashboard (env password + lockout + search)
├── download.php                    # Extra: Authenticated resume download proxy
├── 404.php                         # Extra: Custom HTTP 404 error page
├── router.php                      # Local PHP dev router (blocks internal dirs & serves 404)
├── .htaccess                       # Apache rewrite rules, ErrorDocument 404, security headers
├── includes/
│   ├── header.php                  # Shared <head>, pre-paint theme script, navbar & toggle
│   ├── footer.php                  # CTA band, 4-col footer, jQuery fallback, Lenis/GSAP loader
│   ├── db.php                      # PDO SQLite connection + auto-create DB & uploads/
│   └── functions.php               # Role catalog, CSRF, escaping, age/URL/file helpers
├── assets/
│   ├── css/style.css               # Plain CSS3 design system, Light/Dark themes & print CSS
│   ├── js/app.js                   # Theme persistence, mobile drawer, anchors, back-to-top
│   ├── js/motion.js                # Lenis smooth scroll + GSAP ScrollTrigger layer
│   ├── js/validation.js            # Wizard, inline validation, tags, dynamic projects, upload
│   ├── js/jquery.min.js            # Local jQuery 3.7.1 fallback (87 KB)
│   └── img/favicon.svg             # Clay SVG brand mark
├── database/                       # SQLite auto-created at runtime (.htaccess locked, gitignored)
├── uploads/                        # Random-named resumes (.htaccess locked, gitignored)
├── Dockerfile                      # php:8.2-apache image (dynamic numeric $PORT)
├── .dockerignore                   # Excludes local DB, uploads, docs & .git from image
├── render.yaml                     # Render free-tier Docker Blueprint
├── DEPLOY.md                       # Step-by-step GitHub -> Render guide + Viva checklist
└── docs/
    ├── README.md                   # Documentation index
    ├── VIVA_NOTES.md               # 30 likely viva Q&As tied directly to this codebase
    ├── SUBMISSION_SHEET_CONTENT.md # Copy-paste sheet values (V / C, 1EP24CS181)
    ├── PROJECT_REPORT.md           # Printable course project report
    ├── Web_Programming_Project_Cover_Sheet_Completed.pdf
    └── screenshots/                # Verified UI screenshots used in this README
```

---

## Verification Summary

| Check | Result |
| :--- | :--- |
| PHP syntax lint (`php -l`) | **15 / 15 passed** |
| JavaScript syntax (`node --check`) | **3 / 3 passed** (`app.js`, `validation.js`, `motion.js`) |
| Server-side security & validation suite | **21 / 21 passed** (CSRF, honeypot, spoofed `.pdf`, oversized `>2 MB`, `.txt`, IDOR, `403` blocks, full JS-bypass re-validation) |
| Extra hardening suite | **8 / 8 passed** (`//database/`, `/%5Cdatabase/`, `..%2F`, dotfiles, 5-attempt admin lockout) |
| Playwright E2E, themes, `375px` mobile & print-from-dark | **36 / 36 passed** (zero console/page errors, zero horizontal overflow at `1440 / 1024 / 768 / 375px`) |
| Lenis + GSAP motion & `prefers-reduced-motion` | **15 / 15 passed** |
| Docker container (`php:8.2-apache`, `PORT=10000`) | **Built cleanly & verified** (auto-created SQLite & upload dirs owned by `www-data`, zero PHP version leak) |

---

## Cloud Deployment & Future Scope

Follow **[DEPLOY.md](DEPLOY.md)** for exact step-by-step instructions to deploy on Render's free tier via `render.yaml` and prepare with the **Before the Viva** checklist.

**Planned Improvements:**
- Swap ephemeral SQLite & local uploads for managed **PostgreSQL** and **S3 / Cloudflare R2** object storage.
- Add applicant status workflow (`Applied → Shortlisted → Interview → Selected`) with email notifications.
- Add CSV export and analytics charts inside `/admin.php`.

---

## Documentation

- [VIVA_NOTES.md](docs/VIVA_NOTES.md) — 30 targeted viva questions & answers covering validation, PHP, SQLite, Docker, theming, and security.
- [PROJECT_REPORT.md](docs/PROJECT_REPORT.md) — Printable course report (~6–8 pages).
- [SUBMISSION_SHEET_CONTENT.md](docs/SUBMISSION_SHEET_CONTENT.md) — Exact copy-paste text for the EPCET Project Submission Sheet.
- [DEPLOY.md](DEPLOY.md) — Render deployment guide & pre-viva checklist.

---

<div align="center">

Built by **Yuvan Harshaj** (`1EP24CS181`) &middot; Sem V, Sec C &middot; Dept. of CSE, EPCET Bengaluru (VTU)

</div>
