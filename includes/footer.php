<?php
/**
 * includes/footer.php
 * Simplified footer containing ONLY Home & Apply Now navigation links and
 * academic project metadata (no personal phone/email/address, no admin link).
 * Loads jQuery (CDN + local fallback), app.js, Lenis/GSAP, and optional validation.js.
 */

declare(strict_types=1);

$loadValidationScript = $loadValidationScript ?? false;
$currentYear = date('Y');
$activePage = $activePage ?? '';
$hideFooterCta = $hideFooterCta ?? in_array($activePage, ['apply'], true);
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
                            Complete the 4-step application once to receive your private confirmation, Resume, and Bio-Data pages.
                        </p>
                    </div>
                    <div class="footer-cta-actions">
                        <a href="/public/apply.php" class="btn btn-primary btn-lg">
                            Apply Now
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14"/>
                                <path d="m12 5 7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <footer class="site-footer no-print">
        <div class="container footer-grid footer-grid-simple">
            <div class="footer-brand-col">
                <a class="brand brand-footer" href="/public/index.php">
                    <svg class="brand-mark" width="28" height="28" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <rect class="brand-mark-bg" width="32" height="32" rx="9"/>
                        <path class="brand-mark-glyph" d="M9 21.2L15.5 8.8L22 21.2H18.4L15.5 15.1L12.6 21.2H9Z"/>
                        <circle class="brand-mark-dot" cx="22.6" cy="11.2" r="2.2"/>
                    </svg>
                    <span class="brand-text">Intern<span class="brand-accent">Launch</span></span>
                </a>
                <p class="footer-summary">
                    A simple startup internship application portal built with dual-layer validation, secure resume uploads, and private token-protected output pages.
                </p>
            </div>

            <div>
                <h2 class="footer-heading">Navigation</h2>
                <ul class="footer-links">
                    <li><a href="/public/index.php">Home</a></li>
                    <li><a href="/public/apply.php">Apply Now</a></li>
                </ul>
            </div>

            <!-- Academic footer shows ONLY name, USN, college, subject & faculty -->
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

    <!-- jQuery 3.7.1 via CDN with automatic local fallback if CDN is unreachable -->
    <script
        src="https://code.jquery.com/jquery-3.7.1.min.js"
        integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo="
        crossorigin="anonymous"
    ></script>
    <script>
        if (typeof window.jQuery === 'undefined') {
            document.write('<script src="/public/assets/js/jquery.min.js"><\/script>');
        }
    </script>
    <script src="/public/assets/js/app.js"></script>
    <!-- Lenis smooth scroll + GSAP ScrollTrigger motion layer (progressive enhancement) -->
    <script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js"></script>
    <script src="/public/assets/js/motion.js"></script>
    <?php if ($loadValidationScript): ?>
        <script src="/public/assets/js/validation.js"></script>
    <?php endif; ?>
</body>
</html>
