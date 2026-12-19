# Deploying InternLaunch to Vercel (Experimental / Secondary Only)

> **Primary deployment stays Render (Docker).** Read the limitations below before using Vercel for your college submission.

## Limitations of Vercel for PHP + SQLite

1. **Community runtime only:** Vercel does not officially support PHP. This setup uses the community [`vercel-php@0.6.2`](https://github.com/vercel-community/php) runtime (PHP 8.2.x, matching the Dockerfile).
2. **Read-only filesystem:** The app bundle cannot be written to at runtime. In Vercel mode (`VERCEL` env var set), InternLaunch stores SQLite and uploaded resumes under `/tmp/internlaunch.sqlite` and `/tmp/uploads`.
3. **Temporary & isolated storage:** `/tmp` is wiped on cold starts and is **not shared** between serverless function instances. A submission handled by instance A may return `404` when instance B serves `confirmation.php?t=...` or `my-resume.php?t=...`.
4. **Banner notice:** On Vercel only, a visible banner informs users: *"Demo deployment: submitted data is temporary and stored only in ephemeral instance memory."*

Because of limitations #2 and #3, **do not list Vercel as your primary production platform** unless it passes the repeat test below. Keep **Render (Docker)** on your submission sheet.

---

## Dashboard Steps (Import from GitHub)

1. Go to [vercel.com](https://vercel.com) and sign in with GitHub.
2. Click **Add New → Project** and import `INTERNSHIP-PORTAL-WEB-LAB-ASSIGNMENT`.
3. Configure settings:
   - **Framework Preset:** `Other`
   - **Build Command:** *(leave empty)*
   - **Output Directory:** *(leave empty)*
   - **Install Command:** *(leave empty)*
4. **Environment Variables:** None required! (`VERCEL=1` is automatically set by Vercel, so `get_db_path()` and `get_upload_dir()` automatically switch to `/tmp/internlaunch.sqlite` and `/tmp/uploads`.)
5. Click **Deploy**.

---

## Post-Deploy Verification Checklist

1. Open `https://<your-app>.vercel.app/health.php`.
   - Confirm `"status": "ok"`, `"storage": "temporary"`, `"pdo_sqlite": true`, `"fileinfo": true`, `"mbstring": true`, `"session": true`.
   - If `pdo_sqlite` or `fileinfo` is `false`, **stop** — Vercel's runtime cannot run this app.
2. Confirm the top banner reads *"Demo deployment: submitted data is temporary..."*.
3. Confirm blocked routes return `403`: `/database/`, `/includes/`, `/uploads/`, `/tools/`, `/docs/`.
4. Repeat **10 times in a row**: open `/apply.php` → fill form + attach PDF → Submit → verify `/confirmation.php?t=...` → open **My Resume** and **My Bio-Data**.
   - If **any** run hits `404` or loses data across instances, do **not** rely on Vercel — use your Render URL instead.
