<?php
/**
 * my-biodata.php
 * Private applicant Bio-Data generated from SQLite using ?t=ACCESS_TOKEN.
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

$pageTitle = 'My Bio-Data – ' . $app['full_name'] . ' | InternLaunch';
$activePage = '';
$isPrivatePage = true;
$hideFooterCta = true;

$interests = json_decode((string) $app['interests_json'], true);
if (!is_array($interests)) {
    $interests = [];
}
$scoreDisplay = $app['score_type'] === 'percentage'
    ? number_format((float) $app['score_value'], 2) . '%'
    : number_format((float) $app['score_value'], 2) . ' / 10 CGPA';
$initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) $app['full_name']) ?: 'A', 0, 2));

require __DIR__ . '/../includes/header.php';
?>

<section class="page-hero no-print">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="confirmation.php?t=<?= e(urlencode($token)) ?>">Confirmation</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">My Bio-Data</span>
        </nav>
        <div class="page-hero-row">
            <div>
                <span class="eyebrow">Component 3 &middot; Private Generated Bio-Data</span>
                <h1 class="page-title">Generated Bio-Data</h1>
                <p class="page-subtitle">Generated from application <code><?= e((string) $app['application_code']) ?></code>. Always prints in crisp light A4.</p>
            </div>
            <div class="action-bar">
                <button type="button" class="btn btn-primary" data-print-page>Print Bio-Data</button>
                <a href="my-resume.php?t=<?= e(urlencode($token)) ?>" class="btn btn-secondary">My Resume</a>
            </div>
        </div>
    </div>
</section>

<div class="page-body">
    <div class="container">
        <article class="doc-sheet" aria-label="Bio-Data of <?= e((string) $app['full_name']) ?>">
            <header class="biodata-banner">
                <h2>Bio-Data</h2>
                <p><?= e((string) $app['full_name']) ?> &middot; Ref: <?= e((string) $app['application_code']) ?></p>
            </header>

            <section class="doc-section">
                <h3 class="doc-section-title">1. Personal Details</h3>
                <div class="biodata-top-grid">
                    <table class="data-table kv-table">
                        <tbody>
                            <tr><th scope="row">Full Name</th><td><strong><?= e((string) $app['full_name']) ?></strong></td></tr>
                            <tr><th scope="row">Date of Birth</th><td><?= e((string) $app['dob']) ?></td></tr>
                            <tr><th scope="row">Gender</th><td><?= e((string) $app['gender']) ?></td></tr>
                            <tr><th scope="row">Mobile Number</th><td><?= e((string) $app['phone']) ?></td></tr>
                            <tr><th scope="row">Email Address</th><td><?= e((string) $app['email']) ?></td></tr>
                            <tr><th scope="row">City</th><td><?= e((string) $app['city']) ?></td></tr>
                        </tbody>
                    </table>
                    <div class="photo-frame">
                        <div class="photo-initials" aria-hidden="true"><?= e($initials) ?></div>
                        <span>Affix Passport<br>Size Photo</span>
                    </div>
                </div>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">2. Educational Qualifications</h3>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr><th scope="col">Level</th><th scope="col">Institution / Stream</th><th scope="col">Score</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong><?= e((string) $app['degree']) ?></strong> (<?= e((string) $app['year_semester']) ?>)</td>
                                <td><?= e((string) $app['college']) ?> — <?= e((string) $app['branch']) ?></td>
                                <td><?= e($scoreDisplay) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Class XII / PUC</strong></td>
                                <td>Senior Secondary</td>
                                <td><?= e(number_format((float) $app['twelfth_percent'], 2)) ?>%</td>
                            </tr>
                            <tr>
                                <td><strong>Class X / SSLC</strong></td>
                                <td>Secondary</td>
                                <td><?= e(number_format((float) $app['tenth_percent'], 2)) ?>%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">3. Internship Preferences &amp; Skills</h3>
                <table class="data-table kv-table">
                    <tbody>
                        <tr><th scope="row">Preferred Role</th><td><?= e((string) $app['preferred_role']) ?> (<?= e((string) $app['preferred_duration']) ?>, <?= e((string) $app['preferred_mode']) ?>)</td></tr>
                        <tr><th scope="row">Technical Interests</th><td><?= e(implode(', ', $interests)) ?></td></tr>
                        <tr><th scope="row">Skills &amp; Tools</th><td><?= e((string) $app['skills_tags']) ?></td></tr>
                    </tbody>
                </table>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">4. Declaration</h3>
                <p>I hereby declare that all details furnished above are true and accurate to the best of my knowledge and belief.</p>
                <div class="signature-row">
                    <div>
                        <p class="mb-0"><strong>Place:</strong> <?= e((string) $app['city']) ?></p>
                        <p class="mb-0 mt-1"><strong>Date:</strong> <?= e(format_ist_datetime((string) $app['created_at'])) ?></p>
                    </div>
                    <div class="signature-line">(<?= e((string) $app['full_name']) ?>)</div>
                </div>
            </section>
        </article>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
