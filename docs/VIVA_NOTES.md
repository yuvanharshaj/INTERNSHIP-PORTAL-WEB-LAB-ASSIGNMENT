# InternLaunch — 30 Likely Viva Questions & Answers

Concise, project-specific answers based directly on the InternLaunch codebase so you can explain **what** you used and **why** during evaluation.

---

### 1. What is the difference between client-side and server-side validation, and why did you implement both?
- **Client-side (`assets/js/validation.js`)** runs in the browser using JS + jQuery for instant inline red/green feedback and better UX (no page reloads, no `alert()` popups).
- **Server-side (`process.php`)** runs in PHP 8 before saving anything to SQLite. Because users can disable JS or send forged requests using `curl`/Postman, the server must **never trust the client** and independently re-validates every rule.

### 2. Why did you add `novalidate` to the `<form>` tag in `apply.php`?
`novalidate` disables inconsistent native browser tooltip popups so our custom inline red error messages and green valid borders appear uniformly across all browsers and work properly with our 4-step wizard.

### 3. Where is jQuery used in your project?
jQuery (`3.7.1`, loaded via CDN with an automatic local fallback `assets/js/jquery.min.js`) powers DOM selection, delegated event handlers (`.on()`), wizard step transitions, interactive skill tag pill rendering, smooth `.slideDown()` / `.slideUp()` animations for **dynamic add/remove project blocks**, drag-and-drop event listeners, and real-time validation state updates.

### 4. What happens if the jQuery CDN fails during the demo?
`includes/footer.php` checks `if (typeof window.jQuery === 'undefined')` right after the CDN `<script>` tag and automatically loads `assets/js/jquery.min.js` from the server so the portal still works offline or on restricted lab Wi-Fi.

### 5. How do you ensure the Indian mobile number and age validation are accurate?
- **Mobile:** Regex `/^[6-9]\d{9}$/` checks for exactly 10 digits starting with 6, 7, 8, or 9.
- **Age ≥ 17:** Both JS (`computeExactAge`) and PHP (`calculate_age`) subtract birth year from today **and** adjust by `-1` if the birthday month/day hasn't occurred yet this year — avoiding the naive `currentYear - birthYear` bug.

### 6. How does your resume upload prevent malicious file execution?
Six layers of defense in `process.php`:
1. Verifies `is_uploaded_file()` and `UPLOAD_ERR_OK`.
2. Checks file size (`> 0` and `≤ 2 MB`).
3. Whitelists extensions strictly to `['pdf', 'doc', 'docx']`.
4. Inspects **actual file bytes** using `finfo(FILEINFO_MIME_TYPE)` (never trusting `$_FILES['resume']['type']` sent by the browser) plus magic-byte / OOXML ZIP checks.
5. Renames files to a random hex string (`bin2hex(random_bytes(16)) . '.' . $ext`) so attackers cannot guess paths or overwrite files.
6. Protects `uploads/` with `.htaccess` denying script execution and directory listing, serving downloads only through authenticated `download.php`.

### 7. Why do you store `resume_original_name` and `resume_stored_name` separately?
`resume_original_name` (sanitized) shows the applicant a friendly filename on the confirmation page (e.g., `Yuvan_Resume.pdf`), while `resume_stored_name` is the random unguessable filename on disk (e.g., `a94f...c12.pdf`).

### 8. What is SQL Injection, and how does InternLaunch prevent it?
SQL Injection happens when untrusted input is concatenated directly into SQL strings (e.g., `' OR 1=1 --`). InternLaunch uses **PDO prepared statements** with bound parameters (`:email`, `:full_name`, etc.) and `PDO::ATTR_EMULATE_PREPARES => false`. SQLite treats parameter values strictly as data, never as executable SQL commands.

### 9. Why do you use `trim()` on input and `htmlspecialchars()` only on output?
Calling `htmlspecialchars()` before saving to SQLite corrupts characters like `&` into `&amp;` (and risks double-encoding `&amp;amp;`). Storing clean trimmed values safely via prepared statements and escaping every output through our helper `e()` prevents **Cross-Site Scripting (XSS)** while keeping database records clean.

### 10. What is a CSRF token and how does it protect `apply.php` and `admin.php`?
Cross-Site Request Forgery tricks a logged-in user's browser into submitting an unintended POST request from another site. We generate a random 32-byte token (`bin2hex(random_bytes(32))`) stored in `$_SESSION['csrf_token']`, embed it in every POST form, verify it using constant-time `hash_equals()`, and rotate it after submission/login.

### 11. Why do you use `hash_equals()` instead of `===` when checking CSRF tokens and the admin password?
`===` stops comparing at the first mismatched character, theoretically leaking timing hints. `hash_equals()` performs a **constant-time comparison** to eliminate timing side-channel attacks.

### 12. What is the honeypot field in `apply.php`?
`website_url` is positioned off-screen with CSS and hidden from assistive tech (`aria-hidden="true"`, `tabindex="-1"`). Human applicants never see or fill it, while simple spam bots automatically populate every input. If `process.php` sees a non-empty value, it rejects the submission cleanly without saving it.

### 13. What is the difference between HTTP GET and POST, and where is each used here?
- **GET** requests data without side effects (parameters appear in URL; bookmarkable/cacheable). Used for viewing pages, `?role=` pre-selection, and `admin.php` search filters.
- **POST** sends data inside the request body to modify server state or upload files. Used for submitting `apply.php` → `process.php` and admin login/logout.

### 14. What is the PRG (Post-Redirect-Get) pattern, and why did you use HTTP `303`?
If `process.php` echoed HTML directly after a POST, hitting **Refresh (F5)** would warn "Confirm Form Resubmission" and insert duplicate rows. With PRG, `process.php` saves data and sends `Location: confirmation.php?id=...` with status **`303 See Other`**, so refreshing only re-runs the harmless GET request.

### 15. Why did you split the SQLite schema into two tables (`applications` and `application_projects`)?
Normalization! Because each applicant can submit **1 to 5 dynamic project blocks**, storing them in a separate `application_projects` table linked by `FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE` eliminates repeating columns, keeps queries clean, and supports indexing.

### 16. Why wrap the database inserts in `$pdo->beginTransaction()` / `commit()` / `rollBack()`?
A transaction guarantees **atomicity** (all-or-nothing). If inserting Project #2 fails after inserting the application row, `rollBack()` undoes the application insert and our `catch` block deletes the uploaded resume file so no partial/corrupt records remain.

### 17. Why did you generate the application ID (`INT-2026-0001`) from `lastInsertId()` inside the transaction?
`AUTOINCREMENT` IDs are guaranteed unique by SQLite even when two students submit at the exact same instant. Formatting it with `sprintf('INT-%s-%04d', date('Y'), $id)` avoids race conditions that a manual `SELECT MAX(id)+1` would have.

### 18. Why can't another user view `/confirmation.php?id=INT-2026-0001` in a different browser?
That would be an **Insecure Direct Object Reference (IDOR)** exposing someone else's email, phone, and DOB. `confirmation.php` checks whether the requested ID is in the submitting session's `$_SESSION['submitted_codes']` array **or** whether the viewer is logged in as admin.

### 19. How are PHP sessions secured in `start_secure_session()`?
We configure `httponly => true` (blocks JS `document.cookie` access), `samesite => 'Lax'` (reduces CSRF risk), dynamic `secure => true` when served over HTTPS (like on Render), and call `session_regenerate_id(true)` after admin login to prevent session fixation.

### 20. How does `download.php` prevent path traversal attacks?
It checks admin authentication first, extracts only the filename using `basename()`, resolves the real filesystem path via `realpath()`, and verifies the result strictly starts with the `uploads/` directory path (`str_starts_with`) before streaming with `Content-Disposition: attachment` and `X-Content-Type-Options: nosniff`.

### 21. Why did you choose SQLite over MySQL for this lab project?
SQLite is serverless, zero-configuration, stored in a single file, and supported natively by PHP's PDO driver — meaning anyone can clone the repo and run it locally or in Docker without installing or configuring a separate database server. Because we use standard PDO prepared statements, migrating to MySQL or PostgreSQL later only requires changing the DSN.

### 22. Why use shared `includes/header.php` and `includes/footer.php`?
It follows the **DRY (Don't Repeat Yourself)** principle: updating a navigation link, favicon, meta tag, or script tag once updates every page automatically, and each page simply sets `$activePage` to highlight its current link.

### 23. How do your Resume, Bio-Data, and Confirmation pages print cleanly without navbars or shadows?
They share a dedicated `@media print` stylesheet in `assets/css/style.css` that hides `.no-print` elements (navbar, footer, action buttons), sets A4 page margins, removes card shadows/backgrounds, uses crisp dark text, and applies `break-inside: avoid` so cards don't split awkwardly across pages.

### 24. What does Docker do in this project?
Docker packages the exact PHP 8.2 runtime, Apache server, required extensions (`pdo_sqlite`, `fileinfo`, `zip`), security configs, and app code into one reproducible container image (`Dockerfile`). If it runs in the container on my laptop, it runs identically on Render — eliminating "works on my machine" issues.

### 25. What is a limitation of Render's free tier, and how does your app handle it?
Render's free tier uses **ephemeral storage**, so files inside the container (SQLite DB and `uploads/`) reset whenever the container restarts or redeploys. Our `includes/db.php` handles this gracefully by automatically creating the `database/` folder, SQLite schema, `uploads/` folder, and protective `.htaccess` guard on the first request after any restart.

---

### 26. How do CSS variables enable light and dark mode without duplicating stylesheets?
Every component reads semantic tokens (`--bg`, `--surface`, `--text`, `--accent`, `--border`) defined on `:root` for light mode. A single `[data-theme="dark"]` selector overrides just those variables at the root element, so toggling one attribute on `<html>` re-themes the entire portal instantly.

### 27. Why did you place a tiny inline `<script>` inside `<head>` in `includes/header.php`?
External JavaScript files run *after* the browser paints the initial HTML. If a returning user prefers dark mode, waiting for `app.js` would cause a jarring white flash (Flash of Unstyled/Wrong Theme). Running a 10-line synchronous script inside `<head>` sets `data-theme` **before** CSS paints.

### 28. How does `localStorage` persist the user's theme choice, and why wrap it in `try/catch`?
`localStorage.setItem('internlaunch-theme', theme)` stores the manual selection (`'light'` or `'dark'`) inside the browser across reloads and page navigations. Wrapping `getItem`/`setItem` in `try/catch` prevents runtime errors in strict private browsing windows or sandboxed contexts where storage access is blocked.

### 29. Why does `@media print` force light theme even when the user is browsing in dark mode?
Printing dark backgrounds wastes toner/ink and hurts readability on paper. Inside `@media print`, we override `:root` and `[data-theme="dark"]` custom properties back to white surfaces and dark ink (`#111827`) so Resume, Bio-Data, and Confirmation sheets always print cleanly on A4 paper.

### 30. Why did you choose `Newsreader` and `Hanken Grotesk` for typography?
`Newsreader` (serif display) paired with `Hanken Grotesk` (clean humanist sans) gives a warm editorial startup feel while staying free and open-source on Google Fonts (avoiding proprietary fonts). Both load in a single `preconnect` + `display=swap` request with crisp system fallbacks (`Georgia, serif` and `system-ui, sans-serif`).
