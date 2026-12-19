# InternLaunch — Course Project Report

**East Point College of Engineering & Technology** *(An Autonomous Institution, Affiliated to VTU)*
**Department of Computer Science and Engineering**
**Course:** Web Technology Lab (`24CSL54`) · **Academic Year:** 2026–2027

| Field | Details |
| :--- | :--- |
| **Project Title** | InternLaunch – Online Startup Internship Application Portal |
| **Assigned Problem** | Question #62 |
| **Student** | Yuvan Harshaj (`1EP24CS181`) |
| **Semester & Section** | V / C |
| **Faculty In-Charge** | Mrs. Rashmi T V |
| **Back-end** | PHP 8 + SQLite (PDO) |
| **Cloud Platform** | Render (Docker — `php:8.2-apache`) |
| **Hosted URL** | `[PLACEHOLDER — Add live Render URL after deployment]` |

---

## 1. Abstract

**InternLaunch** is a streamlined, full-stack startup internship application portal developed for **Web Technology Lab (`24CSL54`)**. Built exclusively with **HTML5, CSS3, vanilla JavaScript, jQuery 3.7, procedural PHP 8, and SQLite (PDO)**, it guides applicants through a 4-step wizard, validates every field independently on client and server, secures file uploads at the byte level, saves normalized records inside an atomic SQLite transaction, and generates **private token-protected** printable Acknowledgement, Resume, and Bio-Data pages—deployable effortlessly via **Docker on Render**.

---

## 2. Objectives

1. Keep the interface simple, uncluttered, and responsive (`1440 / 1024 / 768 / 375px`) with only **Home**, **Apply Now**, and a **Light/Dark theme toggle**.
2. Ensure progressive-enhancement robustness so every form input stays visible, typeable, and submittable even if JavaScript fails to load.
3. Enforce dual-layer client + server validation with zero `alert()` popups.
4. Protect privacy using unguessable 32-hex `access_token` links (`noindex`, `no-store`) and no public personal resume/bio-data pages.
5. Inspect persisted SQLite data safely from the terminal in read-only mode (`tools/show_db.py`).
6. Containerize for reproducible deployment on **Render** using `Dockerfile` and `render.yaml`.

---

## 3. System Design & Database Schema

```mermaid
flowchart TD
    U["Applicant Browser"] --> H["index.php (Home)"]
    U --> A["apply.php (4-Step Wizard)"]
    A -->|"POST + CSRF + Honeypot + File"| P["process.php"]
    P -->|"finfo MIME + Magic Bytes"| UP["uploads/ (.htaccess Locked)"]
    P -->|"PDO Transaction"| DB[("database/internlaunch.sqlite")]
    P -->|"HTTP 303 PRG"| C["confirmation.php?t=TOKEN"]
    C --> MR["my-resume.php?t=TOKEN"]
    C --> MB["my-biodata.php?t=TOKEN"]
    CLI["tools/show_db.py (mode=ro)"] -.-> DB
```

```mermaid
erDiagram
    APPLICATIONS ||--o{ APPLICATION_PROJECTS : "has 1..5"

    APPLICATIONS {
        int id PK
        text application_code UK "INT-2026-0001"
        text access_token UK "32-hex random"
        text full_name
        text email
        text phone
        text dob
        text gender
        text city
        text linkedin_url
        text github_url
        text degree
        text college
        text branch
        text year_semester
        text score_type
        real score_value
        real twelfth_percent
        real tenth_percent
        text interests_json
        text preferred_role
        text preferred_duration
        text preferred_mode
        text skills_tags
        text motivation
        text resume_original_name
        text resume_stored_name
        text resume_mime
        int resume_size
        int declaration_accepted
        text created_at
    }

    APPLICATION_PROJECTS {
        int id PK
        int application_id FK "ON DELETE CASCADE"
        text title
        text tech_stack
        text description
        text project_url
    }
```

---

## 4. Page & Module Descriptions

| File | Responsibility |
| :--- | :--- |
| `index.php` | Editorial hero, CSS-only preview card, 6 startup role cards (`?role=` pre-fill), 4-step workflow |
| `apply.php` | 4-step wizard, privacy notice, `<noscript>` fallback, JS-optional inputs, dynamic 1–5 projects (jQuery), tag input, native file upload |
| `process.php` | CSRF + honeypot checks, independent re-validation, `finfo` + signature upload defense, atomic SQLite transaction, HTTP `303` PRG |
| `confirmation.php` | Private `?t=TOKEN` acknowledgement (`noindex`, `no-store`), links to private Resume & Bio-Data |
| `my-resume.php` | Private `?t=TOKEN` generated Resume with print-light A4 CSS |
| `my-biodata.php` | Private `?t=TOKEN` generated Bio-Data with print-light A4 CSS |
| `404.php` | Branded HTTP `404` page for unknown routes or invalid tokens |
| `tools/show_db.py` | Python 3 stdlib read-only (`mode=ro`) CLI viewer for live viva database inspection |
| `tools/run_local.ps1` | One-command local launcher detecting `php.exe` and `ext/` flags |

---

## 5. Validation & Security Matrix

- **Validation (Client JS/jQuery + Server PHP):** Name 2–80 chars, email regex + `FILTER_VALIDATE_EMAIL`, 10-digit Indian mobile (`6–9`), age ≥ 17 exact month/day, CGPA `0–10` or Percentage `0–100`, 10th/12th `0–100`, `http/https` URLs, ≥1 interest checkbox, 1–15 skill tags, 1–5 projects (title ≥3, tech ≥2, desc 30–600), resume `.pdf/.doc/.docx` ≤2 MB, motivation 50–1000 chars, declaration checked.
- **Security Controls:** CSRF (`hash_equals`), off-screen honeypot, `e()` output escaping against XSS, PDO prepared statements (`ATTR_EMULATE_PREPARES => false`) against SQLi, 6-layer upload check (`is_uploaded_file`, size, ext whitelist, `finfo` MIME, magic-byte/ZIP check, random hex name + `.htaccess` block), HTTP `303` PRG, `X-Forwarded-Proto`-aware session cookies, unguessable `access_token` preventing IDOR, `noindex`/`no-store` headers, and read-only SQLite CLI (`mode=ro`).

---

## 6. Deployment & Testing

- **Deployment:** `Dockerfile` (`php:8.2-apache`, numeric `$PORT` validation, `www-data` ownership, `display_errors = Off`), `.dockerignore` (excludes `tools/`, `docs/`, local DB/uploads), `render.yaml` (free tier, zero secrets). Render's free tier uses ephemeral storage, so `includes/db.php` recreates schema & `uploads/` automatically on restart while persistent inspection runs locally via `tools/show_db.py`.
- **Verification:** `php -l`, `node --check`, local E2E submission + `tools/show_db.py` subcommands, server-side invalid/spoofed/oversized/CSRF/honeypot rejections, wrong-token `404`, blocked `/database`, `/includes`, `/uploads`, Light/Dark + `375px` + no-JS form typeability + print-light previews, and rebuilt Docker `PORT=10000` smoke test.

---

## 7. Conclusion & Future Scope

InternLaunch delivers a clean, secure, privacy-respecting internship portal with zero external frameworks and minimal moving parts. Future improvements include persistent cloud storage/PostgreSQL for long-term hosted records, email acknowledgements, and automated CI regression tests.
