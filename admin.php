<?php
/**
 * admin.php
 * Extra: Compact Admin Console protected by the ADMIN_PASSWORD environment variable.
 * Lists submitted applications with keyword search, role filter, detail view links,
 * and authenticated resume downloads via download.php. No hardcoded secrets.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
start_secure_session();

$adminPasswordEnv = getenv('ADMIN_PASSWORD');
$isConfigured = ($adminPasswordEnv !== false && trim($adminPasswordEnv) !== '');
$authError = '';

// Handle Logout (POST + CSRF)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'logout') {
    if (verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['is_admin'] = false;
        unset($_SESSION['is_admin']);
        session_regenerate_id(true);
        rotate_csrf_token();
    }
    header('Location: admin.php', true, 303);
    exit;
}

// Handle Login (POST + CSRF + simple session rate-limit + constant-time password check)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $lockUntil = (int) ($_SESSION['admin_lock_until'] ?? 0);
    if (!$isConfigured) {
        $authError = 'ADMIN_PASSWORD environment variable is not configured on this server.';
    } elseif (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        $authError = 'Invalid session token. Please refresh and try again.';
    } elseif ($lockUntil > time()) {
        $waitSecs = $lockUntil - time();
        $authError = "Too many failed attempts. Please wait {$waitSecs} seconds before trying again.";
    } else {
        $entered = (string) ($_POST['password'] ?? '');
        if ($entered !== '' && hash_equals(trim($adminPasswordEnv), $entered)) {
            unset($_SESSION['admin_failed_attempts'], $_SESSION['admin_lock_until']);
            session_regenerate_id(true); // Prevent session fixation
            $_SESSION['is_admin'] = true;
            rotate_csrf_token();
            header('Location: admin.php', true, 303);
            exit;
        }
        $attempts = ((int) ($_SESSION['admin_failed_attempts'] ?? 0)) + 1;
        $_SESSION['admin_failed_attempts'] = $attempts;
        if ($attempts >= 5) {
            $_SESSION['admin_lock_until'] = time() + 60;
            $_SESSION['admin_failed_attempts'] = 0;
            $authError = 'Too many failed attempts. Sign-in is temporarily locked for 60 seconds.';
        } else {
            $authError = 'Incorrect administrator password.';
        }
    }
}

$loggedIn = is_admin_logged_in();
$csrfToken = get_csrf_token();
$applications = [];
$totalCount = 0;
$recentCount = 0;
$distinctRolesCount = 0;
$searchQuery = trim((string) ($_GET['q'] ?? ''));
$roleFilter = trim((string) ($_GET['role'] ?? ''));
$roleTitles = get_role_titles();
$dbError = '';

if ($loggedIn) {
    try {
        $pdo = get_db();

        $totalCount = (int) $pdo->query('SELECT COUNT(*) FROM applications')->fetchColumn();
        $distinctRolesCount = (int) $pdo->query('SELECT COUNT(DISTINCT preferred_role) FROM applications')->fetchColumn();
        $sevenDaysAgo = (new DateTimeImmutable('-7 days', new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z');
        $recentStmt = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE created_at >= :cutoff');
        $recentStmt->execute([':cutoff' => $sevenDaysAgo]);
        $recentCount = (int) $recentStmt->fetchColumn();

        // Build parameterized search query safely (no string interpolation of user input!)
        $whereClauses = [];
        $params = [];

        if ($searchQuery !== '') {
            $likeValue = '%' . $searchQuery . '%';
            $whereClauses[] = '(a.application_code LIKE :q OR a.full_name LIKE :q OR a.email LIKE :q OR a.college LIKE :q OR a.skills_tags LIKE :q OR a.preferred_role LIKE :q)';
            $params[':q'] = $likeValue;
        }

        if ($roleFilter !== '' && in_array($roleFilter, $roleTitles, true)) {
            $whereClauses[] = 'a.preferred_role = :role';
            $params[':role'] = $roleFilter;
        }

        $sql = 'SELECT a.*, (SELECT COUNT(*) FROM application_projects p WHERE p.application_id = a.id) AS project_count FROM applications a';
        if (!empty($whereClauses)) {
            $sql .= ' WHERE ' . implode(' AND ', $whereClauses);
        }
        $sql .= ' ORDER BY a.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $applications = $stmt->fetchAll();
    } catch (Throwable $ex) {
        error_log('InternLaunch admin error: ' . $ex->getMessage());
        $dbError = 'Could not read applications from SQLite database.';
    }
}

$pageTitle = 'Admin Console – InternLaunch';
$pageDescription = 'Administrator portal to review submitted startup internship applications and download resumes.';
$activePage = 'admin';

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="index.php">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Admin Console</span>
        </nav>
        <div class="page-hero-row">
            <div>
                <span class="eyebrow">Extra &middot; Administrator Console</span>
                <h1 class="page-title">Applications Dashboard</h1>
                <p class="page-subtitle">
                    Search incoming internship applications, review full submissions, and download applicant resumes securely.
                </p>
            </div>
            <?php if ($loggedIn): ?>
                <form method="POST" action="admin.php" class="mb-0">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="btn btn-secondary btn-sm">Sign Out</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="page-body">
    <div class="container">
        <?php if (!$loggedIn): ?>
            <div class="admin-login-card">
                <h2 style="font-size: 1.35rem; margin-bottom: 0.35rem;">Admin Sign In</h2>
                <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                    Protected via the <code>ADMIN_PASSWORD</code> environment variable (no hardcoded passwords).
                </p>

                <?php if (!$isConfigured): ?>
                    <div class="alert alert-warning" role="status">
                        <strong>Setup Required</strong>
                        Set the <code>ADMIN_PASSWORD</code> environment variable before signing in.
                        <div style="margin-top: 0.45rem; font-size: 0.84rem;">
                            PowerShell: <code>$env:ADMIN_PASSWORD="choose-a-strong-password"</code><br>
                            Render: Dashboard &rarr; Environment &rarr; <code>ADMIN_PASSWORD</code>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($authError !== ''): ?>
                    <div class="alert alert-error" role="alert"><?= e($authError) ?></div>
                <?php endif; ?>

                <form method="POST" action="admin.php" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="action" value="login">
                    <div class="form-group">
                        <label class="form-label" for="adminPassword">Administrator Password</label>
                        <input
                            type="password"
                            id="adminPassword"
                            name="password"
                            class="form-control"
                            placeholder="Enter ADMIN_PASSWORD"
                            required
                            <?= !$isConfigured ? 'disabled' : '' ?>
                        >
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;" <?= !$isConfigured ? 'disabled' : '' ?>>
                        Unlock Dashboard
                    </button>
                </form>
            </div>
        <?php else: ?>
            <?php if ($dbError !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($dbError) ?></div>
            <?php endif; ?>

            <div class="admin-kpi-grid">
                <div class="stat-card">
                    <div class="stat-value"><?= e((string) $totalCount) ?></div>
                    <div class="stat-label">Total Applications</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= e((string) $recentCount) ?></div>
                    <div class="stat-label">Last 7 Days</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= e((string) $distinctRolesCount) ?></div>
                    <div class="stat-label">Roles Receiving Apps</div>
                </div>
            </div>

            <form method="GET" action="admin.php" class="admin-toolbar" role="search">
                <label for="adminSearch" class="sr-only">Search applications</label>
                <input
                    type="search"
                    id="adminSearch"
                    name="q"
                    class="form-control"
                    placeholder="Search by ID, name, email, college, or skill..."
                    value="<?= e($searchQuery) ?>"
                >
                <label for="adminRole" class="sr-only">Filter by role</label>
                <select id="adminRole" name="role" class="form-control">
                    <option value="">All Roles</option>
                    <?php foreach ($roleTitles as $rt): ?>
                        <option value="<?= e($rt) ?>" <?= $roleFilter === $rt ? 'selected' : '' ?>><?= e($rt) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <?php if ($searchQuery !== '' || $roleFilter !== ''): ?>
                    <a href="admin.php" class="btn btn-secondary btn-sm">Reset</a>
                <?php endif; ?>
            </form>

            <div class="table-card">
                <?php if (empty($applications)): ?>
                    <div class="empty-state">
                        <h3 style="color: var(--text); margin-bottom: 0.35rem;">No applications found</h3>
                        <p class="mb-0">
                            <?= ($searchQuery !== '' || $roleFilter !== '') ? 'Try clearing your search or role filter.' : 'Submitted applications will appear here automatically.' ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Applicant</th>
                                    <th scope="col">Preferred Role</th>
                                    <th scope="col">Education</th>
                                    <th scope="col">Projects</th>
                                    <th scope="col">Submitted</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($applications as $row): ?>
                                    <?php
                                        $scoreShort = $row['score_type'] === 'percentage'
                                            ? number_format((float) $row['score_value'], 1) . '%'
                                            : number_format((float) $row['score_value'], 2) . ' CGPA';
                                    ?>
                                    <tr>
                                        <td><strong><?= e((string) $row['application_code']) ?></strong></td>
                                        <td>
                                            <div><strong><?= e((string) $row['full_name']) ?></strong></div>
                                            <div style="font-size: 0.82rem; color: var(--text-muted);"><?= e((string) $row['email']) ?> &middot; <?= e((string) $row['phone']) ?></div>
                                        </td>
                                        <td>
                                            <div><?= e((string) $row['preferred_role']) ?></div>
                                            <div style="font-size: 0.8rem; color: var(--text-muted);"><?= e((string) $row['preferred_mode']) ?> &middot; <?= e((string) $row['preferred_duration']) ?></div>
                                        </td>
                                        <td>
                                            <div><?= e((string) $row['degree']) ?> (<?= e($scoreShort) ?>)</div>
                                            <div style="font-size: 0.8rem; color: var(--text-muted);"><?= e((string) $row['college']) ?></div>
                                        </td>
                                        <td><span class="badge badge-accent"><?= e((string) $row['project_count']) ?></span></td>
                                        <td style="font-size: 0.82rem; color: var(--text-muted); white-space: nowrap;">
                                            <?= e(format_ist_datetime((string) $row['created_at'])) ?>
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <a href="confirmation.php?id=<?= e(urlencode((string) $row['application_code'])) ?>" class="btn btn-outline-accent btn-sm">View</a>
                                                <a href="download.php?id=<?= e(urlencode((string) $row['application_code'])) ?>" class="btn btn-secondary btn-sm">Resume</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
