<?php
/**
 * index.php
 * Component 1: Home Page
 * Features a high-impact editorial startup hero with CSS-only layered application preview,
 * open internship roles grid, and 4-step workflow overview.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'InternLaunch – Online Startup Internship Application Portal';
$pageDescription = 'Discover hands-on engineering, AI/ML, cloud, data, and design internships at vetted early-stage startups. Apply in 4 simple steps.';
$activePage = 'home';

$roles = get_internship_roles();
$totalOpenings = array_sum(array_column($roles, 'openings'));

require __DIR__ . '/../includes/header.php';
?>

<section class="hero">
    <div class="hero-backdrop" aria-hidden="true"></div>
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow hero-anim hero-anim-1">
                <span class="eyebrow-dot" aria-hidden="true"></span>
                Cohort 2026–2027 &middot; Applications Open
            </span>

            <h1 class="hero-title hero-anim hero-anim-2">
                Your first
                <span class="hero-highlight">
                    real engineering job
                    <svg class="hero-swash" viewBox="0 0 280 18" preserveAspectRatio="none" fill="none" aria-hidden="true">
                        <path d="M3 13.5C68 3.5 182 2.5 277 12" stroke="currentColor" stroke-width="5" stroke-linecap="round"/>
                    </svg>
                </span>
                starts here.
            </h1>

            <p class="hero-subtitle hero-anim hero-anim-3">
                Apply to vetted early-stage startups offering mentor-led internships where you ship real production code. Complete one focused application in 4 steps—no endless portals.
            </p>

            <div class="hero-actions hero-anim hero-anim-4">
                <a href="apply.php" class="btn btn-primary btn-lg">
                    Apply Now
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"/>
                        <path d="m12 5 7 7-7 7"/>
                    </svg>
                </a>
                <a href="#roles" class="btn btn-secondary btn-lg">Explore Roles</a>
            </div>

            <ul class="hero-trust hero-anim hero-anim-5" aria-label="Application overview">
                <li><strong><?= e((string) count($roles)) ?></strong> open roles</li>
                <li class="trust-sep" aria-hidden="true">&middot;</li>
                <li>4-step application</li>
                <li class="trust-sep" aria-hidden="true">&middot;</li>
                <li>Remote, hybrid &amp; on-site</li>
                <li class="trust-sep" aria-hidden="true">&middot;</li>
                <li>Response in 7 days</li>
            </ul>
        </div>

        <!-- Layered CSS/HTML/Inline-SVG Application Mock-Up (zero external images) -->
        <aside class="hero-visual hero-anim hero-anim-visual" aria-label="Illustrative application preview card">
            <div class="mockup-stack">
                <div class="mockup-layer mockup-layer-back" aria-hidden="true"></div>

                <!-- Floating Badge 1 -->
                <div class="float-badge float-badge-top">
                    <span class="float-dot" aria-hidden="true"></span>
                    <span>Backend Intern &middot; Remote</span>
                </div>

                <!-- Primary Application Preview Card -->
                <div class="mockup-card">
                    <div class="mockup-card-head">
                        <div>
                            <span class="mockup-kicker">Application Preview</span>
                            <h2 class="mockup-title">Step 3 of 4 &middot; Technical Profile</h2>
                        </div>
                        <span class="badge badge-accent">75%</span>
                    </div>

                    <div class="mockup-progress" aria-hidden="true">
                        <div class="mockup-progress-fill"></div>
                    </div>

                    <div class="mockup-profile-row">
                        <div class="mockup-avatar" aria-hidden="true">AK</div>
                        <div>
                            <div class="mockup-name">Sample Applicant</div>
                            <div class="mockup-meta">B.E. Computer Science &middot; Sem V</div>
                        </div>
                    </div>

                    <div class="mockup-section">
                        <span class="mockup-label">Languages &amp; Tools</span>
                        <ul class="chip-list">
                            <li class="chip chip-accent">Python</li>
                            <li class="chip chip-accent">Node.js</li>
                            <li class="chip">REST APIs</li>
                        </ul>
                    </div>

                    <div class="mockup-status-row">
                        <span class="mockup-check" aria-hidden="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                        </span>
                        <div class="mockup-status-copy">
                            <strong>Resume uploaded</strong>
                            <span>resume_sample.pdf &middot; Verified format</span>
                        </div>
                    </div>
                </div>

                <!-- Floating Badge 2 -->
                <div class="float-badge float-badge-bottom">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                    </svg>
                    <span>Application ID <code>INT-2026-0001</code></span>
                </div>
            </div>
        </aside>
    </div>
</section>

<section class="stats-section" aria-label="Portal snapshot">
    <div class="container stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?= e((string) count($roles)) ?></div>
            <div class="stat-label">Active Startup Tracks</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= e((string) $totalOpenings) ?>+</div>
            <div class="stat-label">Illustrative Intern Seats</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">4 Steps</div>
            <div class="stat-label">Guided Wizard Flow</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">Dual</div>
            <div class="stat-label">JS + PHP Validation</div>
        </div>
    </div>
</section>

<section class="section" id="roles">
    <div class="container">
        <div class="section-header">
            <span class="eyebrow">Open Opportunities</span>
            <h2 class="section-title">Available Startup Internship Roles</h2>
            <p class="section-subtitle">
                Every role includes direct mentorship, structured code reviews, and a verified completion certificate. Choose any track to pre-fill your application.
            </p>
        </div>

        <div class="roles-grid">
            <?php foreach ($roles as $role): ?>
                <article class="role-card">
                    <div class="role-card-top">
                        <span class="role-startup"><?= e($role['startup']) ?></span>
                        <span class="badge badge-success"><?= e((string) $role['openings']) ?> <?= $role['openings'] === 1 ? 'seat' : 'seats' ?></span>
                    </div>
                    <h3 class="role-title"><?= e($role['title']) ?></h3>
                    <p class="role-summary"><?= e($role['summary']) ?></p>
                    <ul class="chip-list" aria-label="Key skills for <?= e($role['title']) ?>">
                        <?php foreach ($role['skills'] as $skill): ?>
                            <li class="chip"><?= e($skill) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="role-meta-list">
                        <span>Duration: <?= e($role['duration']) ?></span>
                        <span><?= e($role['mode']) ?></span>
                    </div>
                    <div class="role-card-footer">
                        <span class="role-stipend"><?= e($role['stipend']) ?></span>
                        <a href="apply.php?role=<?= e(urlencode($role['title'])) ?>" class="btn btn-outline-accent btn-sm">
                            Apply
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14"/>
                                <path d="m12 5 7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="how-it-works">
    <div class="container">
        <div class="section-header centered">
            <span class="eyebrow">Simple Workflow</span>
            <h2 class="section-title">How InternLaunch Works</h2>
            <p class="section-subtitle">
                Complete your profile in minutes—backed by real-time validation, verified resume uploads, and private printable Resume &amp; Bio-Data pages.
            </p>
        </div>

        <div class="steps-grid">
            <article class="step-card">
                <div class="step-number">01</div>
                <h3>Share Your Profile</h3>
                <p>Enter your contact details, academic background, degree, semester, and CGPA or percentage scores.</p>
            </article>
            <article class="step-card">
                <div class="step-number">02</div>
                <h3>Pick Roles &amp; Stack</h3>
                <p>Select technical domains, preferred role, work mode, duration, and add your languages and tools as tags.</p>
            </article>
            <article class="step-card">
                <div class="step-number">03</div>
                <h3>Showcase Projects &amp; CV</h3>
                <p>Add one or more project highlights dynamically and attach a verified PDF, DOC, or DOCX resume (up to 2 MB).</p>
            </article>
            <article class="step-card">
                <div class="step-number">04</div>
                <h3>Private Output Pages</h3>
                <p>Receive a private token link with your printable acknowledgement, generated <strong>Resume</strong>, and <strong>Bio-Data</strong>.</p>
            </article>
        </div>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<!-- JSON-LD Structured Data for Academic Web Lab Portal -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "WebSite",
  "name": "InternLaunch",
  "url": "https://github.com/yuvanharshaj/INTERNSHIP-PORTAL-WEB-LAB-ASSIGNMENT",
  "description": "Startup Internship Application Portal built for Web Technology Lab (24CSL54)."
}
</script>

