<?php
/**
 * download.php
 * Authenticated resume download proxy.
 * Serves files from uploads/ only to logged-in administrators, preventing direct
 * public browsing and blocking path traversal attacks via basename() + realpath().
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
start_secure_session();

if (!is_admin_logged_in()) {
    http_response_code(403);
    exit('Forbidden: administrator sign-in required.');
}

$code = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
if ($code === '') {
    http_response_code(400);
    exit('Missing application ID.');
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT resume_original_name, resume_stored_name, resume_mime FROM applications WHERE application_code = :code LIMIT 1');
$stmt->execute([':code' => $code]);
$row = $stmt->fetch();

if ($row === false) {
    http_response_code(404);
    exit('Application not found.');
}

$uploadDir = realpath(get_upload_dir());
$safeStoredName = basename((string) $row['resume_stored_name']);
if ($uploadDir === false || $safeStoredName === '') {
    http_response_code(404);
    exit('Resume file unavailable.');
}

$filePath = realpath($uploadDir . DIRECTORY_SEPARATOR . $safeStoredName);

// Ensure resolved path strictly resides inside uploads/ (path traversal protection)
if ($filePath === false || !str_starts_with($filePath, $uploadDir . DIRECTORY_SEPARATOR) || !is_file($filePath)) {
    http_response_code(404);
    exit('Resume file not found on server (note: Render free-tier storage resets on redeploy).');
}

$downloadName = sanitize_display_filename((string) $row['resume_original_name']);
$mimeType = (string) $row['resume_mime'];
if ($mimeType === '') {
    $mimeType = 'application/octet-stream';
}

header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($filePath));

readfile($filePath);
exit;
