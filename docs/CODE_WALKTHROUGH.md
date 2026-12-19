# Code Walkthrough — Every File Explained

A plain-English guide to every file in `WEB-LAB-ASSIGNMENT` plus one sentence you can say aloud during your viva.

```mermaid
flowchart LR
    B["Browser (apply.php)"] -->|"POST + CSRF + Honeypot + File"| P["process.php"]
    P -->|"finfo MIME + Magic Bytes"| U["uploads/ (Random Hex Name)"]
    P -->|"PDO Transaction"| DB[("database/internlaunch.sqlite")]
    P -->|"HTTP 303 PRG"| C["confirmation.php?t=TOKEN"]
    C --> MR["my-resume.php?t=TOKEN"]
    C --> MB["my-biodata.php?t=TOKEN"]
    CLI["tools/show_db.py (Read-Only)"] -.-> DB
```

---

### `index.php` — Home Page
- **What it does:** Renders the editorial hero, CSS-only layered preview card, 4-step workflow, and 6 startup internship role cards linking to `apply.php?role=...`.
- **Say aloud:** *"Each role card passes the selected position via URL query string so the application form opens with that role pre-selected."*

### `apply.php` — 4-Step Internship Application Wizard
- **What it does:** Shows an academic-demo privacy notice, `<noscript>` fallback, progress bar, 4 `<fieldset>` steps, CSRF token, honeypot, dynamic project `<template>`, and native file upload. Every input works even if JS fails.
- **Say aloud:** *"Because step hiding happens only under `html.js` and no input is disabled in raw HTML, users can always type and submit even without JavaScript."*

### `process.php` — Server-Side Processor (PRG)
- **What it does:** Accepts `POST` only, verifies CSRF (`hash_equals`) and honeypot, re-validates every input independently, verifies resume file bytes/MIME, saves under a random 32-hex filename, inserts both tables inside one SQLite transaction with a random `access_token`, and redirects `303` to `confirmation.php?t=TOKEN`.
- **Say aloud:** *"It never trusts the browser—it re-validates everything on the server, wraps writes in an atomic transaction, and uses Post-Redirect-GET so refreshing never duplicates rows."*

### `confirmation.php` — Private Acknowledgement (`?t=TOKEN`)
- **What it does:** Sends `noindex`/`no-store` headers, fetches the submission using the 32-hex `access_token` (returns `404` if invalid), prints a neat summary card, and links to `my-resume.php?t=TOKEN` and `my-biodata.php?t=TOKEN`.
- **Say aloud:** *"Sequential IDs like `INT-2026-0001` are easy to guess, so private pages require a random 32-character token instead."*

### `my-resume.php` & `my-biodata.php` — Private Generated Pages
- **What they do:** Dynamically generate a clean Resume and formal Bio-Data from the applicant's own SQLite row via `?t=TOKEN`, complete with `Print` buttons and always-light `@media print` CSS.
- **Say aloud:** *"There are no public personal resumes on the site—each applicant gets their own private Resume and Bio-Data generated straight from SQLite after submitting."*

### `404.php` — Branded Error Page
- **What it does:** Returns HTTP `404` for unknown routes or wrong/missing private tokens with simple navigation back to Home or Apply Now.
- **Say aloud:** *"Invalid private tokens return a real HTTP 404 so attackers can't tell whether a record exists."*

### `includes/functions.php`, `db.php`, `header.php`, `footer.php`
- **`functions.php`:** Shared role/option catalogs, `e()` XSS escaper, CSRF helpers, `X-Forwarded-Proto`-aware session cookies, age/URL/file-signature validators, and `fetch_application_by_token()`.
- **`db.php`:** Zero-config PDO SQLite connection; auto-creates `database/`, `uploads/`, `.htaccess` guards, tables, and safely migrates older DBs to add `access_token`.
- **`header.php`:** Loads `Newsreader` + `Hanken Grotesk`, runs the tiny inline `<head>` script setting `.js` and `data-theme` before paint, and renders the simplified navbar (`Home`, `Apply Now`, theme toggle).
- **`footer.php`:** Renders the CTA band, simplified footer (academic metadata only), jQuery CDN + local fallback, Lenis/GSAP motion scripts, and optional `validation.js`.
- **Say aloud:** *"Shared includes follow DRY principles so changing the header, theme engine, or database setup once updates the whole site."*

### `assets/css/style.css`
- **What it does:** Plain CSS3 design system with Light/Dark CSS variables, `.js`-gated wizard hiding, responsive layouts (`1440 / 1024 / 768 / 375px`), and always-light `@media print` overrides.
- **Say aloud:** *"One `[data-theme='dark']` block swaps every color token across the site, while `@media print` forces crisp light output for A4 printing."*

### `assets/js/app.js`, `validation.js`, `motion.js`, `jquery.min.js`
- **`app.js`:** Theme toggle + `localStorage` (`try/catch`), mobile hamburger drawer, smooth anchor scroll, back-to-top, and Print triggers.
- **`validation.js`:** Safe jQuery guard (shows warning banner if missing), upgrades `#skillsTagsHidden` into tag pills, manages 4-step wizard, dynamic 1–5 project blocks, drag-and-drop preview, and live inline validation with zero `alert()` popups.
- **`motion.js`:** Progressive Lenis smooth scroll synced with GSAP `ScrollTrigger` (skipped under `prefers-reduced-motion`).
- **`jquery.min.js`:** Local jQuery 3.7.1 fallback if CDN fails.
- **Say aloud:** *"Client scripts handle smooth UX and progressive enhancement, while PHP always enforces the final security checks."*

### `tools/show_db.py` & `tools/run_local.ps1`
- **`show_db.py`:** Python 3 stdlib read-only (`mode=ro`) terminal viewer supporting overview, `schema`, `applications`, `projects`, `join`, `latest`, `count`, safe single `sql "SELECT ..."`, and `watch`.
- **`run_local.ps1`:** Finds `php.exe` and its `ext/` folder, loads `pdo_sqlite`, `fileinfo`, and `mbstring`, and starts `php -S localhost:8000 router.php` with zero secrets.
- **Say aloud:** *"Instead of exposing a web database viewer, I inspect SQLite safely from the terminal in read-only mode."*

### `router.php`, `.htaccess`, `uploads/.htaccess`, `database/.htaccess`, `robots.txt`
- **What they do:** Block direct web access to `database/`, `includes/`, `uploads/`, `docs/`, `tools/`, and dotfiles; disallow search indexing of private token pages.
- **Say aloud:** *"Both Apache `.htaccess` and the local `router.php` block sensitive directories so the SQLite file and uploaded resumes can never be fetched directly."*

### `Dockerfile`, `.dockerignore`, `render.yaml`
- **What they do:** Package `php:8.2-apache` with `mod_rewrite`, `headers`, `pdo_sqlite`, `fileinfo`, and `zip`; validate numeric `$PORT` dynamically for Render; exclude `tools/`, `docs/`, and local DB/uploads from the image.
- **Say aloud:** *"Docker guarantees the app runs identically on Render as it does on my machine."*
