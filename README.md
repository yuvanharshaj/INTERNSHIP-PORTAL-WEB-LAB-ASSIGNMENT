<div align="center">

# InternLaunch

**Simple Online Startup Internship Application Portal**

Built for **Web Technology Lab (`24CSL54`)** — plain HTML5, CSS3 (Light/Dark themes), vanilla JavaScript & jQuery, Lenis + GSAP motion, procedural PHP 8, SQLite via PDO, and Docker on Render.

[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![SQLite](https://img.shields.io/badge/Database-SQLite%20%28PDO%29-003B57?style=flat-square&logo=sqlite&logoColor=white)](https://www.sqlite.org/)
[![Docker](https://img.shields.io/badge/Container-Docker%20%28Apache%29-2496ED?style=flat-square&logo=docker&logoColor=white)](https://www.docker.com/)
[![Render](https://img.shields.io/badge/Cloud-Render%20Free%20Tier-46E3B7?style=flat-square&logo=render&logoColor=1F1E1D)](https://render.com/)

**Live Demo:** `[PLACEHOLDER — Add Render URL after deploying via DEPLOY.md]`

</div>

---

## Academic Details

| Field | Value |
| :--- | :--- |
| **Student** | Yuvan Harshaj (`1EP24CS181`) |
| **Semester & Section** | V / C &middot; Dept. of Computer Science & Engineering |
| **Institution** | East Point College of Engineering & Technology, Bengaluru *(VTU Autonomous)* |
| **Subject** | Web Technology Lab (`24CSL54`) |
| **Faculty** | Mrs. Rashmi T V |
| **Academic Year** | 2026–2027 |

---

## Simple Design & Privacy First

- **Minimal navigation:** Only **Home**, **Apply Now**, and the **Light/Dark theme toggle**.
- **No public personal data:** Resume and Bio-Data are generated **privately** from each applicant's own submission using an unguessable 32-character `access_token`:
  - `confirmation.php?t=TOKEN`
  - `my-resume.php?t=TOKEN`
  - `my-biodata.php?t=TOKEN`
  - Wrong or missing token → branded HTTP `404`. All private pages send `noindex, nofollow` and `Cache-Control: no-store`.
- **No-JS safe form:** Every input stays visible, typeable, and submittable even if JavaScript fails to load.
- **No web DB viewer:** Inspect the SQLite database safely from your terminal in **read-only mode** via `tools/show_db.py`.

---

## Quick Start (One Command)

```powershell
powershell -ExecutionPolicy Bypass -File tools/run_local.ps1
```
Open **http://localhost:8000** (press `Ctrl + C` to stop).

### Inspect SQLite in the Terminal (Read-Only)

```powershell
python tools/show_db.py                # File path, size & table row counts
python tools/show_db.py schema         # CREATE TABLE DDL, columns & foreign keys
python tools/show_db.py applications   # All applications (--full to avoid truncation)
python tools/show_db.py projects       # All projects with application codes
python tools/show_db.py join           # Applications JOIN projects (FK demo)
python tools/show_db.py latest 2       # Newest 2 applications in full blocks
python tools/show_db.py count          # Totals & breakdown per role
python tools/show_db.py sql "SELECT application_code, full_name FROM applications"
python tools/show_db.py watch          # Live refresh every 2 seconds
```

### Verify Installation (Automated)

```powershell
php tools/verify_setup.php
```
Prints a pass/fail report for PHP extensions, writable storage directories, and SQLite schema initialization.

### Run with Docker (Render Parity)

```bash
docker build -t internlaunch .
docker run --rm -p 10000:10000 -e PORT=10000 internlaunch
```

---

## Request & Submission Flow

```mermaid
flowchart LR
    U["Applicant Browser"] --> H["index.php (Home)"]
    U --> A["apply.php (4-Step Wizard)"]
    A -->|"POST + CSRF + File"| P["process.php (Validate & Upload)"]
    P -->|"MIME + Magic Bytes"| UP["uploads/ (.htaccess Locked)"]
    P -->|"PDO Transaction"| DB[("SQLite (database/internlaunch.sqlite)")]
    P -->|"HTTP 303 PRG"| C["confirmation.php?t=TOKEN"]
    C --> MR["my-resume.php?t=TOKEN"]
    C --> MB["my-biodata.php?t=TOKEN"]
    T["tools/show_db.py (mode=ro)"] -.-> DB
```

---

## Documentation

- [DEPLOY.md](DEPLOY.md) — GitHub → Render deployment & free-tier storage note.
- [docs/CODE_WALKTHROUGH.md](docs/CODE_WALKTHROUGH.md) — Every file explained with a one-sentence viva pitch & flow diagram.
- [docs/VIVA_NOTES.md](docs/VIVA_NOTES.md) — 30 targeted viva questions & answers.
- [docs/DEMO_SCRIPT.md](docs/DEMO_SCRIPT.md) — 5-minute viva demo script with terminal DB commands.
- [docs/SUBMISSION_SHEET_CONTENT.md](docs/SUBMISSION_SHEET_CONTENT.md) — Copy-paste checklist & file mapping.
- [docs/PROJECT_REPORT.md](docs/PROJECT_REPORT.md) — Printable course report (~6–8 pages).
