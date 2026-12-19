# InternLaunch — Course Project Report

**East Point College of Engineering & Technology** *(An Autonomous Institution, Affiliated to VTU)*
**Department of Computer Science and Engineering**
**Course:** Web Technology Lab (`24CSL54`) · **Academic Year:** 2026–2027

| Field | Value |
|---|---|
| **Project Title** | InternLaunch – Online Startup Internship Application Portal |
| **Assigned Problem** | Question #62 |
| **Student Name** | Yuvan Harshaj |
| **USN** | `1EP24CS181` |
| **Semester & Section** | V / C |
| **Faculty In-Charge** | Mrs. Rashmi T V |
| **Hosted URL** | `[PLACEHOLDER — Add live Render URL after deployment]` |

---

## 1. Abstract

**InternLaunch** is a full-stack, responsive web application that streamlines how Computer Science undergraduates discover and apply for startup internships. Designed as the course project for **Web Technology Lab (`24CSL54`)**, it brings together all eight required components: a branded startup Home page, print-ready Resume and formal Bio-Data pages, a 4-step online application wizard with dynamic project blocks and interactive skill tags, dual-layer client and server validation, hardened PHP 8 form processing with SQLite (PDO) storage and MIME-verified resume uploads, a printable acknowledgement page, and Docker-based deployment targeting Render's free tier. No external CSS frameworks (such as Bootstrap or Tailwind) are used; the entire interface is crafted with plain semantic HTML5 and modern CSS3.

---

## 2. Problem Statement

> *“Design an online startup internship application website with applicant details, educational qualifications, technical interests, project experience and resume upload.”* (Problem #62 — `1EP24CS181`, Yuvan Harshaj)

Early-stage startups often receive unstructured internship applications via plain emails with missing details, inconsistent academic formats, or unverified attachments. Students simultaneously struggle with static single-page forms that lose entered data on error and fail to provide a formal acknowledgement receipt. InternLaunch solves both sides with a structured, validated, print-ready portal.

---

## 3. Objectives

1. Build a responsive, accessible multi-page startup internship portal using semantic **HTML5** and plain **CSS3** (custom properties, Flexbox, CSS Grid, media queries, print styles).
2. Implement smooth interactive form workflows using **vanilla JavaScript** and **jQuery 3.7.1** (CDN with local fallback), including a 4-step progress wizard, tag-based skill input, dynamic project add/remove blocks, and drag-and-drop resume preview.
3. Enforce **dual-layer validation**: instant inline feedback on the client (zero `alert()` popups) and independent, zero-trust re-validation in **PHP 8**.
4. Securely persist applications and normalized project records in **SQLite via PDO** using prepared statements, transactions, CSRF tokens, honeypot bot filtering, and hardened file uploads.
5. Generate unique, print-ready application acknowledgements (`INT-2026-XXXX`) using the **POST-Redirect-GET (PRG)** pattern.
6. Containerize the application with **Docker (`php:8.2-apache`)** and configure repeatable cloud deployment on **Render** (`render.yaml`).

---

## 4. System Design & Architecture

### 4.1 Request & Data Flow Diagram

```mermaid
flowchart TD
    B["User Browser (Desktop / Tablet / 375px Mobile)"] --> H["index.php (Home & Open Roles)"]
    B --> R["resume.php (Resume + Print CSS)"]
    B --> BD["biodata.php (Bio-Data + Print CSS)"]
    B --> A["apply.php (4-Step Wizard + JS/jQuery Validation)"]

    A -->|"POST + CSRF + Honeypot + Multipart Resume"| P["process.php (Independent PHP 8 Validation)"]
    P -->|"Validation Fails"| F["Session Flash Errors + Old Inputs"]
    F -->|"HTTP 303 Redirect (PRG)"| A

    P -->|"Valid: Atomic Transaction"| DB[("SQLite DB (database/internlaunch.sqlite)")]
    P -->|"Random Hex Filename (MIME + Ext + Size)"| UP["uploads/ (.htaccess Locked)"]
    P -->|"HTTP 303 Redirect (PRG)"| C["confirmation.php?id=INT-2026-XXXX"]
    DB --> C

    ADM["Admin / Evaluator"] --> AD["admin.php (ADMIN_PASSWORD Env Auth + Search)"]
    AD --> DB
    AD --> DL["download.php (Auth + realpath Traversal Guard)"]
    DL --> UP
```

### 4.2 Database Schema (Normalized SQLite)

InternLaunch uses two normalized tables with foreign keys enabled (`PRAGMA foreign_keys = ON`):

- **`applications`** — Stores applicant profile (name, email, phone, DOB, gender, city, LinkedIn, GitHub), education (degree, college, branch, semester, score scale/value, 12th %, 10th %), preferences (interests JSON, role, duration, mode, skill tags), motivation, resume metadata (`resume_original_name`, `resume_stored_name`, `resume_mime`, `resume_size`), unique `application_code` (`INT-2026-XXXX`), declaration flag, and UTC timestamp (displayed in IST).
- **`application_projects`** — Stores 1–5 dynamic project entries per application (`application_id` FK with `ON DELETE CASCADE`, `title`, `tech_stack`, `description`, `project_url`).

The database directory, schema, indexes, and protected `uploads/` folder are **auto-created on first run** inside `includes/db.php`, enabling zero-configuration setup locally and graceful recovery after Render free-tier restarts.

---

## 5. Page-by-Page Description

| File | Role | Key Highlights |
|---|---|---|
| `index.php` | Home Page | Hero section, featured metrics strip, 6 startup role cards (linking to `apply.php?role=...`), 4-step how-it-works overview, CTA banner |
| `resume.php` | Resume Webpage | Yuvan Harshaj's CSE resume, FlyRank Backend AI Engineering & AI Fluency tracks, grouped skills, clearly marked placeholders, **Print / Save as PDF** |
| `biodata.php` | Bio-Data Webpage | Formal structured bio-data, passport photo frame, education table, declaration + signature line, print CSS |
| `apply.php` | Application Wizard | 4-step progress wizard, CSRF + honeypot, interactive skill tag pills, dynamic jQuery project blocks (1–5), drag-and-drop resume upload preview, live character counter |
| `process.php` | PHP Form Processor | POST-only handler, CSRF/honeypot checks, full independent server validation, MIME/signature file verification, SQLite transaction, HTTP 303 PRG redirect |
| `confirmation.php` | Acknowledgement | Unique ID (`INT-2026-0001`), IST timestamp, cards/tables of all submitted fields, session/admin privacy check, **Print Acknowledgement** |
| `admin.php` | Admin Console (Extra) | Env-var password authentication (`ADMIN_PASSWORD`), KPI cards, parameterized search & role filter, view/download actions |
| `download.php` | File Proxy (Extra) | Authenticated download endpoint enforcing `basename()`, `realpath()`, and `nosniff` headers |
| `404.php` | Custom Error Page | Branded HTTP 404 response with navigation links back to active routes |
| `includes/*.php` | Shared Modules | `header.php`, `footer.php` (CDN + local jQuery fallback), `db.php`, `functions.php` |

---

## 6. UI Design System and Theming

InternLaunch uses a plain CSS3 design system (`assets/css/style.css`) with zero external UI frameworks (no Bootstrap or Tailwind):

- **Typography:** **`Newsreader`** (Google Fonts serif, weights 500–700, fallback `Georgia, serif`) for display headings and **`Hanken Grotesk`** (weights 400–700, fallback `system-ui, sans-serif`, `line-height: 1.65`) for body/UI copy, loaded via a single `preconnect` + `display=swap` stylesheet link. Application IDs and placeholders use the `ui-monospace` stack.
- **Warm Light & Dark Palettes (WCAG AA Verified):**
  - *Light (`:root`):* `#FAF9F5` background, `#FFFFFF` surface, `#F3F1EA` soft surface, `#1F1E1D` ink (**15.8:1**), `#5F5D56` muted (**6.3:1**), `#E6E3D9` border, clay accent `#D97757` (hover `#C4623F`, soft `#FBEBE3`, button ink `#141312` at **5.94:1** / **4.57:1**), deep clay text `#9E4627` (**5.9–6.3:1**), success `#3F8F5F` (text `#2A6F46`), error `#C8443A`.
  - *Dark (`[data-theme="dark"]`):* `#1F1E1D` background, `#2A2927` surface, `#333230` soft surface, `#F2F0E9` ink (**14.6:1**), `#B5B1A5` muted (**7.76:1**), `#3D3B37` border, terracotta accent `#E8896A` (hover `#F09C80`, button ink `#1F1E1D` at **6.51:1** / **7.75:1**), success `#5FBF86`, error `#F07C73`.
- **Flash-Free Theme Switching:** `<meta name="color-scheme" content="light dark">` works alongside a tiny inline `<head>` script in `includes/header.php` that reads `localStorage` (wrapped in `try/catch`) or falls back to `prefers-color-scheme`, setting `data-theme` on `<html>` before first paint. Smooth 200ms transitions activate post-load via `.theme-ready`.
- **Print Guarantee:** `@media print` re-declares light custom properties so Resume, Bio-Data, and Confirmation pages always print cleanly in black-on-white regardless of the selected theme.
- **Motion & Accessibility:** Staggered hero fade-up and gentle floating badges respect `prefers-reduced-motion: reduce`; every interactive element carries visible `:focus-visible` rings, `aria-label`, and `aria-pressed` states.

---

## 7. Validation Rules Matrix

All rules below are enforced **independently** on the client (`assets/js/validation.js`) and server (`process.php`):

| Step | Field | Required | Rule |
|---|---|---|---|
| 1 | Full Name | Yes | 2–80 chars; letters, spaces, dots, hyphens, apostrophes |
| 1 | Email | Yes | Email regex (client) + `FILTER_VALIDATE_EMAIL` (server) |
| 1 | Mobile Number | Yes | 10-digit Indian mobile matching `/^[6-9]\d{9}$/` |
| 1 | Date of Birth | Yes | Valid past date; exact completed age **≥ 17 years** |
| 1 | Gender & City | Yes | Whitelisted gender; city 2–60 chars |
| 1 | LinkedIn / GitHub | No | Valid `http://` or `https://` URL when provided |
| 2 | Degree & Semester | Yes | Strictly checked against predefined whitelists |
| 2 | College & Branch | Yes | College 3–120 chars; branch 2–80 chars |
| 2 | Current Score | Yes | `0–10` if CGPA selected; `0–100` if Percentage selected |
| 2 | 12th % & 10th % | Yes | Numeric values strictly within `0–100` |
| 3 | Technical Interests | Yes | At least 1 checkbox selected from 8 whitelisted domains |
| 3 | Role, Duration, Mode | Yes | Strictly checked against shared role/option whitelists |
| 3 | Languages / Tools | Yes | Tag input: 1–15 unique tags (max 32 chars each) |
| 4 | Project Blocks (1–5) | Yes (≥1) | Title 3–100 chars, Tech 2–140 chars, Description 30–600 chars, optional valid URL |
| 4 | Resume Upload | Yes | `.pdf` / `.doc` / `.docx` only, `1 B – 2 MB`, server checks `finfo` MIME + magic bytes / OOXML structure |
| 4 | Motivation Statement | Yes | 50–1000 characters with live counter |
| 4 | Declaration | Yes | Must be explicitly checked (`value="1"`) |

---

## 8. Security Measures

| Threat | Mitigation Implemented |
|---|---|
| **SQL Injection** | 100% PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`) |
| **Cross-Site Scripting (XSS)** | Raw trimmed DB storage; output escaped strictly via `e()` (`htmlspecialchars` with `ENT_QUOTES`) |
| **CSRF Attacks** | Cryptographic per-session token (`random_bytes(32)`), `hash_equals()` verification, rotated post-action |
| **Automated Spam Bots** | Off-screen honeypot input (`website_url`) ignored by humans and trapped server-side |
| **Malicious File Uploads** | Extension whitelist + `finfo` MIME detection + magic-byte/ZIP verification + 2 MB cap + random hex filename + `.htaccess` blocking script execution inside `uploads/` |
| **Path Traversal / IDOR** | `download.php` enforces admin auth, `basename()`, and `realpath()` prefix check; `confirmation.php` verifies submitting session or admin |
| **Duplicate Submissions** | POST-Redirect-GET (PRG) with HTTP `303 See Other` |
| **Session Hijacking / Fixation** | `HttpOnly`, `SameSite=Lax`, dynamic `Secure` over HTTPS, `session_regenerate_id(true)` on admin login |
| **Exposed Secrets** | Zero hardcoded credentials; `ADMIN_PASSWORD` read strictly from environment variables |

---

## 9. Deployment Architecture

- **`Dockerfile` (`php:8.2-apache`):** Enables `mod_rewrite` and `headers`, verifies `pdo_sqlite`, `fileinfo`, and `zip`, configures `AllowOverride All`, hides PHP/Apache version banners, sets safe upload limits (`upload_max_filesize = 5M`, `post_max_size = 8M` so custom errors trigger cleanly above 2 MB), disables `display_errors`, and dynamically binds Apache to Render's `$PORT`.
- **`render.yaml`:** Infrastructure-as-Code Blueprint defining a free-tier Docker web service with `healthCheckPath: /index.php` and `ADMIN_PASSWORD` marked `sync: false`.
- **Ephemeral Storage Handling:** Render free-tier containers reset local files upon restart/redeploy; `includes/db.php` automatically recreates the database directory, schema, and `uploads/` security guards on first request.

---

## 10. Testing Summary

*(Update the Status column with exact verified outcomes during your final run; results below are completed in the Walkthrough artifact.)*

| # | Test Case | Expected Result |
|---|---|---|
| 1 | Load Home, Resume, Bio-Data, Apply, 404 | HTTP 200 (404 on error page), zero console errors, zero PHP warnings |
| 2 | Submit valid 4-step application + 2 dynamic projects + PDF | Redirects (303) to `confirmation.php?id=INT-2026-0001` with exact saved data |
| 3 | Invalid email (`abc@`) | Inline red error, cannot advance step, Submit stays disabled |
| 4 | Invalid phone (`5123456789` / 9 digits) | Inline red error rejecting non-Indian / short number |
| 5 | Underage DOB (age < 17) | Inline red error showing computed age |
| 6 | Out-of-range CGPA (`11.2`) or % (`105`) | Inline red error enforcing 0–10 / 0–100 bounds |
| 7 | Invalid LinkedIn/GitHub URL (`not-a-url`) | Inline red error requiring `http://` or `https://` |
| 8 | Missing technical interest or skill tag | Inline red error on Step 3 |
| 9 | Short project description (< 30 chars) | Inline red error showing entered count |
| 10 | Wrong file type (`.txt` / spoofed `.pdf`) | Rejected by both JS (for `.txt`) and PHP `finfo`/signature check (for spoofed `.pdf`) |
| 11 | Oversized file (> 2 MB) | Rejected with friendly size error on both client and server |
| 12 | Direct POST bypassing JS (bad CSRF / honeypot) | Rejected cleanly by `process.php` with zero DB rows inserted |
| 13 | Mobile viewport (`375px` width) | Zero horizontal overflow, working hamburger drawer, usable wizard & table scroll |
| 14 | Print preview (Resume, Bio-Data, Confirmation) | Clean A4 sheet, navbar/footer hidden, zero awkward breaks |
| 15 | Admin login, search, view & resume download | Wrong password rejected; correct password unlocks table, search, and file download |
| 16 | Docker image build (`php:8.2-apache`) | Image builds cleanly and serves portal over HTTP |

---

## 11. Conclusion

InternLaunch demonstrates a complete, production-minded full-stack workflow built exclusively on foundational web technologies (**HTML5, CSS3, JavaScript, jQuery, PHP 8, SQLite, Docker**). Separating shared layout includes, centralizing whitelists, validating identically on client and server, securing file uploads beyond simple extensions, and containerizing for Render make the application both reliable for end users and transparent to explain in an academic viva.

---

## 12. Future Scope

1. Replace ephemeral SQLite storage with a managed **PostgreSQL** instance and **S3 / R2 object storage** for persistent resumes across deployments.
2. Add applicant status tracking (`Applied → Shortlisted → Interview → Selected`) with automated email notifications via SMTP or SendGrid.
3. Introduce student accounts (password hashing with `password_hash()` / Argon2id) so applicants can log back in to edit drafts and track multiple applications.
4. Provide CSV/Excel export and analytics charts inside the admin dashboard.
5. Add automated PHPUnit and Playwright end-to-end regression tests in a GitHub Actions CI pipeline.
