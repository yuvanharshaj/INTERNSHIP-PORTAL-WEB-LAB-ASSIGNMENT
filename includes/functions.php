<?php
/**
 * includes/functions.php
 * Central helper functions, shared option catalogs, CSRF tokens, escaping,
 * privacy headers, file signature checks, and token lookup helpers.
 */

declare(strict_types=1);

if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

// Application constants (shared with assets/js/validation.js)
define('APP_NAME', 'InternLaunch');
define('MAX_RESUME_BYTES', 2 * 1024 * 1024); // 2 MB
define('ALLOWED_RESUME_EXTENSIONS', ['pdf', 'doc', 'docx']);
define('MAX_PROJECTS', 5);
define('MIN_APPLICANT_AGE', 17);
define('MIN_PROJECT_DESC_LEN', 30);
define('MAX_PROJECT_DESC_LEN', 600);
define('MIN_MOTIVATION_LEN', 50);
define('MAX_MOTIVATION_LEN', 1000);

function is_vercel_env(): bool
{
    $v = getenv('VERCEL');
    return $v !== false && trim($v) !== '' && strtolower(trim($v)) !== '0';
}

function get_db_path(): string
{
    $envPath = getenv('DB_PATH');
    if ($envPath !== false && trim($envPath) !== '') {
        return trim($envPath);
    }
    if (is_vercel_env()) {
        return '/tmp/internlaunch.sqlite';
    }
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'internlaunch.sqlite';
}

function get_upload_dir(): string
{
    $envDir = getenv('UPLOAD_DIR');
    if ($envDir !== false && trim($envDir) !== '') {
        return rtrim(trim($envDir), "/\\");
    }
    if (is_vercel_env()) {
        return '/tmp/uploads';
    }
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
}

/**
 * Shared catalog of illustrative startup internship roles.
 * Used on index.php, apply.php, and process.php whitelist so they never drift apart.
 */
function get_internship_roles(): array
{
    return [
        [
            'title' => 'Backend Engineering Intern',
            'startup' => 'FinPulse Labs',
            'stipend' => '₹18,000 / mo',
            'duration' => '3–6 Months',
            'mode' => 'Hybrid · Bengaluru',
            'summary' => 'Build resilient REST APIs, design relational schemas, and optimize webhook pipelines.',
            'skills' => ['Node.js', 'SQL', 'REST APIs'],
            'openings' => 3,
        ],
        [
            'title' => 'AI / ML Engineering Intern',
            'startup' => 'Kova AI',
            'stipend' => '₹22,000 / mo',
            'duration' => '6 Months',
            'mode' => 'Remote',
            'summary' => 'Prototype lightweight NLP workflows, build retrieval pipelines, and evaluate model outputs.',
            'skills' => ['Python', 'LLMs', 'FastAPI'],
            'openings' => 2,
        ],
        [
            'title' => 'Full-Stack Web Intern',
            'startup' => 'ShipGrid',
            'stipend' => '₹15,000 / mo',
            'duration' => '3 Months',
            'mode' => 'Remote',
            'summary' => 'Ship customer dashboards, responsive forms, and API integrations for logistics teams.',
            'skills' => ['HTML5/CSS3', 'JavaScript', 'PHP'],
            'openings' => 4,
        ],
        [
            'title' => 'Cloud & DevOps Intern',
            'startup' => 'NimbusOps',
            'stipend' => '₹20,000 / mo',
            'duration' => '3–6 Months',
            'mode' => 'Hybrid · Bengaluru',
            'summary' => 'Containerize services with Docker, automate CI/CD checks, and monitor staging uptime.',
            'skills' => ['Docker', 'Linux', 'GitHub Actions'],
            'openings' => 2,
        ],
        [
            'title' => 'Data Analytics Intern',
            'startup' => 'CartMetric',
            'stipend' => '₹14,000 / mo',
            'duration' => '2–3 Months',
            'mode' => 'On-site · Bengaluru',
            'summary' => 'Turn product funnels and retention cohorts into clear SQL queries and weekly reports.',
            'skills' => ['SQL', 'Python', 'Data Viz'],
            'openings' => 3,
        ],
        [
            'title' => 'UI / UX Product Design Intern',
            'startup' => 'CareLoop',
            'stipend' => '₹12,000 / mo',
            'duration' => '2–3 Months',
            'mode' => 'Remote',
            'summary' => 'Craft accessible component systems, prototype onboarding flows, and run usability checks.',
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
        'Semester 1', 'Semester 2', 'Semester 3', 'Semester 4',
        'Semester 5', 'Semester 6', 'Semester 7', 'Semester 8',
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
 * Start a hardened PHP session.
 * Properly trusts Render's reverse-proxy X-Forwarded-Proto header (even when comma-separated).
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        $forwardedProto === 'https'
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,    // Blocks JavaScript document.cookie access
        'samesite' => 'Lax',   // Helps block cross-site POST forgery
        'secure' => $isHttps,  // Only enforce Secure cookie on real HTTPS
    ]);

    session_name('INTERNLAUNCH_SID');
    session_start();
}

/**
 * Escape untrusted text strictly at output time (prevents XSS without double-encoding in DB).
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function str_len(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function get_csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function rotate_csrf_token(): void
{
    start_secure_session();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function send_security_headers(bool $isPrivatePage = false): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header(
        "Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'unsafe-inline' https://code.jquery.com https://cdn.jsdelivr.net; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; "
        . "font-src 'self' https://fonts.gstatic.com data:; "
        . "img-src 'self' data:; "
        . "connect-src 'self'; "
        . "frame-ancestors 'self'; "
        . "base-uri 'self'; "
        . "form-action 'self'"
    );
    if (!$isPrivatePage) {
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

/**
 * Send no-index and no-store privacy headers on private token pages.
 */
function send_private_headers(): void
{
    if (!headers_sent()) {
        send_security_headers(true);
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Referrer-Policy: no-referrer');
    }
}

function is_valid_web_url(string $url): bool
{
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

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

function sanitize_display_filename(string $filename): string
{
    $base = basename(str_replace('\\', '/', $filename));
    $clean = preg_replace('/[^A-Za-z0-9._\- ]+/', '_', $base) ?? 'resume';
    $clean = trim($clean, ". \t\n\r\0\x0B");
    if ($clean === '') {
        return 'resume';
    }
    // Preserve file extension when truncating very long filenames so .pdf/.doc/.docx is never cut off
    $ext = pathinfo($clean, PATHINFO_EXTENSION);
    $stem = pathinfo($clean, PATHINFO_FILENAME);
    if ($ext !== '') {
        $maxStem = max(1, 140 - strlen($ext) - 1);
        $stem = function_exists('mb_substr') ? mb_substr($stem, 0, $maxStem, 'UTF-8') : substr($stem, 0, $maxStem);
        $stem = rtrim($stem, ". \t\n\r\0\x0B");
        return ($stem === '' ? 'resume' : $stem) . '.' . $ext;
    }
    return function_exists('mb_substr') ? mb_substr($clean, 0, 140, 'UTF-8') : substr($clean, 0, 140);
}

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

function format_ist_datetime(string $isoUtc): string
{
    try {
        $dt = new DateTimeImmutable($isoUtc, new DateTimeZone('UTC'));
        return $dt->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M Y, h:i A') . ' IST';
    } catch (Throwable $ex) {
        return $isoUtc;
    }
}

function is_valid_docx_archive(string $tmpPath): bool
{
    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($tmpPath) === true) {
            $ok = ($zip->locateName('[Content_Types].xml') !== false)
                && ($zip->locateName('word/document.xml') !== false);
            $zip->close();
            return $ok;
        }
        return false;
    }
    $handle = @fopen($tmpPath, 'rb');
    if ($handle === false) {
        return false;
    }
    $magic = fread($handle, 4);
    fclose($handle);
    return $magic === "PK\x03\x04";
}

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
        return str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");
    }
    if ($ext === 'docx') {
        return is_valid_docx_archive($tmpPath);
    }
    return false;
}

/**
 * Load one application and its projects using its unguessable 32-hex access_token.
 * Returns null if missing, malformed, or unknown (caller returns HTTP 404).
 */
function fetch_application_by_token(PDO $pdo, string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM applications WHERE access_token = :token LIMIT 1');
    $stmt->execute([':token' => $token]);
    $row = $stmt->fetch();
    if ($row === false) {
        return null;
    }

    $projStmt = $pdo->prepare('SELECT title, tech_stack, description, project_url FROM application_projects WHERE application_id = :app_id ORDER BY id ASC');
    $projStmt->execute([':app_id' => (int) $row['id']]);
    $row['projects'] = $projStmt->fetchAll();

    return $row;
}

function render_404_and_exit(): never
{
    http_response_code(404);
    require dirname(__DIR__) . '/404.php';
    exit;
}
