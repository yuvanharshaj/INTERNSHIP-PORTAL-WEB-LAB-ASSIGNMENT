<?php
/**
 * tools/verify_setup.php
 * Automated CLI utility to verify that directories are writable,
 * required extensions are loaded, and the database schema is initialized.
 *
 * Usage: php tools/verify_setup.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    die("This tool can only be run from the command line.\n");
}

require_once dirname(__DIR__) . '/includes/db.php';

echo "\n--- InternLaunch Environment Setup Verification ---\n\n";

$checks = [
    'PHP Version (>= 8.1)' => PHP_VERSION_ID >= 80100,
    'Extension: pdo_sqlite' => extension_loaded('pdo_sqlite'),
    'Extension: fileinfo'   => extension_loaded('fileinfo'),
    'Extension: mbstring'   => extension_loaded('mbstring'),
    'Extension: session'    => extension_loaded('session'),
    'Extension: json'       => extension_loaded('json'),
];

$allOk = true;

foreach ($checks as $label => $pass) {
    echo sprintf("[%s] %s\n", $pass ? "OK" : "FAIL", $label);
    if (!$pass) $allOk = false;
}

$dirs = [
    'database' => dirname(get_db_path()),
    'uploads'  => get_upload_dir(),
];

echo "\n--- Directory Write Permissions ---\n\n";
foreach ($dirs as $label => $path) {
    $exists = is_dir($path);
    $writable = $exists ? is_writable($path) : is_writable(dirname($path));
    echo sprintf("[%s] %s (%s)\n", $writable ? "OK" : "FAIL", $label, $path);
    if (!$writable) $allOk = false;
}

echo "\n--- Database Schema Verification ---\n\n";
try {
    $pdo = get_db();
    $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
    $required = ['applications', 'application_projects'];
    foreach ($required as $t) {
        $found = in_array($t, $tables, true);
        echo sprintf("[%s] Table: %s\n", $found ? "OK" : "FAIL", $t);
        if (!$found) $allOk = false;
    }
} catch (Exception $e) {
    echo "[FAIL] Could not connect to database: " . $e->getMessage() . "\n";
    $allOk = false;
}

echo "\n";
if ($allOk) {
    echo "SUCCESS: Environment is correctly configured for InternLaunch.\n";
    exit(0);
} else {
    echo "ERROR: One or more environment checks failed. Please fix before running.\n";
    exit(1);
}
