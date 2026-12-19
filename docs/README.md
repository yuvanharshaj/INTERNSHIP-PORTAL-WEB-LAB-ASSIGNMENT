# InternLaunch — Documentation Index

See also the root [README.md](../README.md) and [DEPLOY.md](../DEPLOY.md).

## Deliverables Included in `/docs`

1. **`README.md`** — Project overview, features, tech stack, local setup, and folder structure (below).
2. **`VIVA_NOTES.md`** — 25 targeted viva questions and crisp answers directly referencing InternLaunch's implementation.
3. **`SUBMISSION_SHEET_CONTENT.md`** — Ready-to-copy fields for the official EPCET Web Technology Lab Project Submission Sheet.
4. **`PROJECT_REPORT.md`** — Printable 6–8 page course project report with abstract, Mermaid architecture diagram, validation matrix, security design, testing log, and future scope.
5. **`Web_Programming_Project_Cover_Sheet_Completed.pdf`** — Completed cover sheet & submission sheet with all 8 checkboxes ticked (`V / C`, `1EP24CS181`, `YUVAN HARSHAJ`).
6. **`Programming_Assignment_Web_Lab_Highlighted.pdf`** — Reference assignment sheet with Problem #62 highlighted.

## Quick Summary

- **Title:** InternLaunch – Online Startup Internship Application Portal
- **Course:** Web Technology Lab (`24CSL54`) · Semester V, Section C · Academic Year 2026–2027
- **Student:** Yuvan Harshaj (`1EP24CS181`) · Dept. of CSE, EPCET (VTU)
- **Faculty:** Mrs. Rashmi T V
- **Tech Stack:** HTML5, CSS3, Vanilla JS, jQuery 3.7.1 (CDN + local fallback), PHP 8, SQLite (PDO), Docker (`php:8.2-apache`), Render Free Tier.
- **Hosted URL:** `[PLACEHOLDER — Add after deploying to Render]`

## Setup Command

```bash
# Local (requires pdo_sqlite, fileinfo, mbstring)
$env:ADMIN_PASSWORD="demo-password-123"
php -S localhost:8000 router.php

# Docker
docker build -t internlaunch .
docker run --rm -p 8080:80 -e ADMIN_PASSWORD="demo-password-123" internlaunch
```

## Screenshots Placeholder

Insert screenshots after final deployment:
- Home page (`index.php`)
- Resume & Bio-Data print preview (`resume.php`, `biodata.php`)
- 4-step application wizard with inline validation (`apply.php`)
- Confirmation sheet (`confirmation.php`)
- Admin dashboard (`admin.php`)
