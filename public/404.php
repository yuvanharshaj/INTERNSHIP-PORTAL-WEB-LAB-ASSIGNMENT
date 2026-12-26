<?php
/**
 * 404.php
 * Branded HTTP 404 page shown for missing routes or invalid private tokens.
 */

declare(strict_types=1);

http_response_code(404);
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Page Not Found (404) – InternLaunch';
$pageDescription = 'The page or private token link you requested could not be found.';
$activePage = '';

require __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="/public/index.php">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">404 Not Found</span>
        </nav>
        <span class="eyebrow">Error 404 &middot; Route Not Found</span>
        <h1 class="page-title">Page Not Found</h1>
        <p class="page-subtitle">The page or private token link you opened does not exist.</p>
    </div>
</section>

<section class="error-page">
    <div class="container">
        <div class="error-code" aria-hidden="true">404</div>
        <h2>We couldn't find that page.</h2>
        <p>The link may be mistyped or expired. Head back to the home page to browse roles or start a new application.</p>
        <div class="error-actions">
            <a href="/public/index.php" class="btn btn-primary">Back to Home</a>
            <a href="/public/apply.php" class="btn btn-secondary">Apply Now</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
