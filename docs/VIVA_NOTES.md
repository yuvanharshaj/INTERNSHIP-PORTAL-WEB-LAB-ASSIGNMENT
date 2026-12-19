# InternLaunch — 30 Viva Questions & Answers

Concise answers tied directly to this SQLite + PHP 8 + Render codebase.

1. **Client-side vs server-side validation?**
   Client (`validation.js`) gives instant inline feedback without reloads. Server (`process.php`) enforces security because JS can be bypassed via DevTools or `curl`.

2. **Why add `novalidate` on `<form>`?**
   Suppresses inconsistent browser tooltip popups so our inline red/green messages render identically everywhere.

3. **How did you fix the form so users can always type even if JS fails?**
   An inline `<head>` script adds class `js` to `<html>`. `.wizard-step` hiding applies only under `html.js`, no input is `disabled` in raw HTML, skills start as a real visible text input, and a banner warns if jQuery fails to load.

4. **GET vs POST?**
   GET fetches data via URL query strings (`?role=`, `?t=TOKEN`). POST submits form bodies and files (`apply.php` → `process.php`).

5. **Why is `enctype="multipart/form-data"` required?**
   Standard URL encoding cannot carry binary files; `multipart/form-data` separates fields and file bytes so PHP populates `$_FILES['resume']`.

6. **What is a PHP session and how is it secured behind Render's HTTPS proxy?**
   A server-side store linked by cookie `INTERNLAUNCH_SID`. `start_secure_session()` sets `httponly => true`, `samesite => 'Lax'`, and checks `X-Forwarded-Proto` (even comma-separated) to enable `secure` accurately over HTTPS.

7. **What is CSRF and how do you stop it?**
   Cross-Site Request Forgery tricks a browser into submitting a forged POST. We embed a 32-byte random `$_SESSION['csrf_token']` and check it using constant-time `hash_equals()`.

8. **Why `hash_equals()` instead of `===`?**
   `hash_equals()` prevents timing side-channel leaks by taking the same time regardless of where bytes differ.

9. **What is a honeypot field?**
   An off-screen input (`website_url`, `tabindex="-1"`, `pointer-events: none`) ignored by humans; bots populate it and get rejected server-side.

10. **What is XSS and how does `e()` stop it?**
    Cross-Site Scripting injects malicious `<script>` tags into HTML. `e()` wraps `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` at output time so scripts render as harmless text.

11. **Why escape on output instead of before storing in SQLite?**
    Escaping before storage corrupts `&` into `&amp;` (risking `&amp;amp;`). Prepared statements store raw text safely; `e()` protects HTML rendering.

12. **What is SQL Injection and how do PDO prepared statements prevent it?**
    Concatenating user input into SQL lets attackers alter queries (e.g., `' OR 1=1 --`). Prepared statements with `ATTR_EMULATE_PREPARES => false` send SQL and values separately so input is always plain data.

13. **How is the resume upload secured?**
    Checks `is_uploaded_file()`, `UPLOAD_ERR_OK`, size (`1 B–2 MB`), extension whitelist (`.pdf/.doc/.docx`), real byte MIME via `finfo`, magic-byte/OOXML ZIP signature, random 32-hex stored filename, and `.htaccess` blocking all direct access in `uploads/`.

14. **Why store original filename and stored filename separately?**
    `resume_original_name` (sanitized) stays human-readable on the confirmation sheet; `resume_stored_name` is random hex on disk to avoid overwrites and path guessing.

15. **What is the Post-Redirect-GET (PRG) pattern?**
    `process.php` saves data and redirects with HTTP `303 See Other` to `confirmation.php?t=TOKEN`, preventing duplicate submissions when hitting Refresh.

16. **Why wrap SQLite inserts in a transaction?**
    `beginTransaction()` / `commit()` / `rollBack()` ensures atomicity: if a project insert fails, the parent application rolls back and the uploaded file is deleted.

17. **Why split `applications` and `application_projects`?**
    Database normalization (1-to-many). Supports 1–5 dynamic projects without repeating columns (`project1`, `project2`, ...).

18. **What is a foreign key and `ON DELETE CASCADE`?**
    `application_projects.application_id` references `applications.id`. Deleting a parent application automatically deletes its child projects.

19. **What does a SQL `JOIN` show in `tools/show_db.py join`?**
    It combines matching rows from `applications` and `application_projects` on `a.id = p.application_id` to display each applicant next to their submitted projects.

20. **Why choose SQLite for this project?**
    Zero-configuration, serverless, single file (`database/internlaunch.sqlite`), supporting full SQL, transactions, foreign keys, and prepared statements via PDO.

21. **How do you view the database from the terminal safely?**
    Using `tools/show_db.py`, which opens SQLite in **read-only URI mode** (`file:...?mode=ro`) using Python's built-in `sqlite3` module—zero installs, zero risk of modifying live data.

22. **How does `tools/show_db.py sql "..."` block dangerous queries?**
    Besides `mode=ro`, `is_single_safe_select()` rejects multiple statements (`;`), SQL comments (`--`, `/*`), non-`SELECT` queries, and mutating keywords (`INSERT`, `UPDATE`, `DELETE`, `DROP`, `PRAGMA`, `ATTACH`, etc.).

23. **Why use `?t=ACCESS_TOKEN` instead of `?id=INT-2026-0001`?**
    Sequential IDs allow IDOR guessing (changing `0001` to `0002` reveals another student's data). A random 32-hex `access_token` (`bin2hex(random_bytes(16))`) is practically unguessable.

24. **How do `my-resume.php` and `my-biodata.php` stay private?**
    Require a valid `access_token` (else branded HTTP `404`), emit `X-Robots-Tag: noindex, nofollow`, `Cache-Control: no-store`, `<meta name="robots" content="noindex">`, and are disallowed in `robots.txt`.

25. **How does dark mode work with CSS variables?**
    Semantic tokens (`--bg`, `--surface`, `--text`, `--accent`) live on `:root`. Switching `data-theme="dark"` on `<html>` overrides all tokens in one block.

26. **Why put a tiny inline `<script>` inside `<head>`?**
    Sets `data-theme` and `.js` **before** CSS paints, eliminating any white flash when returning users prefer dark mode.

27. **Why does `@media print` force light mode?**
    Printing dark backgrounds wastes ink and reduces readability. Overriding tokens to `#FFFFFF`/`#111827` inside `@media print` guarantees clean A4 printouts regardless of active theme.

28. **Where is jQuery used, and what if the CDN fails?**
    Wizard transitions, dynamic 1–5 project blocks (`.slideDown()`/`.slideUp()`), pill tag input, drag-and-drop preview, and live validation. If CDN fails, `footer.php` loads local `assets/js/jquery.min.js`.

29. **How is responsive design achieved at `375px` without Bootstrap/Tailwind?**
    CSS Flexbox, CSS Grid collapsing across media queries (`1024 / 768 / 480px`), mobile hamburger drawer, and `width: 100%` stacked buttons with zero horizontal overflow.

30. **What does Docker do on Render, and why does free-tier storage reset?**
    `Dockerfile` bundles PHP 8.2 + Apache + extensions so Render runs identically to local Docker (binding numeric `$PORT`). Render's free tier uses ephemeral container storage—restarts reset SQLite and `uploads/`, which `includes/db.php` recreates automatically on first request.
