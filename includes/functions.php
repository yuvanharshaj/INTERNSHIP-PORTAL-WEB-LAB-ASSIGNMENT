<?php
/**
 * includes/functions.php
 * Central helper functions, whitelists, CSRF protection, and server-side validation rules.
 * Keeping these in one file avoids duplicating logic across pages and makes the code easy
 * to audit and explain during viva.
 */

declare(strict_types=1);

// Prevent direct HTTP access to this include file if requested directly
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

// Application constants
define('APP_NAME', 'InternLaunch');
define('APP_TAGLINE', 'Launch Your Career at High-Growth Startups');
define('MAX_RESUME_BYTES', 2 * 1024 * 1024); // 2 MB limit
define('ALLOWED_RESUME_EXTENSIONS', ['pdf', 'doc', 'docx']);
define('MAX_PROJECTS', 5);
define('MIN_MOTIVATION_LEN', 50);
define('MAX_MOTIVATION_LEN', 1000);
define('MIN_PROJECT_DESC_LEN', 30);
define('MAX_PROJECT_DESC_LEN', 600);
define('MIN_APPLICANT_AGE', 17);

/**
 * Resolve writable storage directories.
 * Environment variables allow cloud platforms (like Render) to override paths cleanly.
 */
function get_db_path(): string
{
    $envPath = getenv('DB_PATH');
    if ($envPath !== false && trim($envPath) !== '') {
        return trim($envPath);
    }
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'internlaunch.sqlite';
}

function get_upload_dir(): string
{
    $envDir = getenv('UPLOAD_DIR');
    if ($envDir !== false && trim($envDir) !== '') {
        return rtrim(trim($envDir), "/\\");
    }
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
}

/**
 * Catalog of open startup internship roles.
 * Shared between index.php (role cards), apply.php (dropdown), process.php (whitelist),
 * and admin.php (filter dropdown) so they never go out of sync.
 */
function get_internship_roles(): array
{
    return [
        [
            'slug' => 'backend-engineering',
            'title' => 'Backend Engineering Intern',
            'startup' => 'FinPulse Labs',
            'domain' => 'Backend Engineering',
            'stipend' => '₹18,000 / mo',
            'duration' => '3–6 Months',
            'mode' => 'Hybrid · Bengaluru',
            'summary' => 'Build resilient REST APIs, design relational schemas, and optimize webhook pipelines serving real-time payments.',
            'skills' => ['Node.js', 'SQL', 'REST APIs'],
            'openings' => 3,
        ],
        [
            'slug' => 'ai-ml-engineering',
            'title' => 'AI / ML Engineering Intern',
            'startup' => 'Kova AI',
            'domain' => 'AI / ML',
            'stipend' => '₹22,000 / mo',
            'duration' => '6 Months',
            'mode' => 'Remote',
            'summary' => 'Fine-tune lightweight NLP workflows, build retrieval pipelines, and evaluate model outputs against real product metrics.',
            'skills' => ['Python', 'LLMs', 'FastAPI'],
            'openings' => 2,
        ],
        [
            'slug' => 'full-stack-web',
            'title' => 'Full-Stack Web Intern',
            'startup' => 'ShipGrid',
            'domain' => 'Web Development',
            'stipend' => '₹15,000 / mo',
            'duration' => '3 Months',
            'mode' => 'Remote',
            'summary' => 'Ship customer-facing dashboards, responsive forms, and API integrations for a fast-moving logistics SaaS platform.',
            'skills' => ['HTML5/CSS3', 'JavaScript', 'PHP/Node.js'],
            'openings' => 4,
        ],
        [
            'slug' => 'cloud-devops',
            'title' => 'Cloud & DevOps Intern',
            'startup' => 'NimbusOps',
            'domain' => 'Cloud & DevOps',
            'stipend' => '₹20,000 / mo',
            'duration' => '3–6 Months',
            'mode' => 'Hybrid · Bengaluru',
            'summary' => 'Containerize microservices with Docker, automate CI/CD checks, and monitor uptime across staging and production clusters.',
            'skills' => ['Docker', 'Linux', 'GitHub Actions'],
            'openings' => 2,
        ],
        [
            'slug' => 'data-analytics',
            'title' => 'Data Analytics Intern',
            'startup' => 'CartMetric',
            'domain' => 'Data Science & Analytics',
            'stipend' => '₹14,000 / mo',
            'duration' => '2–3 Months',
            'mode' => 'On-site · Bengaluru',
            'summary' => 'Turn checkout funnels and retention cohorts into actionable SQL queries and weekly founder-ready reports.',
            'skills' => ['SQL', 'Python', 'Data Viz'],
            'openings' => 3,
        ],
        [
            'slug' => 'ui-ux-design',
            'title' => 'UI / UX Product Design Intern',
            'startup' => 'CareLoop',
            'domain' => 'UI/UX Design',
            'stipend' => '₹12,000 / mo',
            'duration' => '2–3 Months',
            'mode' => 'Remote',
            'summary' => 'Craft accessible component systems, prototype mobile onboarding flows, and run quick usability checks with real users.',
            'skills' => ['Figma', 'Prototyping', 'Accessibility'],
            'openings' => 2,
        ],
    ];
}

function get_role_titles(): array
{
    return array_column(get_internship_roles(), 'title');
}

function get_technical_interests(): array
{
    return [
        'Web Development',
        'AI / ML',
        'Backend Engineering',
        'Cloud & DevOps',
        'Mobile Development',
        'Data Science & Analytics',
        'Cybersecurity',
        'UI/UX Design',
    ];
}

function get_gender_options(): array
{
    return ['Male', 'Female', 'Non-binary', 'Prefer not to say'];
}

function get_degree_options(): array
{
    return ['B.E. / B.Tech', 'BCA', 'B.Sc (CS / IT)', 'MCA', 'M.Tech', 'Other'];
}

function get_semester_options(): array
{
    return [
        'Semester 1',
        'Semester 2',
        'Semester 3',
        'Semester 4',
        'Semester 5',
        'Semester 6',
        'Semester 7',
        'Semester 8',
        'Recent Graduate',
    ];
}

function get_duration_options(): array
{
    return ['2 Months', '3 Months', '6 Months'];
}

function get_mode_options(): array
{
    return ['Remote', 'Hybrid', 'On-site'];
}

/**
 * Start a PHP session with safe cookie attributes.
 * Works both on local HTTP (php -S) and on HTTPS behind Render's reverse proxy.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,     // Blocks JavaScript document.cookie access (mitigates XSS cookie theft)
        'samesite' => 'Lax',    // Helps prevent cross-site request forgery
        'secure' => $isHttps,   // Only require HTTPS flag when actually served over HTTPS
    ]);

    session_name('INTERNLAUNCH_SID');
    session_start();
}

/**
 * Escape text safely before printing into HTML to prevent Cross-Site Scripting (XSS).
 * We store raw trimmed values in SQLite and escape ONLY on output so characters like "&"
 * are never double-encoded as "&amp;amp;".
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Safe string length helper that works even if mbstring extension is disabled.
 */
function str_len(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    return strlen($value);
}

/**
 * Generate or return the current session's CSRF token.
 */
function get_csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token using constant-time comparison (prevents timing attacks).
 */
function verify_csrf_token(?string $token): bool
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Rotate CSRF token after sensitive state changes (form submission, login, logout).
 */
function rotate_csrf_token(): void
{
    start_secure_session();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Check whether the current session is authenticated as admin.
 */
function is_admin_logged_in(): bool
{
    start_secure_session();
    return !empty($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

/**
 * Check if a given URL is strictly http:// or https:// and syntactically valid.
 */
function is_valid_web_url(string $url): bool
{
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

/**
 * Calculate exact completed age in years from a YYYY-MM-DD date string.
 * Returns null if the date format is invalid or represents a future date.
 */
function calculate_age(string $dobString): ?int
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dobString);
    if ($date === false || $date->format('Y-m-d') !== $dobString) {
        return null;
    }

    $today = new DateTimeImmutable('today');
    if ($date > $today) {
        return null;
    }

    return $date->diff($today)->y;
}

/**
 * Clean a user-provided filename purely for safe display on screen / Content-Disposition.
 * Never used as the on-disk filename (disk always uses a random hex name).
 */
function sanitize_display_filename(string $filename): string
{
    $base = basename($filename);
    // Replace control characters, quotes, and risky path characters
    $clean = preg_replace('/[^A-Za-z0-9._\- ]+/', '_', $base) ?? 'resume';
    $clean = trim($clean, ". \t\n\r\0\x0B");
    if ($clean === '') {
        return 'resume';
    }
    return substr($clean, 0, 140);
}

/**
 * Format byte sizes nicely (e.g., "428.4 KB", "1.35 MB").
 */
function format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes / (1024 * 1024), 2) . ' MB';
}

/**
 * Format a stored UTC ISO timestamp into India Standard Time (Asia/Kolkata).
 */
function format_ist_datetime(string $isoUtc): string
{
    try {
        $dt = new DateTimeImmutable($isoUtc, new DateTimeZone('UTC'));
        $ist = $dt->setTimezone(new DateTimeZone('Asia/Kolkata'));
        return $ist->format('d M Y, h:i A') . ' IST';
    } catch (Throwable $ex) {
        return $isoUtc;
    }
}

/**
 * Ensure the uploaded DOCX file really looks like a Word OOXML ZIP package
 * when finfo reports application/zip or application/octet-stream.
 */
function is_valid_docx_archive(string $tmpPath): bool
{
    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($tmpPath) === true) {
            $hasContentTypes = ($zip->locateName('[Content_Types].xml') !== false);
            $hasWordDoc = ($zip->locateName('word/document.xml') !== false);
            $zip->close();
            return $hasContentTypes && $hasWordDoc;
        }
        return false;
    }

    // Fallback check when ext-zip is not enabled: verify PK ZIP magic header bytes
    $handle = @fopen($tmpPath, 'rb');
    if ($handle === false) {
        return false;
    }
    $magic = fread($handle, 4);
    fclose($handle);
    return $magic === "PK\x03\x04";
}

/**
 * Basic magic-byte check for PDF and legacy DOC files in case fileinfo is unavailable.
 */
function has_valid_file_signature(string $tmpPath, string $ext): bool
{
    $handle = @fopen($tmpPath, 'rb');
    if ($handle === false) {
        return false;
    }
    $head = fread($handle, 8);
    fclose($handle);

    if ($ext === 'pdf') {
        return str_starts_with($head, '%PDF-');
    }
    if ($ext === 'doc') {
        // OLE Compound File Binary Format signature used by Word .doc
        return str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");
    }
    if ($ext === 'docx') {
        return is_valid_docx_archive($tmpPath);
    }
    return false;
}
