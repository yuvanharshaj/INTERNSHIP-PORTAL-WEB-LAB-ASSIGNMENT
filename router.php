<?php
/**
 * router.php
 * Lightweight router for PHP's built-in development server (`php -S localhost:8000 router.php`).
 * Blocks direct access to /database, /includes, /uploads, /docs, /tools, and dotfiles,
 * and routes unknown URLs to the branded 404.php page.
 */

declare(strict_types=1);

$rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$uriPath = explode('?', $rawUri, 2)[0];
$uriPath = explode('#', $uriPath, 2)[0];
$decoded = str_replace('\\', '/', rawurldecode($uriPath));
$normalized = preg_replace('#/+#', '/', $decoded) ?? $decoded;

if (
    preg_match('#^/(database|includes|uploads|docs|tools|api|vendor|config)(/|$)#i', $normalized) === 1 ||
    preg_match('#(^|/)\.#', $normalized) === 1 ||
    preg_match('#\.(sqlite|sqlite3|db|sql|log|ini|env|yaml|yml|md|json|py|ps1)$#i', $normalized) === 1
) {
    http_response_code(403);
    header('X-Content-Type-Options: nosniff');
    exit('Forbidden');
}

if ($normalized === '/' || $normalized === '') {
    require __DIR__ . '/public/index.php';
    return true;
}

$fullPath = realpath(__DIR__ . $normalized);
$rootDir = realpath(__DIR__);

if ($fullPath !== false && $rootDir !== false && str_starts_with($fullPath, $rootDir . DIRECTORY_SEPARATOR)) {
    if (is_file($fullPath)) {
        return false;
    }
}

http_response_code(404);
require __DIR__ . '/public/404.php';
return true;
