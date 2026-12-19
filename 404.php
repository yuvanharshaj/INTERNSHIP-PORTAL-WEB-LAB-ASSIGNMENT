<?php
/**
 * 404.php
 * Custom HTTP 404 error page sharing the portal header and footer.
 */

declare(strict_types=1);

http_response_code(404);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Page Not Found (404) – InternLaunch';
$pageDescription = 'The page you requested could not be found on InternLaunch.';
$activePage = '';

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="index.php">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">404 Not Found</span>
        </nav>
        <span class="eyebrow">Error 404 &middot; Route Not Found</span>
        <h1 class="page-title">Page Not Found</h1>
        <p class="page-subtitle">
            The address you opened doesn't match any page on InternLaunch.
        </p>
    </div>
</section>

<section class="error-page">
    <div class="container">
        <div class="error-code" aria-hidden="true">404</div>
        <h2>We couldn't find that page.</h2>
        <p>
            The link may be outdated, moved, or mistyped. Head back to the home page to browse active startup internships or jump straight into your application.
        </p>
        <div class="error-actions">
            <a href="index.php" class="btn btn-primary">Back to Home</a>
            <a href="apply.php" class="btn btn-secondary">Apply for Internship</a>
            <a href="resume.php" class="btn btn-outline-accent">View Resume</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
