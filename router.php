<?php
/**
 * router.php
 * Lightweight router for PHP's built-in development server (`php -S localhost:8000 router.php`).
 * Mirrors key Apache .htaccess rules locally:
 *   1. Blocks direct access to /database, /includes, /uploads, /docs, and dotfiles.
 *   2. Serves existing static files (CSS, JS, images).
 *   3. Renders custom 404.php for unknown URLs instead of PHP's plain default 404.
 */

declare(strict_types=1);

// Strip query string directly (avoids parse_url treating "//database/" as host="database", path="/")
$rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$uriPath = explode('?', $rawUri, 2)[0];
$uriPath = explode('#', $uriPath, 2)[0];
$decoded = str_replace('\\', '/', rawurldecode($uriPath));
// Collapse redundant slashes to prevent bypasses like //database/
$normalized = preg_replace('#/+#', '/', $decoded) ?? $decoded;

// Block sensitive directories, dotfiles, and sensitive extensions just like Apache .htaccess
if (
    preg_match('#^/(database|includes|uploads|docs)(/|$)#i', $normalized) === 1 ||
    preg_match('#(^|/)\.#', $normalized) === 1 ||
    preg_match('#\.(sqlite|sqlite3|db|env|yaml|yml|md)$#i', $normalized) === 1
) {
    http_response_code(403);
    exit('Forbidden');
}

// Route root URL to index.php
if ($normalized === '/' || $normalized === '') {
    require __DIR__ . '/index.php';
    return true;
}

$fullPath = realpath(__DIR__ . $normalized);
$rootDir = realpath(__DIR__);

// Ensure resolved path strictly stays inside project root (trailing separator prevents prefix collision!)
if ($fullPath !== false && $rootDir !== false && str_starts_with($fullPath, $rootDir . DIRECTORY_SEPARATOR)) {
    if (is_file($fullPath)) {
        // Let PHP's built-in server serve static assets and run valid PHP files
        return false;
    }
}

// Any unknown path falls through to our custom 404 page
http_response_code(404);
require __DIR__ . '/404.php';
return true;
