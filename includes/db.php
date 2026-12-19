<?php
/**
 * includes/db.php
 * Zero-configuration SQLite connection via PDO.
 * Automatically creates database/, uploads/, defensive .htaccess guards, tables,
 * and safely migrates older databases by adding access_token if missing.
 */

declare(strict_types=1);

if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

require_once __DIR__ . '/functions.php';

function ensure_upload_directory(): string
{
    $uploadDir = get_upload_dir();
    if (!is_dir($uploadDir)) {
        if (!@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Unable to create uploads directory.');
        }
    }

    $htaccessPath = $uploadDir . DIRECTORY_SEPARATOR . '.htaccess';
    if (!file_exists($htaccessPath)) {
        $htaccessContent = <<<HTACCESS
# Deny direct script execution and directory listing in uploads/
Options -Indexes -ExecCGI
<FilesMatch "\.(?i:php|phtml|php3|php4|php5|php7|php8|phar|pl|py|cgi|sh|exe|js|html|htm|svg)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Deny from all
    </IfModule>
</FilesMatch>
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order allow,deny
    Deny from all
</IfModule>
HTACCESS;
        @file_put_contents($htaccessPath, $htaccessContent . "\n");
    }

    $indexGuard = $uploadDir . DIRECTORY_SEPARATOR . 'index.php';
    if (!file_exists($indexGuard)) {
        @file_put_contents($indexGuard, "<?php\nhttp_response_code(403);\nexit('Forbidden');\n");
    }

    return $uploadDir;
}

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    ensure_upload_directory();

    $dbPath = get_db_path();
    $dbDir = dirname($dbPath);
    if (!is_dir($dbDir)) {
        if (!@mkdir($dbDir, 0755, true) && !is_dir($dbDir)) {
            throw new RuntimeException('Unable to create database directory.');
        }
    }

    $dbHtaccess = $dbDir . DIRECTORY_SEPARATOR . '.htaccess';
    if (!file_exists($dbHtaccess)) {
        @file_put_contents($dbHtaccess, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec('PRAGMA busy_timeout = 5000;');
    $pdo->exec('PRAGMA foreign_keys = ON;');
    try {
        // WAL improves concurrent read/write throughput on local & single-container Render disks
        $pdo->exec('PRAGMA journal_mode = WAL;');
    } catch (Throwable $ex) {
        // Fallback silently to default rollback journal if filesystem disallows WAL shm files
    }

    initialize_schema($pdo);

    return $pdo;
}

function initialize_schema(PDO $pdo): void
{
    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS applications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    application_code TEXT UNIQUE,
    access_token TEXT UNIQUE,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL,
    phone TEXT NOT NULL,
    dob TEXT NOT NULL,
    gender TEXT NOT NULL,
    city TEXT NOT NULL,
    linkedin_url TEXT DEFAULT '',
    github_url TEXT DEFAULT '',
    degree TEXT NOT NULL,
    college TEXT NOT NULL,
    branch TEXT NOT NULL,
    year_semester TEXT NOT NULL,
    score_type TEXT NOT NULL,
    score_value REAL NOT NULL,
    twelfth_percent REAL NOT NULL,
    tenth_percent REAL NOT NULL,
    interests_json TEXT NOT NULL,
    preferred_role TEXT NOT NULL,
    preferred_duration TEXT NOT NULL,
    preferred_mode TEXT NOT NULL,
    skills_tags TEXT NOT NULL,
    motivation TEXT NOT NULL,
    resume_original_name TEXT NOT NULL,
    resume_stored_name TEXT NOT NULL,
    resume_mime TEXT NOT NULL,
    resume_size INTEGER NOT NULL,
    declaration_accepted INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS application_projects (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    application_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    tech_stack TEXT NOT NULL,
    description TEXT NOT NULL,
    project_url TEXT DEFAULT '',
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_applications_created_at ON applications(created_at);
CREATE INDEX IF NOT EXISTS idx_applications_role ON applications(preferred_role);
CREATE INDEX IF NOT EXISTS idx_projects_application_id ON application_projects(application_id);
SQL);

    // Safe migration: if an older SQLite DB exists without access_token, add & backfill it
    $cols = $pdo->query('PRAGMA table_info(applications)')->fetchAll();
    $colNames = array_column($cols, 'name');
    if (!in_array('access_token', $colNames, true)) {
        $pdo->exec('ALTER TABLE applications ADD COLUMN access_token TEXT;');
    }
    $missing = $pdo->query("SELECT id FROM applications WHERE access_token IS NULL OR access_token = ''")->fetchAll();
    if (!empty($missing)) {
        $upd = $pdo->prepare('UPDATE applications SET access_token = :tok WHERE id = :id');
        foreach ($missing as $row) {
            $upd->execute([
                ':tok' => bin2hex(random_bytes(16)),
                ':id' => (int) $row['id'],
            ]);
        }
    }
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_applications_access_token ON applications(access_token);');
}
