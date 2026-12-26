<?php
/**
 * confirmation.php
 * Component 7: Private Submission Confirmation Page
 * Uses an unguessable 32-hex access token (?t=TOKEN) instead of sequential codes.
 * Wrong or missing token returns HTTP 404. Links to private generated Resume & Bio-Data.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';

send_private_headers();

$token = isset($_GET['t']) && is_string($_GET['t']) ? trim($_GET['t']) : '';
$pdo = get_db();
$application = fetch_application_by_token($pdo, $token);

if ($application === null) {
    render_404_and_exit();
}

$projects = $application['projects'];
$pageTitle = 'Application Confirmed (' . $application['application_code'] . ') – InternLaunch';
$pageDescription = 'Private acknowledgement and summary for your InternLaunch application.';
$activePage = '';
$isPrivatePage = true;
$hideFooterCta = true;

$interests = json_decode((string) $application['interests_json'], true);
if (!is_array($interests)) {
    $interests = [];
}
$skillsList = array_filter(array_map('trim', explode(',', (string) $application['skills_tags'])));
$scoreDisplay = $application['score_type'] === 'percentage'
    ? number_format((float) $application['score_value'], 2) . '%'
    : number_format((float) $application['score_value'], 2) . ' / 10 CGPA';
$exactAge = calculate_age((string) $application['dob']);

require __DIR__ . '/../includes/header.php';
?>

<section class="page-hero no-print">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="index.php">Home</a>
            <span aria-hidden="true">/</span>
            <a href="apply.php">Apply</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Confirmation</span>
        </nav>
        <div class="page-hero-row">
            <div>
                <span class="eyebrow">Component 7 &middot; Private Acknowledgement</span>
                <h1 class="page-title">Application Acknowledgement</h1>
                <p class="page-subtitle">
                    Save this private link. Only someone with this unique token URL can view your confirmation, generated Resume, or Bio-Data.
                </p>
            </div>
            <div class="action-bar">
                <button type="button" class="btn btn-primary" data-print-page>Print Acknowledgement</button>
                <a href="apply.php" class="btn btn-secondary">Submit Another Application</a>
            </div>
        </div>
    </div>
</section>

<div class="page-body">
    <div class="container">
        <article class="doc-sheet" aria-label="Application acknowledgement summary">
            <div class="confirm-banner">
                <div class="confirm-icon" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </div>
                <div>
                    <h2 style="margin-bottom: 0.2rem;">Application Submitted Successfully!</h2>
                    <p class="mb-0 confirm-subtext">
                        Received on <strong><?= e(format_ist_datetime((string) $application['created_at'])) ?></strong>
                    </p>
                </div>
                <div class="confirm-id-box">
                    <div class="confirm-id-label">Application ID</div>
                    <div class="confirm-id-value"><?= e((string) $application['application_code']) ?></div>
                </div>
            </div>

            <!-- Private generated Resume & Bio-Data links -->
            <div class="private-links-bar no-print">
                <span class="private-links-label">Your Private Generated Documents:</span>
                <div class="action-bar">
                    <a href="my-resume.php?t=<?= e(urlencode($token)) ?>" class="btn btn-outline-accent btn-sm">Open My Resume</a>
                    <a href="my-biodata.php?t=<?= e(urlencode($token)) ?>" class="btn btn-outline-accent btn-sm">Open My Bio-Data</a>
                </div>
            </div>

            <div class="detail-grid-2">
                <section class="detail-card">
                    <h3>Applicant Details</h3>
                    <dl class="detail-dl">
                        <dt>Full Name</dt><dd><?= e((string) $application['full_name']) ?></dd>
                        <dt>Email</dt><dd><?= e((string) $application['email']) ?></dd>
                        <dt>Mobile</dt><dd><?= e((string) $application['phone']) ?></dd>
                        <dt>Date of Birth</dt><dd><?= e((string) $application['dob']) ?><?= $exactAge !== null ? ' (' . e((string) $exactAge) . ' yrs)' : '' ?></dd>
                        <dt>Gender</dt><dd><?= e((string) $application['gender']) ?></dd>
                        <dt>City</dt><dd><?= e((string) $application['city']) ?></dd>
                        <?php if (!empty($application['linkedin_url']) && is_valid_web_url((string) $application['linkedin_url'])): ?>
                            <dt>LinkedIn</dt><dd><a href="<?= e((string) $application['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $application['linkedin_url']) ?></a></dd>
                        <?php endif; ?>
                        <?php if (!empty($application['github_url']) && is_valid_web_url((string) $application['github_url'])): ?>
                            <dt>GitHub</dt><dd><a href="<?= e((string) $application['github_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $application['github_url']) ?></a></dd>
                        <?php endif; ?>
                    </dl>
                </section>

                <section class="detail-card">
                    <h3>Educational Qualifications</h3>
                    <dl class="detail-dl">
                        <dt>Degree</dt><dd><?= e((string) $application['degree']) ?></dd>
                        <dt>College</dt><dd><?= e((string) $application['college']) ?></dd>
                        <dt>Branch</dt><dd><?= e((string) $application['branch']) ?></dd>
                        <dt>Semester</dt><dd><?= e((string) $application['year_semester']) ?></dd>
                        <dt>Current Score</dt><dd><?= e($scoreDisplay) ?></dd>
                        <dt>12th / PUC</dt><dd><?= e(number_format((float) $application['twelfth_percent'], 2)) ?>%</dd>
                        <dt>10th / SSLC</dt><dd><?= e(number_format((float) $application['tenth_percent'], 2)) ?>%</dd>
                    </dl>
                </section>
            </div>

            <section class="detail-card" style="margin-bottom: 1.5rem;">
                <h3>Role Preferences &amp; Technical Profile</h3>
                <dl class="detail-dl" style="margin-bottom: 0.9rem;">
                    <dt>Preferred Role</dt><dd><?= e((string) $application['preferred_role']) ?></dd>
                    <dt>Duration</dt><dd><?= e((string) $application['preferred_duration']) ?></dd>
                    <dt>Work Mode</dt><dd><?= e((string) $application['preferred_mode']) ?></dd>
                    <dt>Resume Attached</dt><dd><?= e((string) $application['resume_original_name']) ?> <span class="muted-inline">(<?= e(format_bytes((int) $application['resume_size'])) ?>)</span></dd>
                </dl>
                <p class="detail-chip-label">Technical Interests</p>
                <ul class="chip-list" style="margin-bottom: 0.85rem;">
                    <?php foreach ($interests as $interest): ?>
                        <li class="chip chip-accent"><?= e((string) $interest) ?></li>
                    <?php endforeach; ?>
                </ul>
                <p class="detail-chip-label">Languages &amp; Tools</p>
                <ul class="chip-list">
                    <?php foreach ($skillsList as $skill): ?>
                        <li class="chip"><?= e((string) $skill) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">Project Experience (<?= e((string) count($projects)) ?>)</h3>
                <?php foreach ($projects as $idx => $proj): ?>
                    <div class="project-summary-card">
                        <div class="resume-item-head">
                            <span class="resume-item-title"><?= e((string) ($idx + 1)) ?>. <?= e((string) $proj['title']) ?></span>
                            <span class="badge"><?= e((string) $proj['tech_stack']) ?></span>
                        </div>
                        <p class="project-summary-desc"><?= e((string) $proj['description']) ?></p>
                        <?php if (!empty($proj['project_url']) && is_valid_web_url((string) $proj['project_url'])): ?>
                            <p class="mb-0" style="font-size: 0.85rem;">
                                Link: <a href="<?= e((string) $proj['project_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $proj['project_url']) ?></a>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">Statement &amp; Declaration</h3>
                <p style="color: var(--text-secondary); white-space: pre-line;"><?= e((string) $application['motivation']) ?></p>
                <p class="mb-0" style="font-size: 0.84rem; color: var(--text-muted);">
                    <strong>Declaration:</strong> Accepted by applicant on <?= e(format_ist_datetime((string) $application['created_at'])) ?>.
                </p>
            </section>

            <div class="confirm-footer-actions no-print">
                <button type="button" class="btn btn-primary" data-print-page>Print Acknowledgement</button>
                <a href="my-resume.php?t=<?= e(urlencode($token)) ?>" class="btn btn-secondary">My Resume</a>
                <a href="my-biodata.php?t=<?= e(urlencode($token)) ?>" class="btn btn-secondary">My Bio-Data</a>
                <a href="apply.php" class="btn btn-outline-accent">Submit Another</a>
                <a href="index.php" class="btn btn-outline-accent">Home</a>
            </div>
        </article>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
