<?php
/**
 * health.php
 * Lightweight JSON diagnostics endpoint (no secrets, no DB contents).
 * Useful after deploying to Render or Vercel to confirm required PHP extensions
 * and see whether storage is temporary (/tmp) or container/local disk.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

send_security_headers(true);
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, max-age=0');

$isVercel = is_vercel_env();
$isRender = getenv('RENDER') !== false && getenv('RENDER') !== '';
$dbPath = get_db_path();
$uploadDir = get_upload_dir();
$dbDir = dirname($dbPath);

$extensions = [
    'pdo_sqlite' => extension_loaded('pdo_sqlite'),
    'fileinfo' => extension_loaded('fileinfo'),
    'mbstring' => extension_loaded('mbstring'),
    'zip' => extension_loaded('zip'),
    'session' => extension_loaded('session'),
];

$coreOk = $extensions['pdo_sqlite'] && $extensions['fileinfo'] && $extensions['mbstring'] && $extensions['session'];

$storageType = $isVercel ? 'temporary' : ($isRender ? 'ephemeral_container' : 'local_disk');

echo json_encode([
    'status' => $coreOk ? 'ok' : 'degraded',
    'php_version' => PHP_VERSION,
    'storage' => $storageType,
    'storage_warning' => $isVercel
        ? 'Vercel /tmp is temporary and not shared across serverless instances.'
        : ($isRender ? 'Render free-tier disk resets on service restart.' : 'Local disk storage.'),
    'paths' => [
        'db_path' => $dbPath,
        'upload_dir' => $uploadDir,
    ],
    'writable' => [
        'db_dir' => is_dir($dbDir) ? is_writable($dbDir) : is_writable(dirname($dbDir)),
        'upload_dir' => is_dir($uploadDir) ? is_writable($uploadDir) : is_writable(dirname($uploadDir)),
    ],
    'extensions' => $extensions,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
