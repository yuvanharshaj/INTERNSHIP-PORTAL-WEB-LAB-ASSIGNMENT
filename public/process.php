<?php
/**
 * process.php
 * Component 6: Secure Server-Side Form Processing Handler
 *
 * Implements POST-Redirect-GET (PRG): this script NEVER renders HTML directly.
 * Instead it validates inputs independently, handles secure file upload, writes
 * inside a SQLite transaction using PDO prepared statements, and redirects with
 * HTTP 303 See Other to either apply.php (on error) or confirmation.php (on success).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
start_secure_session();

/**
 * Helper to redirect cleanly using HTTP 303 (PRG pattern) so refreshing the
 * destination page never re-submits the form or duplicates rows.
 */
function redirect_to(string $location): void
{
    header('Location: ' . $location, true, 303);
    exit;
}

/**
 * Flash errors + safe old form input into session and send the user back to apply.php.
 */
function fail_and_redirect(array $errors, array $oldInput, string $notice = ''): void
{
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_old'] = $oldInput;
    if ($notice !== '') {
        $_SESSION['form_notice'] = $notice;
    }
    redirect_to('apply.php');
}

// 1. Accept POST requests only — direct GET/HEAD visits bounce back, other verbs get 405
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''));
if ($method === 'GET' || $method === 'HEAD') {
    redirect_to('apply.php');
}
if ($method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Method Not Allowed');
}

// 2. Detect when PHP silently drops $_POST and $_FILES because post_max_size was exceeded
$contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
if (empty($_POST) && empty($_FILES) && $contentLength > 0) {
    fail_and_redirect(
        ['Your upload exceeded the server request size limit. Please attach a resume under 2 MB.'],
        []
    );
}

// 3. Read and trim all incoming text fields BEFORE CSRF check so we can preserve
//    the user's typed values if their session expired or CSRF token became stale.
// WHY trim here instead of htmlspecialchars()?
// We store clean raw text using prepared statements and escape ONLY when outputting HTML (via e()).
// Calling htmlspecialchars() before DB storage would corrupt characters like "&" into "&amp;"!
$fullName = trim((string) ($_POST['full_name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$dob = trim((string) ($_POST['dob'] ?? ''));
$gender = trim((string) ($_POST['gender'] ?? ''));
$city = trim((string) ($_POST['city'] ?? ''));
$linkedinUrl = trim((string) ($_POST['linkedin_url'] ?? ''));
$githubUrl = trim((string) ($_POST['github_url'] ?? ''));

$degree = trim((string) ($_POST['degree'] ?? ''));
$college = trim((string) ($_POST['college'] ?? ''));
$branch = trim((string) ($_POST['branch'] ?? ''));
$yearSemester = trim((string) ($_POST['year_semester'] ?? ''));
$scoreType = trim((string) ($_POST['score_type'] ?? 'cgpa'));
$scoreValueRaw = trim((string) ($_POST['score_value'] ?? ''));
$twelfthRaw = trim((string) ($_POST['twelfth_percent'] ?? ''));
$tenthRaw = trim((string) ($_POST['tenth_percent'] ?? ''));

$rawInterests = isset($_POST['interests']) && is_array($_POST['interests']) ? $_POST['interests'] : [];
$preferredRole = trim((string) ($_POST['preferred_role'] ?? ''));
$preferredDuration = trim((string) ($_POST['preferred_duration'] ?? ''));
$preferredMode = trim((string) ($_POST['preferred_mode'] ?? ''));
$skillsTagsRaw = trim((string) ($_POST['skills_tags'] ?? ''));

$rawProjects = isset($_POST['projects']) && is_array($_POST['projects']) ? $_POST['projects'] : [];
$motivation = trim((string) ($_POST['motivation'] ?? ''));
$declaration = isset($_POST['declaration']) && $_POST['declaration'] === '1';

// Save safe old values so user does not have to re-type everything after a server error
$oldInput = [
    'full_name' => $fullName,
    'email' => $email,
    'phone' => $phone,
    'dob' => $dob,
    'gender' => $gender,
    'city' => $city,
    'linkedin_url' => $linkedinUrl,
    'github_url' => $githubUrl,
    'degree' => $degree,
    'college' => $college,
    'branch' => $branch,
    'year_semester' => $yearSemester,
    'score_type' => $scoreType,
    'score_value' => $scoreValueRaw,
    'twelfth_percent' => $twelfthRaw,
    'tenth_percent' => $tenthRaw,
    'interests' => array_values(array_filter($rawInterests, 'is_string')),
    'preferred_role' => $preferredRole,
    'preferred_duration' => $preferredDuration,
    'preferred_mode' => $preferredMode,
    'skills_tags' => $skillsTagsRaw,
    'projects' => [],
    'motivation' => $motivation,
    'declaration' => $declaration ? '1' : '',
];
foreach (array_slice($rawProjects, 0, MAX_PROJECTS) as $projDraft) {
    if (is_array($projDraft)) {
        $oldInput['projects'][] = [
            'title' => trim((string) ($projDraft['title'] ?? '')),
            'tech_stack' => trim((string) ($projDraft['tech_stack'] ?? '')),
            'description' => trim((string) ($projDraft['description'] ?? '')),
            'project_url' => trim((string) ($projDraft['project_url'] ?? '')),
        ];
    }
}

// 4. Verify CSRF token to ensure this POST originated from our own apply.php form
$submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!verify_csrf_token($submittedToken)) {
    // Keep only allowlisted interests when preserving draft after expired session
    $oldInput['interests'] = array_values(array_intersect($oldInput['interests'], get_technical_interests()));
    fail_and_redirect(
        ['Your session token expired or was invalid. Your typed details have been preserved—please review, re-attach your resume, and submit again.'],
        $oldInput
    );
}

// 5. Honeypot bot check — real humans never fill this off-screen field
$honeypot = isset($_POST['website_url']) && is_string($_POST['website_url']) ? trim($_POST['website_url']) : '';
if ($honeypot !== '') {
    rotate_csrf_token();
    fail_and_redirect(
        [],
        [],
        'Submission could not be accepted. Please try again normally.'
    );
}

$oldInput['interests'] = [];
$oldInput['projects'] = [];

$errors = [];

// 6. Independent server-side validation (NEVER trust client-side JS!)

// --- Step 1: Applicant Details ---
if ($fullName === '' || str_len($fullName) < 2 || str_len($fullName) > 80 || !preg_match("/^[A-Za-z][A-Za-z\\s.'-]{1,79}$/", $fullName)) {
    $errors[] = 'Full name must be 2–80 characters using letters, spaces, dots, hyphens, or apostrophes.';
}

$filteredEmail = filter_var($email, FILTER_VALIDATE_EMAIL);
if ($email === '' || $filteredEmail === false || str_len($email) > 120) {
    $errors[] = 'Please provide a valid email address.';
} else {
    $email = $filteredEmail;
}

if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
    $errors[] = 'Mobile number must be a valid 10-digit Indian number starting with 6, 7, 8, or 9.';
}

$age = calculate_age($dob);
if ($age === null) {
    $errors[] = 'Please provide a valid date of birth in the past.';
} elseif ($age < MIN_APPLICANT_AGE) {
    $errors[] = 'Applicants must be at least ' . MIN_APPLICANT_AGE . ' years old.';
}

if (!in_array($gender, get_gender_options(), true)) {
    $errors[] = 'Please select a valid gender option.';
}

if (str_len($city) < 2 || str_len($city) > 60) {
    $errors[] = 'City must be between 2 and 60 characters.';
}

if ($linkedinUrl !== '' && (str_len($linkedinUrl) > 255 || !is_valid_web_url($linkedinUrl))) {
    $errors[] = 'LinkedIn URL must start with http:// or https:// and be a valid URL.';
}

if ($githubUrl !== '' && (str_len($githubUrl) > 255 || !is_valid_web_url($githubUrl))) {
    $errors[] = 'GitHub URL must start with http:// or https:// and be a valid URL.';
}

// --- Step 2: Educational Qualifications ---
if (!in_array($degree, get_degree_options(), true)) {
    $errors[] = 'Please select a valid degree program.';
}

if (str_len($college) < 3 || str_len($college) > 120) {
    $errors[] = 'College / university name must be between 3 and 120 characters.';
}

if (str_len($branch) < 2 || str_len($branch) > 80) {
    $errors[] = 'Branch / specialization must be between 2 and 80 characters.';
}

if (!in_array($yearSemester, get_semester_options(), true)) {
    $errors[] = 'Please select a valid year / semester.';
}

if (!in_array($scoreType, ['cgpa', 'percentage'], true)) {
    $errors[] = 'Invalid score scale selected.';
}

$scoreMax = ($scoreType === 'percentage') ? 100.0 : 10.0;
$scoreLabel = ($scoreType === 'percentage') ? 'Percentage' : 'CGPA';
$scoreValue = is_numeric($scoreValueRaw) ? (float) $scoreValueRaw : -1.0;
if ($scoreValueRaw === '' || !is_numeric($scoreValueRaw) || $scoreValue < 0.0 || $scoreValue > $scoreMax) {
    $errors[] = "Current {$scoreLabel} must be a number between 0 and {$scoreMax}.";
}

$twelfthPercent = is_numeric($twelfthRaw) ? (float) $twelfthRaw : -1.0;
if ($twelfthRaw === '' || !is_numeric($twelfthRaw) || $twelfthPercent < 0.0 || $twelfthPercent > 100.0) {
    $errors[] = '12th / PUC percentage must be a number between 0 and 100.';
}

$tenthPercent = is_numeric($tenthRaw) ? (float) $tenthRaw : -1.0;
if ($tenthRaw === '' || !is_numeric($tenthRaw) || $tenthPercent < 0.0 || $tenthPercent > 100.0) {
    $errors[] = '10th / SSLC percentage must be a number between 0 and 100.';
}

// --- Step 3: Technical Interests & Role Preferences ---
$allowedInterests = get_technical_interests();
$selectedInterests = [];
foreach ($rawInterests as $item) {
    if (is_string($item)) {
        $cleanItem = trim($item);
        if (in_array($cleanItem, $allowedInterests, true) && !in_array($cleanItem, $selectedInterests, true)) {
            $selectedInterests[] = $cleanItem;
        }
    }
}
$oldInput['interests'] = $selectedInterests;
if (count($selectedInterests) === 0) {
    $errors[] = 'Please select at least one technical interest.';
}

if (!in_array($preferredRole, get_role_titles(), true)) {
    $errors[] = 'Please select a valid internship role from the list.';
}

if (!in_array($preferredDuration, get_duration_options(), true)) {
    $errors[] = 'Please choose a valid preferred duration.';
}

if (!in_array($preferredMode, get_mode_options(), true)) {
    $errors[] = 'Please choose a valid preferred work mode.';
}

// Parse & deduplicate comma-separated skill tags
$cleanTags = [];
if ($skillsTagsRaw !== '') {
    foreach (explode(',', $skillsTagsRaw) as $rawTag) {
        $t = trim($rawTag);
        if ($t === '') {
            continue;
        }
        $t = function_exists('mb_substr') ? mb_substr($t, 0, 32, 'UTF-8') : substr($t, 0, 32);
        $alreadyAdded = false;
        foreach ($cleanTags as $existing) {
            if (strcasecmp($existing, $t) === 0) {
                $alreadyAdded = true;
                break;
            }
        }
        if (!$alreadyAdded) {
            $cleanTags[] = $t;
        }
    }
}
if (count($cleanTags) === 0) {
    $errors[] = 'Please add at least one programming language or tool.';
} elseif (count($cleanTags) > 15) {
    $errors[] = 'You may list at most 15 languages or tools.';
}
$skillsTagsClean = implode(', ', $cleanTags);
$oldInput['skills_tags'] = $skillsTagsClean;

// --- Step 4: Project Experience Blocks ---
$cleanProjects = [];
$projectIndex = 0;
foreach ($rawProjects as $proj) {
    if (!is_array($proj)) {
        continue;
    }
    $projectIndex++;
    if ($projectIndex > MAX_PROJECTS) {
        $errors[] = 'You can submit at most ' . MAX_PROJECTS . ' projects.';
        break;
    }

    $pTitle = trim((string) ($proj['title'] ?? ''));
    $pTech = trim((string) ($proj['tech_stack'] ?? ''));
    $pDesc = trim((string) ($proj['description'] ?? ''));
    $pUrl = trim((string) ($proj['project_url'] ?? ''));

    $oldInput['projects'][] = [
        'title' => $pTitle,
        'tech_stack' => $pTech,
        'description' => $pDesc,
        'project_url' => $pUrl,
    ];

    if (str_len($pTitle) < 3 || str_len($pTitle) > 100) {
        $errors[] = "Project #{$projectIndex}: title must be between 3 and 100 characters.";
    }
    if (str_len($pTech) < 2 || str_len($pTech) > 140) {
        $errors[] = "Project #{$projectIndex}: technologies used must be between 2 and 140 characters.";
    }
    if (str_len($pDesc) < MIN_PROJECT_DESC_LEN || str_len($pDesc) > MAX_PROJECT_DESC_LEN) {
        $errors[] = "Project #{$projectIndex}: description must be between " . MIN_PROJECT_DESC_LEN . ' and ' . MAX_PROJECT_DESC_LEN . ' characters.';
    }
    if ($pUrl !== '' && (str_len($pUrl) > 255 || !is_valid_web_url($pUrl))) {
        $errors[] = "Project #{$projectIndex}: link must be a valid http:// or https:// URL.";
    }

    $cleanProjects[] = [
        'title' => $pTitle,
        'tech_stack' => $pTech,
        'description' => $pDesc,
        'project_url' => $pUrl,
    ];
}

if (count($cleanProjects) === 0) {
    $errors[] = 'Please include at least one project.';
}

// --- Step 4: Motivation & Declaration ---
$motivationLen = str_len($motivation);
if ($motivationLen < MIN_MOTIVATION_LEN || $motivationLen > MAX_MOTIVATION_LEN) {
    $errors[] = '"Why should we select you?" must be between ' . MIN_MOTIVATION_LEN . ' and ' . MAX_MOTIVATION_LEN . ' characters.';
}

if (!$declaration) {
    $errors[] = 'You must accept the declaration checkbox to submit your application.';
}

// --- Step 4: Secure Resume File Upload Validation ---
// WHY all these checks?
// Attackers can rename a malicious script (shell.php) to resume.pdf and bypass JS.
// We verify upload status, real temp file provenance, size, extension whitelist,
// server-side MIME detection (finfo), file magic bytes, and store under a random name!
$resumeOriginalName = '';
$resumeMime = '';
$resumeSize = 0;
$resumeExt = '';
$resumeTmpPath = '';

if (!isset($_FILES['resume']) || !is_array($_FILES['resume'])) {
    $errors[] = 'Please upload your resume file (PDF, DOC, or DOCX, max 2 MB).';
} else {
    $file = $_FILES['resume'];
    $uploadErr = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($uploadErr !== UPLOAD_ERR_OK) {
        $uploadMessages = [
            UPLOAD_ERR_INI_SIZE => 'Uploaded resume exceeds the server size limit (max 2 MB).',
            UPLOAD_ERR_FORM_SIZE => 'Uploaded resume exceeds the allowed size limit (max 2 MB).',
            UPLOAD_ERR_PARTIAL => 'Resume upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Please attach your resume (PDF, DOC, or DOCX, max 2 MB).',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temporary upload folder is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Server failed to write the uploaded resume.',
            UPLOAD_ERR_EXTENSION => 'Resume upload was blocked by a server extension.',
        ];
        $errors[] = $uploadMessages[$uploadErr] ?? 'Failed to upload resume. Please try again.';
    } else {
        $resumeTmpPath = (string) $file['tmp_name'];
        $resumeSize = (int) $file['size'];
        $resumeOriginalName = sanitize_display_filename((string) $file['name']);
        $resumeExt = strtolower((string) pathinfo($resumeOriginalName, PATHINFO_EXTENSION));

        if (!is_uploaded_file($resumeTmpPath)) {
            $errors[] = 'Invalid file upload source.';
        } elseif (!in_array($resumeExt, ALLOWED_RESUME_EXTENSIONS, true)) {
            $errors[] = 'Resume must be a PDF, DOC, or DOCX file.';
        } elseif ($resumeSize <= 0 || $resumeSize > MAX_RESUME_BYTES) {
            $errors[] = 'Resume file size must be between 1 byte and 2 MB.';
        } else {
            // Allowed MIME types per extension (never trust $_FILES['resume']['type'] from the browser!)
            $allowedMimesByExt = [
                'pdf' => ['application/pdf'],
                'doc' => ['application/msword', 'application/vnd.ms-office', 'application/cdfv2', 'application/octet-stream'],
                'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            ];

            if (class_exists('finfo')) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $detectedMime = (string) $finfo->file($resumeTmpPath);
                $resumeMime = $detectedMime;
                if (!in_array($detectedMime, $allowedMimesByExt[$resumeExt], true)) {
                    $errors[] = 'Uploaded file content does not match a valid ' . strtoupper($resumeExt) . ' document.';
                }
            } else {
                // Fallback canonical MIME if fileinfo extension is disabled on a local setup
                $fallbackMap = [
                    'pdf' => 'application/pdf',
                    'doc' => 'application/msword',
                    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                ];
                $resumeMime = $fallbackMap[$resumeExt];
            }

            // Extra defense-in-depth: confirm real file signature / OOXML ZIP structure
            if (!has_valid_file_signature($resumeTmpPath, $resumeExt)) {
                $errors[] = 'Uploaded file appears corrupted or spoofed. Please upload a genuine ' . strtoupper($resumeExt) . ' file.';
            }
        }
    }
}

// If ANY validation check failed, redirect back via PRG with all errors and old values
if (!empty($errors)) {
    fail_and_redirect($errors, $oldInput);
}

// 7. Persist file securely with a cryptographically random filename (prevents overwrites & guessing)
$storedFilename = '';
$destinationPath = '';
try {
    $uploadDir = ensure_upload_directory();
    $storedFilename = bin2hex(random_bytes(16)) . '.' . $resumeExt;
    $destinationPath = $uploadDir . DIRECTORY_SEPARATOR . $storedFilename;

    if (!move_uploaded_file($resumeTmpPath, $destinationPath)) {
        throw new RuntimeException('Could not save uploaded resume to disk.');
    }
    @chmod($destinationPath, 0644);
} catch (Throwable $ex) {
    error_log('InternLaunch upload error: ' . $ex->getMessage());
    fail_and_redirect(['Unable to store your resume file right now. Please try again.'], $oldInput);
}

// 8. Save application + project rows inside ONE atomic SQLite transaction using PDO prepared statements.
// WHY a transaction?
// If inserting project #2 fails, SQLite rolls back the entire application so we never store half-baked data!
$accessToken = bin2hex(random_bytes(16)); // Unguessable 32-hex token for private links

try {
    $pdo = get_db();
    $pdo->beginTransaction();

    $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $createdAtUtc = $nowUtc->format('Y-m-d\TH:i:s\Z');

    $insertApp = $pdo->prepare(<<<SQL
INSERT INTO applications (
    application_code, access_token, full_name, email, phone, dob, gender, city,
    linkedin_url, github_url, degree, college, branch, year_semester,
    score_type, score_value, twelfth_percent, tenth_percent,
    interests_json, preferred_role, preferred_duration, preferred_mode,
    skills_tags, motivation, resume_original_name, resume_stored_name,
    resume_mime, resume_size, declaration_accepted, created_at
) VALUES (
    NULL, :access_token, :full_name, :email, :phone, :dob, :gender, :city,
    :linkedin_url, :github_url, :degree, :college, :branch, :year_semester,
    :score_type, :score_value, :twelfth_percent, :tenth_percent,
    :interests_json, :preferred_role, :preferred_duration, :preferred_mode,
    :skills_tags, :motivation, :resume_original_name, :resume_stored_name,
    :resume_mime, :resume_size, 1, :created_at
)
SQL);

    $insertApp->execute([
        ':access_token' => $accessToken,
        ':full_name' => $fullName,
        ':email' => $email,
        ':phone' => $phone,
        ':dob' => $dob,
        ':gender' => $gender,
        ':city' => $city,
        ':linkedin_url' => $linkedinUrl,
        ':github_url' => $githubUrl,
        ':degree' => $degree,
        ':college' => $college,
        ':branch' => $branch,
        ':year_semester' => $yearSemester,
        ':score_type' => $scoreType,
        ':score_value' => round($scoreValue, 2),
        ':twelfth_percent' => round($twelfthPercent, 2),
        ':tenth_percent' => round($tenthPercent, 2),
        ':interests_json' => json_encode($selectedInterests, JSON_UNESCAPED_UNICODE),
        ':preferred_role' => $preferredRole,
        ':preferred_duration' => $preferredDuration,
        ':preferred_mode' => $preferredMode,
        ':skills_tags' => $skillsTagsClean,
        ':motivation' => $motivation,
        ':resume_original_name' => $resumeOriginalName,
        ':resume_stored_name' => $storedFilename,
        ':resume_mime' => $resumeMime,
        ':resume_size' => $resumeSize,
        ':created_at' => $createdAtUtc,
    ]);

    $applicationId = (int) $pdo->lastInsertId();
    $applicationCode = sprintf('INT-%s-%04d', $nowUtc->format('Y'), $applicationId);

    $updateCode = $pdo->prepare('UPDATE applications SET application_code = :code WHERE id = :id');
    $updateCode->execute([
        ':code' => $applicationCode,
        ':id' => $applicationId,
    ]);

    $insertProject = $pdo->prepare(<<<SQL
INSERT INTO application_projects (application_id, title, tech_stack, description, project_url)
VALUES (:application_id, :title, :tech_stack, :description, :project_url)
SQL);

    foreach ($cleanProjects as $project) {
        $insertProject->execute([
            ':application_id' => $applicationId,
            ':title' => $project['title'],
            ':tech_stack' => $project['tech_stack'],
            ':description' => $project['description'],
            ':project_url' => $project['project_url'],
        ]);
    }

    $pdo->commit();
} catch (Throwable $ex) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Remove orphan file if DB insert failed
    if ($destinationPath !== '' && file_exists($destinationPath)) {
        @unlink($destinationPath);
    }
    error_log('InternLaunch DB error: ' . $ex->getMessage());
    $msg = stripos($ex->getMessage(), 'locked') !== false || stripos($ex->getMessage(), 'busy') !== false
        ? 'The database is temporarily busy handling another submission. Please click Submit again in a moment.'
        : 'A server error occurred while saving your application. Please try again.';
    fail_and_redirect([$msg], $oldInput);
}

// 9. Rotate CSRF token
rotate_csrf_token();

// 10. PRG Redirect (HTTP 303) to private confirmation page using the random access token
redirect_to('confirmation.php?t=' . urlencode($accessToken));
