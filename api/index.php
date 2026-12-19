<?php
/**
 * api/index.php
 * Vercel serverless PHP front controller (used ONLY when deployed on Vercel).
 * Apache/Docker and local `php -S` continue serving root *.php files directly.
 */

declare(strict_types=1);

$root = dirname(__DIR__);

// On Vercel, only /tmp is writable at runtime (the deployment bundle is read-only).
// Default DB_PATH and UPLOAD_DIR to /tmp automatically if not overridden in Vercel UI.
if (getenv('VERCEL') !== false) {
    $envDb = getenv('DB_PATH');
    if ($envDb === false || trim($envDb) === '') {
        putenv('DB_PATH=/tmp/internlaunch.sqlite');
    }
    $envUpload = getenv('UPLOAD_DIR');
    if ($envUpload === false || trim($envUpload) === '') {
        putenv('UPLOAD_DIR=/tmp/uploads');
    }
}

// Parse & normalize request path safely (strips query/fragment, collapses slashes & backslashes)
$rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = explode('?', $rawUri, 2)[0];
$path = explode('#', $path, 2)[0];
$path = str_replace('\\', '/', rawurldecode($path));
$path = preg_replace('#/+#', '/', $path) ?? $path;

// Block direct requests to internal folders, dotfiles, and sensitive extensions
if (
    preg_match('#^/(database|includes|uploads|docs|api)(/|$)#i', $path) === 1 ||
    preg_match('#(^|/)\.#', $path) === 1 ||
    preg_match('#\.(sqlite|sqlite3|db|env|yaml|yml|md|json)$#i', $path) === 1
) {
    http_response_code(403);
    exit('Forbidden');
}

// Route root URL to index.php
if ($path === '/' || $path === '') {
    $path = '/index.php';
}

// Strict allowlist of public PHP endpoints (prevents arbitrary file inclusion)
$allowedRoutes = [
    '/index.php',
    '/resume.php',
    '/biodata.php',
    '/apply.php',
    '/process.php',
    '/confirmation.php',
    '/admin.php',
    '/download.php',
    '/404.php',
];

chdir($root);

if (in_array($path, $allowedRoutes, true) && is_file($root . $path)) {
    require $root . $path;
    exit;
}

// Fallback custom 404 page
http_response_code(404);
require $root . '/404.php';
