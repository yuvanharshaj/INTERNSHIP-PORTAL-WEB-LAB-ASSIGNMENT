# InternLaunch — Online Startup Internship Application Portal

> **Course Project — Web Technology Lab (`24CSL54`)**
> East Point College of Engineering & Technology (VTU, Autonomous) · Dept. of CSE
> **Student:** Yuvan Harshaj · **USN:** `1EP24CS181` · **Sem / Sec:** V / C · **Faculty:** Mrs. Rashmi T V · **Academic Year:** 2026–2027
> **Assigned Problem (#62):** *Design an online startup internship application website with applicant details, educational qualifications, technical interests, project experience and resume upload.*

---

## Features (All 8 Required Components)

1. **Home Page (`index.php`)** — Editorial serif hero with CSS layered application preview card & floating badges, metrics strip, 6 open startup internship roles (with pre-fill apply links), 4-step how-it-works overview, pre-footer CTA band, and 4-column footer with back-to-top button.
2. **Resume Webpage (`resume.php`)** — Yuvan Harshaj's structured resume (FlyRank Backend AI Engineering & AI Fluency tracks, technical stack, academic details, clearly styled placeholders) with a **Print / Save as PDF** button and `@media print` layout.
3. **Bio-Data Webpage (`biodata.php`)** — Formal print-ready bio-data sheet with personal details, photo frame, education table, skills, and declaration.
4. **Online Registration Form (`apply.php`)** — 4-step wizard with animated progress bar:
   - Step 1: Applicant details (name, email, Indian mobile, DOB with live age calculation, gender, city, LinkedIn/GitHub URLs)
   - Step 2: Educational qualifications (degree, college, branch, semester, CGPA/percentage switch, 12th %, 10th %)
   - Step 3: Technical interests (8 checkboxes), preferred role, duration, mode, interactive **tag-style** languages/tools input
   - Step 4: Dynamic **add/remove project blocks** (jQuery, 1–5 projects), drag-and-drop **resume upload** (PDF/DOC/DOCX, max 2 MB) with file preview, motivation textarea with live character counter, declaration checkbox
5. **Dual-Layer Form Validation (`assets/js/validation.js` + `process.php`)** — Real-time JS + jQuery inline red/green errors, zero `alert()` popups, Submit disabled until valid, plus independent full re-validation on the PHP server.
6. **Secure PHP Form Processing (`process.php`)** — Trimming & output escaping (`htmlspecialchars`), PDO prepared statements (zero SQL injection), CSRF token (`hash_equals`), honeypot bot trap, MIME + extension + magic-byte resume checks, random renamed storage, `.htaccess`-protected `uploads/`, SQLite transaction, **POST-Redirect-GET (303)** pattern.
7. **Submission Confirmation Page (`confirmation.php`)** — Unique Application ID (`INT-2026-0001`), IST timestamp, neatly formatted cards/tables of all submitted details, resume metadata, print button, and privacy access check.
8. **Cloud Deployment (`Dockerfile`, `.dockerignore`, `render.yaml`, `DEPLOY.md`)** — `php:8.2-apache` container with auto-initialized SQLite DB & `uploads/` folder ready for Render's free tier.

**Extras:**
- **Admin Console (`admin.php`)** + **Secure Download (`download.php`)** — Env-var password (`ADMIN_PASSWORD`), search & role filter, view full application, download resume with path-traversal protection.
- **Custom 404 Page (`404.php`)** — Branded error page wired into Apache (`ErrorDocument 404`) and local `router.php`.
- **Light & Dark Mode Toggle** — System preference default, `localStorage` persistence, pre-paint `<head>` script (zero white flash), smooth 200ms transitions, and print stylesheets that always force black-on-white output.
- **Claude-Inspired Typography & Palette** — Google Fonts `Newsreader` (display serif) + `Hanken Grotesk` (body sans), warm `#FAF9F5` / `#1F1E1D` surfaces, clay accent `#D97757` / `#E8896A`, WCAG AA contrast verified across both themes.
- **Lenis + GSAP Motion Layer (`assets/js/motion.js`)** — Smooth inertia scrolling via Lenis synced to GSAP + ScrollTrigger entrance/reveal animations (gracefully skipped under `prefers-reduced-motion`).
- **Local jQuery Fallback (`assets/js/jquery.min.js`)** — Automatically loads locally if the CDN is unreachable.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Markup & Styling | HTML5 (semantic, accessible), Plain CSS3 (Variables, Light/Dark Themes, Flexbox, Grid, Media Queries, `@media print`) |
| Client Scripting | Vanilla JavaScript + jQuery 3.7.1 (CDN + local fallback) |
| Server Scripting | PHP 8 (compatible with PHP 8.2–8.5, no framework) |
| Storage | SQLite via PDO (normalized `applications` + `application_projects` tables) + `uploads/` |
| Cloud / Container | Docker (`php:8.2-apache`), Render (Free Tier Blueprint) |

---

## Quick Local Setup

### Option 1: Using PHP Built-in Server
Make sure `pdo_sqlite`, `fileinfo`, and `mbstring` extensions are enabled in PHP.

```bash
# Set an admin password for testing /admin.php (PowerShell)
$env:ADMIN_PASSWORD = "demo-password-123"

# Start local dev server with router.php (handles custom 404s and blocks /database & /uploads)
php -S localhost:8000 router.php
```
Open `http://localhost:8000`.

### Option 2: Using Docker (Exact Production Parity)
```bash
docker build -t internlaunch .
docker run --rm -p 8080:80 -e ADMIN_PASSWORD="demo-password-123" internlaunch
```
Open `http://localhost:8080`.

---

## Folder Structure

```text
WEB-LAB-ASSIGNMENT/
├── index.php                     # Home page
├── resume.php                    # Resume webpage (print-ready)
├── biodata.php                   # Formal bio-data webpage (print-ready)
├── apply.php                     # 4-step internship application wizard
├── process.php                   # Secure PHP processor (PRG pattern)
├── confirmation.php              # Printable acknowledgement page
├── admin.php                     # Admin dashboard (ADMIN_PASSWORD env var)
├── download.php                  # Authenticated resume download proxy
├── 404.php                       # Custom 404 page
├── router.php                    # Local `php -S` router
├── .htaccess                     # Apache rewrite & security rules
├── includes/
│   ├── header.php                # Shared head + sticky navbar + hamburger
│   ├── footer.php                # Shared footer + jQuery CDN & local fallback
│   ├── db.php                    # PDO SQLite + auto-create DB & uploads/
│   └── functions.php             # Shared catalogs, CSRF, escaping, helpers
├── assets/
│   ├── css/style.css             # Plain CSS3 design system + print CSS
│   ├── js/app.js                 # Mobile menu & print triggers
│   ├── js/validation.js          # Dual wizard, tags, dynamic projects, upload preview
│   ├── js/jquery.min.js          # Local jQuery 3.7.1 fallback
│   └── img/favicon.svg           # Brand mark SVG
├── uploads/                      # Random-named resumes (.htaccess locked)
├── database/                     # Auto-created SQLite DB (.htaccess locked)
├── Dockerfile                    # php:8.2-apache image
├── .dockerignore                 # Docker build exclusions
├── render.yaml                   # Render free-tier Blueprint
├── DEPLOY.md                     # GitHub → Render guide + Before Viva checklist
└── docs/
    ├── README.md
    ├── VIVA_NOTES.md             # 25 tailored viva Q&As
    ├── SUBMISSION_SHEET_CONTENT.md
    ├── PROJECT_REPORT.md         # Printable 6–8 page course report
    ├── Web_Programming_Project_Cover_Sheet_Completed.pdf
    └── Programming_Assignment_Web_Lab_Highlighted.pdf
```

---

## Screenshots

> Add your captured screenshots here after deploying to Render:
> - `Home Page (Desktop & Mobile)` — `[PLACEHOLDER]`
> - `4-Step Application Wizard` — `[PLACEHOLDER]`
> - `Validation Errors & Resume Preview` — `[PLACEHOLDER]`
> - `Confirmation Acknowledgement` — `[PLACEHOLDER]`
> - `Resume & Bio-Data Print Preview` — `[PLACEHOLDER]`
> - `Admin Console` — `[PLACEHOLDER]`

---

## Hosted URL

- **Render Live URL:** `[PLACEHOLDER — Add after deploying via DEPLOY.md]`
