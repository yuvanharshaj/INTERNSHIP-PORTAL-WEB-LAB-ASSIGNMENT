# 5-Minute Viva Demo Script (`InternLaunch`)

Exact commands, clicks, and sentences to say aloud.

---

### 0:00 – 0:35 · Launch Locally & Show Home Page
- **Command:** `powershell -ExecutionPolicy Bypass -File tools/run_local.ps1`
- **Click:** Open `http://localhost:8000` (keep a second terminal ready for `tools/show_db.py`).
- **Show:** Hero, dark/light toggle in navbar, 6 role cards, 4-step workflow, simplified footer (only `Home` & `Apply Now`).
- **Say:** *"This is InternLaunch, simplified to just Home and Apply Now so the flow stays effortless. It uses plain HTML5, CSS3, vanilla JS, jQuery, PHP 8, and SQLite—no frameworks."*

### 0:35 – 1:45 · Application Wizard & Dual-Layer Validation
- **Click:** Click **Apply →** on *Backend Engineering Intern* (role pre-fills in Step 3).
- **Show privacy notice** at the top (*academic demo, do not enter sensitive real data*).
- **Test invalid first:** In Step 1 try bad email `abc@`, phone `5123456`, DOB `2012-01-01` → inline red errors, zero `alert()` popups!
- **Fill valid values** using fictional details (`John Doe`, `john.doe@example.com`, `9876543210`, DOB `2004-06-15`, CGPA `8.5`).
- **Step 3:** Pick interests, add skill tags (chips + Enter).
- **Step 4:** Click **+ Add Another Project** (jQuery adds Project #2!), try uploading a `.txt` file (inline red error!), then attach a valid PDF (< 2 MB, green preview!), type 50+ char motivation, check declaration → **Submit Application** enables!
- **Say:** *"Every rule runs live in JS/jQuery and again independently in `process.php`, including MIME and magic-byte file verification. Even if JS fails, all inputs stay visible and typeable."*

### 1:45 – 2:40 · Confirmation & Private Generated Resume / Bio-Data
- **Show:** Redirected via HTTP `303` PRG to `confirmation.php?t=<32-hex-token>`. Hit **Refresh (F5)** to prove zero duplicate rows!
- **Click:** **Open My Resume** (`my-resume.php?t=...`) → click **Print / Save as PDF** (cancel dialog, note light A4 even in dark mode!). Click **Open My Bio-Data** (`my-biodata.php?t=...`).
- **Security proof:** Change 1 character in `t=` → branded **`404 Not Found`**.
- **Say:** *"Resume and Bio-Data aren't public pages. Each applicant gets private token-protected pages with `noindex` and `no-store` headers."*

### 2:40 – 4:10 · Terminal Database Demo (Read-Only!)
Run these in your second terminal window:
```powershell
python tools/show_db.py                 # Shows DB path, size, row counts
python tools/show_db.py schema          # Shows DDL, columns & foreign key
python tools/show_db.py applications    # Clean ASCII table of submissions
python tools/show_db.py join            # Demonstrates FK JOIN with projects
python tools/show_db.py count           # Totals & breakdown per role
```
- **Say:** *"Rather than adding a web database viewer, I open `database/internlaunch.sqlite` strictly read-only (`mode=ro`) using Python's built-in `sqlite3` module—zero extra installs and zero risk of editing live data."*
- **Security proof:** Visit `http://localhost:8000/database/internlaunch.sqlite` and `http://localhost:8000/uploads/` → both return **`403 Forbidden`**.

### 4:10 – 5:00 · Cloud Deployment & Render Free-Tier Note
- **Show:** `Dockerfile` (`php:8.2-apache`), `render.yaml`, and open your woken live Render URL.
- **Say:** *"The app deploys to Render via Docker with no secrets or passwords needed. Because Render's free tier uses ephemeral storage, restarts reset the live container's SQLite file—`includes/db.php` recreates it automatically on first request, and I demonstrate persistent data here from my laptop terminal."*
