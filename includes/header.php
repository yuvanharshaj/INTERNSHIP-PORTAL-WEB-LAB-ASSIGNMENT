<?php
/**
 * includes/header.php
 * Shared HTML5 <head>, inline pre-paint theme + .js script, Google Fonts,
 * and simplified navbar containing ONLY Home, Apply Now, and the theme toggle.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? APP_NAME . ' – Online Startup Internship Application Portal';
$pageDescription = $pageDescription ?? 'Apply to startup internships in 4 simple steps and generate your private printable Resume & Bio-Data.';
$activePage = $activePage ?? '';
$bodyClass = $bodyClass ?? '';
$isPrivatePage = $isPrivatePage ?? false;

$navItems = [
    ['id' => 'home', 'label' => 'Home', 'href' => '/index.php'],
    ['id' => 'apply', 'label' => 'Apply Now', 'href' => '/apply.php', 'cta' => true],
];

send_security_headers((bool) $isPrivatePage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#FAF9F5" id="metaThemeColor">
    <link rel="manifest" href="/public/manifest.json">
    <?php if ($isPrivatePage): ?>
        <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>

    <!--
        Inline pre-paint script:
        1. Adds class "js" on <html> so wizard step hiding & Submit disabling apply
           ONLY when JavaScript is actually running (inputs stay typeable if JS fails!).
        2. Sets data-theme before first paint to prevent a white flash in dark mode.
    -->
    <script>
        (function () {
            document.documentElement.classList.add('js');
            var savedTheme = null;
            try {
                savedTheme = window.localStorage.getItem('internlaunch-theme');
            } catch (err) {
                savedTheme = null;
            }
            var resolved = (savedTheme === 'dark' || savedTheme === 'light')
                ? savedTheme
                : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', resolved);
            var meta = document.getElementById('metaThemeColor');
            if (meta) {
                meta.setAttribute('content', resolved === 'dark' ? '#1F1E1D' : '#FAF9F5');
            }
        })();
    </script>

    <!-- Inline SVG favicon avoids extra /favicon.ico 404s on any route -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%23D97757'/%3E%3Cpath d='M9 21.2L15.5 8.8L22 21.2H18.4L15.5 15.1L12.6 21.2H9Z' fill='%23FFFFFF'/%3E%3Ccircle cx='22.6' cy='11.2' r='2.2' fill='%231F1E1D'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&family=Newsreader:ital,opsz,wght@0,6..72,500;0,6..72,600;0,6..72,700;1,6..72,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.css">
    <link rel="stylesheet" href="/public/assets/css/style.css">
</head>
<body class="<?= e($bodyClass) ?>">
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <?php if (is_vercel_env()): ?>
        <div class="vercel-demo-banner no-print" role="status">
            <div class="container">Demo deployment: submitted data is temporary and stored only in ephemeral instance memory.</div>
        </div>
    <?php endif; ?>

    <header class="site-header no-print">
        <div class="container nav-container">
            <a class="brand" href="/public/index.php" aria-label="InternLaunch home">
                <svg class="brand-mark" width="32" height="32" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <rect class="brand-mark-bg" width="32" height="32" rx="9"/>
                    <path class="brand-mark-glyph" d="M9 21.2L15.5 8.8L22 21.2H18.4L15.5 15.1L12.6 21.2H9Z"/>
                    <circle class="brand-mark-dot" cx="22.6" cy="11.2" r="2.2"/>
                </svg>
                <span class="brand-text">Intern<span class="brand-accent">Launch</span></span>
            </a>

            <div class="nav-mobile-actions">
                <button
                    type="button"
                    class="theme-toggle theme-toggle-compact"
                    data-theme-toggle
                    aria-label="Switch to dark mode"
                    aria-pressed="false"
                    title="Toggle light / dark theme"
                >
                    <svg class="theme-icon icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                    </svg>
                    <svg class="theme-icon icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                </button>

                <button
                    type="button"
                    class="nav-toggle"
                    id="navToggle"
                    aria-label="Toggle navigation menu"
                    aria-expanded="false"
                    aria-controls="primaryNav"
                >
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                </button>
            </div>

            <nav class="site-nav" id="primaryNav" aria-label="Primary navigation">
                <ul class="nav-list">
                    <?php foreach ($navItems as $item): ?>
                        <?php $isActive = ($activePage === $item['id']); ?>
                        <li>
                            <a
                                href="<?= e($item['href']) ?>"
                                class="nav-link<?= $isActive ? ' active' : '' ?><?= !empty($item['cta']) ? ' nav-cta' : '' ?>"
                                <?= $isActive ? 'aria-current="page"' : '' ?>
                            >
                                <?= e($item['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <li class="nav-theme-item">
                        <button
                            type="button"
                            class="theme-toggle"
                            data-theme-toggle
                            aria-label="Switch to dark mode"
                            aria-pressed="false"
                            title="Toggle light / dark theme"
                        >
                            <svg class="theme-icon icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="4"/>
                                <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                            </svg>
                            <svg class="theme-icon icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                            </svg>
                            <span class="theme-toggle-text" data-theme-label>Dark mode</span>
                        </button>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="main-content" class="site-main">
