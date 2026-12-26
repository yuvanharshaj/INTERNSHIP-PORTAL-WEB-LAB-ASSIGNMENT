# DEPLOY.md — Cloud Deployment Guide (GitHub → Render Free Tier)

InternLaunch deploys cleanly on **Render** using the included `Dockerfile` (`php:8.2-apache`) and `render.yaml` Blueprint. No secrets or passwords are required.

---

## Step 1: Push Your Code to GitHub

```bash
git add .
git commit -m "Simplify InternLaunch portal with private tokens and terminal DB tool"
git push origin main
```

`.gitignore` keeps `database/*.sqlite*` and uploaded test resumes out of Git, and `.dockerignore` excludes `tools/` and `docs/` from the container image.

---

## Step 2: Deploy on Render

### Option A — Blueprint (`render.yaml`, Recommended)
1. Sign in at **https://dashboard.render.com**.
2. Click **New + → Blueprint** and connect your GitHub repository.
3. Render reads `render.yaml` (`runtime: docker`, `plan: free`, `healthCheckPath: /index.php`).
4. Click **Apply** and wait ~2–3 minutes for the service to go **Live**.

### Option B — Manual Docker Web Service
1. Click **New + → Web Service** → connect your GitHub repo.
2. Select **Runtime: Docker**, **Instance Type: Free**.
3. Under **Advanced → Health Check Path**, set `/index.php`.

### Environment Variables (already defined in `render.yaml`)

| Key | Value | Purpose |
| :--- | :--- | :--- |
| `APP_ENV` | `production` | Production environment flag |
| `DB_PATH` | `/var/www/html/database/internlaunch.sqlite` | Auto-created on first request |
| `UPLOAD_DIR` | `/var/www/html/uploads` | Auto-created with `.htaccess` protection |

Render supplies `$PORT` automatically; the `Dockerfile` startup command validates it is numeric and configures Apache to listen on it.

---

## Important Note About Render Free Tier Storage

> **Honest limitation:** Render's **free tier uses ephemeral storage**. Whenever the container restarts, redeploys, or spins down and rebuilds, any SQLite rows and uploaded resumes created on the server are **reset**.

Because of this:
- `includes/db.php` automatically recreates `database/`, the SQLite schema, `uploads/`, and protective `.htaccess` guards on the first request after any restart.
- **For the viva:** Show the live website on Render for the UI & submission flow, **and show the SQLite database from your laptop terminal** using `python tools/show_db.py` (since you have full persistent local read-only access there!).

---

## Before the Viva Checklist

- [ ] **Wake the Render service early:** Open your live URL 5–10 minutes before evaluation so the free-tier container wakes up and loads fast.
- [ ] **Start the local backup:** Run `powershell -ExecutionPolicy Bypass -File tools/run_local.ps1` so `http://localhost:8000` is ready if lab Wi-Fi drops.
- [ ] **Test one fresh submission:** Attach a small PDF (< 2 MB) and confirm `/confirmation.php?t=...`, `/my-resume.php?t=...`, and `/my-biodata.php?t=...` render cleanly (these map to `/public/...` in the repo).
- [ ] **Keep terminal ready for DB inspection:** Run `python tools/show_db.py join` or `python tools/show_db.py watch`.
