<?php
/**
 * includes/footer.php
 * Shared pre-footer CTA band, 4-column footer grid, bottom bar with back-to-top button,
 * and script loader (jQuery CDN + local fallback + app.js + optional validation.js).
 */

declare(strict_types=1);

$loadValidationScript = $loadValidationScript ?? false;
$currentYear = date('Y');
$activePage = $activePage ?? '';
$hideFooterCta = $hideFooterCta ?? in_array($activePage, ['apply', 'confirmation'], true);
$footerRoles = array_slice(get_internship_roles(), 0, 4);
$techStackChips = ['HTML5', 'CSS3', 'JavaScript', 'jQuery', 'PHP 8', 'SQLite', 'Docker'];
?>
    </main>

    <?php if (!$hideFooterCta): ?>
        <section class="footer-cta-band no-print" aria-label="Application call to action">
            <div class="container">
                <div class="footer-cta-card">
                    <div class="footer-cta-copy">
                        <span class="eyebrow eyebrow-on-cta">Cohort 2026–2027</span>
                        <h2 class="footer-cta-title">Ready to launch your career?</h2>
                        <p class="footer-cta-subtitle">
                            Share your projects, pick your engineering track, and submit a complete startup internship application in four simple steps.
                        </p>
                    </div>
                    <div class="footer-cta-actions">
                        <a href="apply.php" class="btn btn-primary btn-lg">
                            Start Your Application
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14"/>
                                <path d="m12 5 7 7-7 7"/>
                            </svg>
                        </a>
                        <a href="index.php#roles" class="btn btn-secondary btn-lg">Browse Roles</a>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <footer class="site-footer no-print">
        <div class="container footer-grid">
            <!-- Column 1: Brand, mission & social placeholders -->
            <div class="footer-brand-col">
                <a class="brand brand-footer" href="index.php">
                    <svg class="brand-mark" width="28" height="28" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <rect class="brand-mark-bg" width="32" height="32" rx="9"/>
                        <path class="brand-mark-glyph" d="M9 21.2L15.5 8.8L22 21.2H18.4L15.5 15.1L12.6 21.2H9Z"/>
                        <circle class="brand-mark-dot" cx="22.6" cy="11.2" r="2.2"/>
                    </svg>
                    <span class="brand-text">Intern<span class="brand-accent">Launch</span></span>
                </a>
                <p class="footer-summary">
                    Connecting engineering students with vetted early-stage startups for hands-on, mentor-led internships across software, AI, cloud, data, and design.
                </p>
                <div class="footer-socials" aria-label="Social profiles (placeholder links)">
                    <a href="#" class="social-btn" aria-label="GitHub profile (placeholder)" title="GitHub (placeholder)">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.55 0-.27-.01-1.17-.02-2.13-3.2.7-3.88-1.36-3.88-1.36-.52-1.33-1.28-1.69-1.28-1.69-1.05-.72.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.76 2.7 1.25 3.36.96.1-.75.4-1.25.73-1.54-2.55-.29-5.24-1.28-5.24-5.68 0-1.26.45-2.28 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11.1 11.1 0 0 1 5.79 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.81 1.19 1.83 1.19 3.09 0 4.41-2.69 5.39-5.26 5.67.41.36.78 1.06.78 2.13 0 1.54-.01 2.78-.01 3.16 0 .31.21.67.8.55A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5Z"/>
                        </svg>
                    </a>
                    <a href="#" class="social-btn" aria-label="LinkedIn profile (placeholder)" title="LinkedIn (placeholder)">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5ZM3 9h4v12H3V9Zm7 0h3.8v1.64h.05c.53-1 1.83-2.06 3.77-2.06 4.03 0 4.78 2.65 4.78 6.1V21h-4v-5.6c0-1.34-.02-3.06-1.87-3.06-1.87 0-2.16 1.46-2.16 2.96V21h-4V9Z"/>
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Column 2: Portal links -->
            <div>
                <h2 class="footer-heading">Portal</h2>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="index.php#roles">Open Roles</a></li>
                    <li><a href="apply.php">Apply Now</a></li>
                    <li><a href="resume.php">Resume</a></li>
                    <li><a href="biodata.php">Bio-Data</a></li>
                </ul>
            </div>

            <!-- Column 3: Popular internship roles -->
            <div>
                <h2 class="footer-heading">Popular Roles</h2>
                <ul class="footer-links">
                    <?php foreach ($footerRoles as $fRole): ?>
                        <li>
                            <a href="apply.php?role=<?= e(urlencode($fRole['title'])) ?>">
                                <?= e($fRole['title']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Column 4: Course project card -->
            <div class="footer-project-card">
                <h2 class="footer-heading">Course Project</h2>
                <ul class="footer-meta">
                    <li><strong>Web Technology Lab</strong> (24CSL54)</li>
                    <li><strong>Yuvan Harshaj</strong> &middot; <code>1EP24CS181</code></li>
                    <li>EPCET, Bengaluru (VTU) &middot; Sem V, Sec C</li>
                    <li>Faculty: Mrs. Rashmi T V</li>
                </ul>
                <div class="footer-built-with">
                    <span class="footer-built-label">Built with</span>
                    <ul class="chip-list footer-tech-chips" aria-label="Technologies used">
                        <?php foreach ($techStackChips as $tech): ?>
                            <li class="chip chip-xs"><?= e($tech) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="container footer-bottom-inner">
                <p>&copy; <?= e($currentYear) ?> InternLaunch &middot; Academic Year 2026–2027</p>
                <div class="footer-bottom-right">
                    <a href="admin.php" class="footer-admin-link">Admin Console</a>
                    <button type="button" class="back-to-top-btn" id="backToTopBtn" aria-label="Back to top" hidden>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m18 15-6-6-6 6"/>
                        </svg>
                        <span>Back to top</span>
                    </button>
                </div>
            </div>
        </div>
    </footer>

    <!-- jQuery 3.7.1 loaded via official CDN, with automatic local fallback if CDN is unreachable -->
    <script
        src="https://code.jquery.com/jquery-3.7.1.min.js"
        integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo="
        crossorigin="anonymous"
    ></script>
    <script>
        if (typeof window.jQuery === 'undefined') {
            document.write('<script src="assets/js/jquery.min.js"><\/script>');
        }
    </script>
    <script src="assets/js/app.js"></script>
    <!-- Lenis smooth scroll + GSAP ScrollTrigger motion layer (progressive enhancement) -->
    <script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js"></script>
    <script src="assets/js/motion.js"></script>
    <?php if ($loadValidationScript): ?>
        <script src="assets/js/validation.js"></script>
    <?php endif; ?>
</body>
</html>
