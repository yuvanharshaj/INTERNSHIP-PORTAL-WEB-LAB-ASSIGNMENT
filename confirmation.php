<?php
/**
 * confirmation.php
 * Component 7: Submission Confirmation / Acknowledgement Page
 * Displays a unique application ID (e.g., INT-2026-0001), all submitted details
 * in clean printable cards/tables, resume metadata, timestamp, and print button.
 *
 * Access control: visible only to the session that submitted it OR an authenticated admin,
 * preventing strangers from enumerating other applicants' personal details via URL IDs.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
start_secure_session();

$requestedCode = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
if ($requestedCode === '' && !empty($_SESSION['last_application_code'])) {
    $requestedCode = (string) $_SESSION['last_application_code'];
}

$submittedCodes = isset($_SESSION['submitted_codes']) && is_array($_SESSION['submitted_codes'])
    ? $_SESSION['submitted_codes']
    : [];

$canView = is_admin_logged_in() || ($requestedCode !== '' && in_array($requestedCode, $submittedCodes, true));

$application = null;
$projects = [];
$errorReason = '';

if ($requestedCode === '') {
    $errorReason = 'No application reference was provided. Submit an application to view your acknowledgement sheet.';
} elseif (!$canView) {
    http_response_code(403);
    $errorReason = 'For applicant privacy, acknowledgements can only be viewed in the browser session that submitted them or by an authenticated administrator.';
} else {
    try {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT * FROM applications WHERE application_code = :code LIMIT 1');
        $stmt->execute([':code' => $requestedCode]);
        $row = $stmt->fetch();

        if ($row === false) {
            http_response_code(404);
            $errorReason = 'We could not find an application matching ID "' . $requestedCode . '".';
        } else {
            $application = $row;
            $projStmt = $pdo->prepare('SELECT title, tech_stack, description, project_url FROM application_projects WHERE application_id = :app_id ORDER BY id ASC');
            $projStmt->execute([':app_id' => (int) $row['id']]);
            $projects = $projStmt->fetchAll();
        }
    } catch (Throwable $ex) {
        error_log('InternLaunch confirmation load error: ' . $ex->getMessage());
        $errorReason = 'Unable to load acknowledgement details right now. Please try again shortly.';
    }
}

$pageTitle = $application
    ? 'Application Confirmed (' . $application['application_code'] . ') – InternLaunch'
    : 'Application Acknowledgement – InternLaunch';
$pageDescription = 'Printable acknowledgement and summary for your InternLaunch startup internship application.';
$activePage = '';
$hideFooterCta = true;

require __DIR__ . '/includes/header.php';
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
                <span class="eyebrow">Component 7 &middot; Confirmation Page</span>
                <h1 class="page-title">Application Acknowledgement</h1>
                <p class="page-subtitle">
                    Keep this reference ID for follow-ups. Print or save a PDF copy for your records.
                </p>
            </div>
            <?php if ($application !== null): ?>
                <div class="action-bar">
                    <button type="button" class="btn btn-primary" data-print-page>Print Acknowledgement</button>
                    <a href="apply.php" class="btn btn-secondary">Submit Another Application</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="page-body">
    <div class="container">
        <?php if ($application === null): ?>
            <div class="doc-sheet" style="text-align: center;">
                <h2>Acknowledgement Unavailable</h2>
                <p style="color: var(--text-secondary); max-width: 52ch; margin: 0.75rem auto 1.5rem;">
                    <?= e($errorReason) ?>
                </p>
                <div class="error-actions">
                    <a href="apply.php" class="btn btn-primary">Go to Application Form</a>
                    <a href="index.php" class="btn btn-secondary">Back to Home</a>
                    <a href="admin.php" class="btn btn-outline-accent">Admin Login</a>
                </div>
            </div>
        <?php else: ?>
            <?php
                $interests = json_decode((string) $application['interests_json'], true);
                if (!is_array($interests)) {
                    $interests = [];
                }
                $skillsList = array_filter(array_map('trim', explode(',', (string) $application['skills_tags'])));
                $scoreDisplay = $application['score_type'] === 'percentage'
                    ? number_format((float) $application['score_value'], 2) . '%'
                    : number_format((float) $application['score_value'], 2) . ' / 10 CGPA';
                $exactAge = calculate_age((string) $application['dob']);
            ?>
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

                <div class="detail-grid-2">
                    <section class="detail-card">
                        <h3>Applicant Details</h3>
                        <dl class="detail-dl">
                            <dt>Full Name</dt>
                            <dd><?= e((string) $application['full_name']) ?></dd>
                            <dt>Email</dt>
                            <dd><?= e((string) $application['email']) ?></dd>
                            <dt>Mobile</dt>
                            <dd><?= e((string) $application['phone']) ?></dd>
                            <dt>Date of Birth</dt>
                            <dd><?= e((string) $application['dob']) ?><?= $exactAge !== null ? ' (' . e((string) $exactAge) . ' yrs)' : '' ?></dd>
                            <dt>Gender</dt>
                            <dd><?= e((string) $application['gender']) ?></dd>
                            <dt>City</dt>
                            <dd><?= e((string) $application['city']) ?></dd>
                            <?php if (!empty($application['linkedin_url']) && is_valid_web_url((string) $application['linkedin_url'])): ?>
                                <dt>LinkedIn</dt>
                                <dd><a href="<?= e((string) $application['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $application['linkedin_url']) ?></a></dd>
                            <?php endif; ?>
                            <?php if (!empty($application['github_url']) && is_valid_web_url((string) $application['github_url'])): ?>
                                <dt>GitHub</dt>
                                <dd><a href="<?= e((string) $application['github_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $application['github_url']) ?></a></dd>
                            <?php endif; ?>
                        </dl>
                    </section>

                    <section class="detail-card">
                        <h3>Educational Qualifications</h3>
                        <dl class="detail-dl">
                            <dt>Degree</dt>
                            <dd><?= e((string) $application['degree']) ?></dd>
                            <dt>College</dt>
                            <dd><?= e((string) $application['college']) ?></dd>
                            <dt>Branch</dt>
                            <dd><?= e((string) $application['branch']) ?></dd>
                            <dt>Semester</dt>
                            <dd><?= e((string) $application['year_semester']) ?></dd>
                            <dt>Current Score</dt>
                            <dd><?= e($scoreDisplay) ?></dd>
                            <dt>12th / PUC</dt>
                            <dd><?= e(number_format((float) $application['twelfth_percent'], 2)) ?>%</dd>
                            <dt>10th / SSLC</dt>
                            <dd><?= e(number_format((float) $application['tenth_percent'], 2)) ?>%</dd>
                        </dl>
                    </section>
                </div>

                <section class="detail-card" style="margin-bottom: 1.5rem;">
                    <h3>Role Preferences &amp; Technical Profile</h3>
                    <dl class="detail-dl" style="margin-bottom: 0.9rem;">
                        <dt>Preferred Role</dt>
                        <dd><?= e((string) $application['preferred_role']) ?></dd>
                        <dt>Duration</dt>
                        <dd><?= e((string) $application['preferred_duration']) ?></dd>
                        <dt>Work Mode</dt>
                        <dd><?= e((string) $application['preferred_mode']) ?></dd>
                        <dt>Resume Attached</dt>
                        <dd>
                            <?= e((string) $application['resume_original_name']) ?>
                            <span style="font-weight: 400; color: var(--text-muted);">
                                (<?= e(format_bytes((int) $application['resume_size'])) ?>)
                            </span>
                            <?php if (is_admin_logged_in()): ?>
                                &nbsp;&middot;&nbsp;<a href="download.php?id=<?= e(urlencode((string) $application['application_code'])) ?>" class="no-print">Download</a>
                            <?php endif; ?>
                        </dd>
                    </dl>
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.35rem;"><strong>Technical Interests:</strong></p>
                    <ul class="chip-list" style="margin-bottom: 0.85rem;">
                        <?php foreach ($interests as $interest): ?>
                            <li class="chip chip-accent"><?= e((string) $interest) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.35rem;"><strong>Languages &amp; Tools:</strong></p>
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
                            <p style="margin: 0.45rem 0 0; font-size: 0.92rem; color: var(--text-secondary);">
                                <?= e((string) $proj['description']) ?>
                            </p>
                            <?php if (!empty($proj['project_url']) && is_valid_web_url((string) $proj['project_url'])): ?>
                                <p style="margin: 0.35rem 0 0; font-size: 0.85rem;">
                                    Link: <a href="<?= e((string) $proj['project_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $proj['project_url']) ?></a>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </section>

                <section class="doc-section">
                    <h3 class="doc-section-title">Statement — Why Should We Select You?</h3>
                    <p style="color: var(--text-secondary); white-space: pre-line; margin-bottom: 0.75rem;"><?= e((string) $application['motivation']) ?></p>
                    <p style="font-size: 0.84rem; color: var(--text-muted); margin: 0;">
                        <strong>Declaration:</strong> Accepted by applicant on <?= e(format_ist_datetime((string) $application['created_at'])) ?>.
                    </p>
                </section>

                <div class="confirm-footer-actions no-print">
                    <button type="button" class="btn btn-primary" data-print-page>Print Acknowledgement</button>
                    <a href="apply.php" class="btn btn-secondary">Submit Another Application</a>
                    <a href="index.php" class="btn btn-outline-accent">Back to Home</a>
                    <?php if (is_admin_logged_in()): ?>
                        <a href="admin.php" class="btn btn-secondary">Back to Admin Console</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
