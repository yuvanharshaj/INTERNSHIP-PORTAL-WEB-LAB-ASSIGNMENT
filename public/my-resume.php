<?php
/**
 * my-resume.php
 * Private applicant Resume generated from SQLite using ?t=ACCESS_TOKEN.
 * Sends noindex and no-store headers; wrong token returns branded 404.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';

send_private_headers();

$token = isset($_GET['t']) && is_string($_GET['t']) ? trim($_GET['t']) : '';
$pdo = get_db();
$app = fetch_application_by_token($pdo, $token);

if ($app === null) {
    render_404_and_exit();
}

$pageTitle = 'My Resume – ' . $app['full_name'] . ' | InternLaunch';
$activePage = '';
$isPrivatePage = true;
$hideFooterCta = true;

$interests = json_decode((string) $app['interests_json'], true);
if (!is_array($interests)) {
    $interests = [];
}
$skills = array_filter(array_map('trim', explode(',', (string) $app['skills_tags'])));
$scoreDisplay = $app['score_type'] === 'percentage'
    ? number_format((float) $app['score_value'], 2) . '%'
    : number_format((float) $app['score_value'], 2) . ' / 10 CGPA';

require __DIR__ . '/../includes/header.php';
?>

<section class="page-hero no-print">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="confirmation.php?t=<?= e(urlencode($token)) ?>">Confirmation</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">My Resume</span>
        </nav>
        <div class="page-hero-row">
            <div>
                <span class="eyebrow">Component 2 &middot; Private Generated Resume</span>
                <h1 class="page-title">Generated Resume</h1>
                <p class="page-subtitle">Generated from application <code><?= e((string) $app['application_code']) ?></code> &middot; Submitted <?= e(format_ist_datetime((string) $app['created_at'])) ?>. Always prints in crisp light A4.</p>
            </div>
            <div class="action-bar">
                <button type="button" class="btn btn-primary" data-print-page>Print / Save as PDF</button>
                <a href="my-biodata.php?t=<?= e(urlencode($token)) ?>" class="btn btn-secondary">My Bio-Data</a>
            </div>
        </div>
    </div>
</section>

<div class="page-body">
    <div class="container">
        <article class="doc-sheet" aria-label="Resume of <?= e((string) $app['full_name']) ?>">
            <header class="resume-header">
                <div>
                    <h2 class="resume-name"><?= e((string) $app['full_name']) ?></h2>
                    <p class="resume-role">Aspiring <?= e((string) $app['preferred_role']) ?></p>
                    <p class="resume-institution"><?= e((string) $app['college']) ?> &middot; <?= e((string) $app['year_semester']) ?></p>
                </div>
                <ul class="resume-contact-list">
                    <li>City: <?= e((string) $app['city']) ?></li>
                    <li>Phone: <?= e((string) $app['phone']) ?></li>
                    <li>Email: <?= e((string) $app['email']) ?></li>
                    <?php if (!empty($app['linkedin_url']) && is_valid_web_url((string) $app['linkedin_url'])): ?>
                        <li><a href="<?= e((string) $app['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a></li>
                    <?php endif; ?>
                    <?php if (!empty($app['github_url']) && is_valid_web_url((string) $app['github_url'])): ?>
                        <li><a href="<?= e((string) $app['github_url']) ?>" target="_blank" rel="noopener noreferrer">GitHub</a></li>
                    <?php endif; ?>
                </ul>
            </header>

            <section class="doc-section">
                <h3 class="doc-section-title">Career Statement</h3>
                <p style="white-space: pre-line;"><?= e((string) $app['motivation']) ?></p>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">Education</h3>
                <div class="resume-item">
                    <div class="resume-item-head">
                        <span class="resume-item-title"><?= e((string) $app['degree']) ?> — <?= e((string) $app['branch']) ?></span>
                        <span class="resume-item-date"><?= e((string) $app['year_semester']) ?></span>
                    </div>
                    <p class="resume-item-org"><?= e((string) $app['college']) ?> &middot; Score: <?= e($scoreDisplay) ?></p>
                </div>
                <div class="resume-item">
                    <p class="resume-item-org mb-0">
                        <strong>12th / PUC:</strong> <?= e(number_format((float) $app['twelfth_percent'], 2)) ?>%
                        &nbsp;&middot;&nbsp;
                        <strong>10th / SSLC:</strong> <?= e(number_format((float) $app['tenth_percent'], 2)) ?>%
                    </p>
                </div>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">Skills &amp; Interests</h3>
                <div class="skills-matrix">
                    <div class="skill-group-card">
                        <h3>Languages &amp; Tools</h3>
                        <ul class="chip-list">
                            <?php foreach ($skills as $s): ?>
                                <li class="chip chip-accent"><?= e($s) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="skill-group-card">
                        <h3>Technical Interests</h3>
                        <ul class="chip-list">
                            <?php foreach ($interests as $it): ?>
                                <li class="chip"><?= e((string) $it) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">Projects</h3>
                <?php foreach ($app['projects'] as $proj): ?>
                    <div class="resume-item">
                        <div class="resume-item-head">
                            <span class="resume-item-title"><?= e((string) $proj['title']) ?></span>
                            <span class="resume-item-date"><?= e((string) $proj['tech_stack']) ?></span>
                        </div>
                        <p class="project-summary-desc"><?= e((string) $proj['description']) ?></p>
                        <?php if (!empty($proj['project_url']) && is_valid_web_url((string) $proj['project_url'])): ?>
                            <p class="mb-0" style="font-size: 0.85rem;"><a href="<?= e((string) $proj['project_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $proj['project_url']) ?></a></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        </article>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
