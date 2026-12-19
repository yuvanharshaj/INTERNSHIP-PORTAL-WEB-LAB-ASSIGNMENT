# DEPLOY.md — Cloud Deployment Guide (GitHub → Render Free Tier)

This guide deploys **InternLaunch** using the included `Dockerfile` (`php:8.2-apache`) and `render.yaml` Blueprint.

---

## Step 1: Push the Project to GitHub

1. Initialize Git (if not already done) and commit all project files:
   ```bash
   git init
   git add .
   git commit -m "Initial commit: InternLaunch Web Technology Lab portal"
   ```
2. Create a new repository on GitHub (e.g., `internlaunch-portal`).
3. Push your code:
   ```bash
   git branch -M main
   git remote add origin https://github.com/<your-username>/internlaunch-portal.git
   git push -u origin main
   ```

> `.gitignore` automatically keeps local SQLite files and uploaded test resumes out of Git.

---

## Step 2: Create a Web Service on Render

You can deploy either with the Blueprint (`render.yaml`) or manually:

### Option A — Using `render.yaml` (Recommended)
1. Log in to [Render](https://dashboard.render.com).
2. Click **New + → Blueprint**.
3. Connect your GitHub repository (`internlaunch-portal`).
4. Render detects `render.yaml` automatically and prompts you for `ADMIN_PASSWORD`.
5. Enter a strong admin password (do **not** commit it to Git) and click **Apply**.

### Option B — Manual Docker Web Service
1. Click **New + → Web Service** and connect your GitHub repository.
2. Choose **Runtime: Docker**, **Instance Type: Free**.
3. Render automatically builds using `./Dockerfile`.
4. Under **Advanced → Health Check Path**, set `/index.php`.

---

## Step 3: Set Environment Variables

In **Render Dashboard → Your Service → Environment**, verify these variables exist:

| Key | Value | Notes |
|---|---|---|
| `APP_ENV` | `production` | Production environment flag |
| `ADMIN_PASSWORD` | *(your strong secret)* | Required to unlock `/admin.php` — never hardcoded |
| `DB_PATH` | `/var/www/html/database/internlaunch.sqlite` | Auto-created on first request |
| `UPLOAD_DIR` | `/var/www/html/uploads` | Auto-created with `.htaccess` protection |

Render automatically supplies `$PORT`; the `Dockerfile` startup command reconfigures Apache to listen on `$PORT` automatically.

---

## Step 4: Verify Your Live URL

Once the build turns **Live**, Render assigns a URL like:
```text
https://internlaunch-portal.onrender.com
```
Open it, verify:
- Home page (`/`), Resume (`/resume.php`), Bio-Data (`/biodata.php`), Application (`/apply.php`)
- Custom 404 (`/nonexistent-page`)
- Submit one test application and confirm the `INT-2026-XXXX` acknowledgement page
- Sign into `/admin.php` using your `ADMIN_PASSWORD` and download the uploaded resume

Copy your live URL into `Web_Programming_Project_Cover_Sheet.pdf` and `docs/SUBMISSION_SHEET_CONTENT.md`.

---

## Important Note About Render Free Tier Storage

> Render's **free tier uses ephemeral storage**: whenever the container restarts, redeploys, or spins down and rebuilds, any SQLite rows and uploaded files written inside `/var/www/html/database` or `/var/www/html/uploads` are reset.

InternLaunch handles this gracefully:
- On the very first request after a restart, `includes/db.php` automatically recreates the `database/` folder, SQLite file, schema tables, `uploads/` folder, and protective `.htaccess` guard.
- For long-term persistent storage in production, upgrade to a Render Persistent Disk or swap SQLite for a managed PostgreSQL database.

---

## Before the Viva Checklist

Run through these 4 quick checks 10–15 minutes before your lab demo:

- [ ] **Wake the Render service:** Free-tier services sleep after ~15 minutes of inactivity. Open your live URL once and wait ~30–60 seconds so it is warm and fast during evaluation.
- [ ] **Test one complete submission:** Submit a sample application with a real PDF resume (under 2 MB) to confirm `confirmation.php` renders `INT-2026-0001` cleanly.
- [ ] **Confirm `ADMIN_PASSWORD` is set:** Sign into `/admin.php` with your configured password, check the newly submitted row appears in search, and download the resume once.
- [ ] **Keep a local backup ready:** Have `php -S localhost:8000 router.php` tested locally just in case lab Wi-Fi drops.
