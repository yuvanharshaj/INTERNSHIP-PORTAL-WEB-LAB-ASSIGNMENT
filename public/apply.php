<?php
/**
 * apply.php
 * Component 4: Multi-Section Online Internship Application Form (4-Step Wizard)
 * Collects applicant details, educational qualifications, technical interests & role
 * preferences, dynamic project experience blocks, resume upload, and declaration.
 * Posts to process.php using a CSRF token, honeypot field, and PRG pattern.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
start_secure_session();

$pageTitle = 'Apply for Internship – InternLaunch';
$pageDescription = 'Submit your startup internship application with academic details, technical interests, project experience, and resume upload.';
$activePage = 'apply';
$loadValidationScript = true;

// Retrieve any validation errors / old values flashed by process.php after a failed POST
$formErrors = $_SESSION['form_errors'] ?? [];
$old = $_SESSION['form_old'] ?? [];
$flashNotice = $_SESSION['form_notice'] ?? '';
unset($_SESSION['form_errors'], $_SESSION['form_old'], $_SESSION['form_notice']);

$roles = get_internship_roles();
$roleTitles = get_role_titles();
$interestsCatalog = get_technical_interests();
$genders = get_gender_options();
$degrees = get_degree_options();
$semesters = get_semester_options();
$durations = get_duration_options();
$modes = get_mode_options();

// Support pre-selecting a role when clicking "Apply" on a specific Home page card
$requestedRole = isset($_GET['role']) && is_string($_GET['role']) ? trim($_GET['role']) : '';
$selectedRole = (string) ($old['preferred_role'] ?? '');
if ($selectedRole === '' && $requestedRole !== '' && in_array($requestedRole, $roleTitles, true)) {
    $selectedRole = $requestedRole;
}

$oldInterests = isset($old['interests']) && is_array($old['interests']) ? $old['interests'] : [];
$oldScoreType = ($old['score_type'] ?? 'cgpa') === 'percentage' ? 'percentage' : 'cgpa';
$oldDuration = (string) ($old['preferred_duration'] ?? '');
$oldMode = (string) ($old['preferred_mode'] ?? '');
$oldProjects = isset($old['projects']) && is_array($old['projects']) && count($old['projects']) > 0
    ? array_values($old['projects'])
    : [['title' => '', 'tech_stack' => '', 'description' => '', 'project_url' => '']];

$csrfToken = get_csrf_token();

// Quick-add tag suggestions for Step 3
$suggestedSkills = ['Java', 'Python', 'C#', 'JavaScript', 'Node.js', 'Express.js', 'PHP', 'HTML/CSS', 'React', 'SQL', 'SQLite', 'Docker', 'Git', 'REST APIs'];

require __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="index.php">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Apply</span>
        </nav>
        <span class="eyebrow">Component 4 &middot; Online Registration Form</span>
        <h1 class="page-title">Startup Internship Application</h1>
        <p class="page-subtitle">
            Complete all four steps below. Every field is validated live in your browser and independently re-validated on the server before saving.
        </p>
    </div>
</section>

<div class="page-body">
    <div class="container wizard-shell">

        <!-- Academic Demo Privacy Notice -->
        <div class="alert alert-info" role="note">
            <strong>Academic Demo &amp; Privacy Notice</strong>
            This website is a college Web Technology Lab demonstration. Please do <strong>not</strong> enter sensitive real data (such as Aadhaar numbers, bank details, or passwords).
        </div>

        <!-- Shown only when JavaScript is disabled -->
        <noscript>
            <div class="alert alert-warning" role="status">
                <strong>JavaScript is disabled</strong>
                All four sections remain open and typeable below. You can still submit the form—PHP will validate every field on the server.
            </div>
        </noscript>

        <!-- Revealed by validation.js only if jQuery failed to load -->
        <div class="alert alert-warning" id="scriptFailBanner" role="alert" hidden>
            <strong>Interactive helper script did not load</strong>
            All inputs remain usable. Fill every field and click Submit—the server validates everything independently.
        </div>

        <?php if ($flashNotice !== ''): ?>
            <div class="alert alert-warning" role="status">
                <strong>Notice</strong>
                <?= e($flashNotice) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($formErrors)): ?>
            <div class="alert alert-error" role="alert" id="serverErrorBanner">
                <h3>Please fix the following issues before submitting:</h3>
                <ul>
                    <?php foreach ($formErrors as $errMsg): ?>
                        <li><?= e((string) $errMsg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- 4-Step Progress Bar (hidden cleanly if JS is disabled so user sees all sections) -->
        <div class="wizard-progress js-only" aria-label="Application progress">
            <div class="progress-track" role="progressbar" aria-valuemin="25" aria-valuemax="100" aria-valuenow="25" id="progressBarTrack">
                <div class="progress-fill" id="progressFill"></div>
            </div>
            <ol class="stepper" id="wizardStepper">
                <li>
                    <button type="button" class="stepper-btn is-active" data-step-target="1">
                        <span class="stepper-num">1</span>
                        <span class="stepper-label">Applicant Details</span>
                    </button>
                </li>
                <li>
                    <button type="button" class="stepper-btn" data-step-target="2">
                        <span class="stepper-num">2</span>
                        <span class="stepper-label">Education</span>
                    </button>
                </li>
                <li>
                    <button type="button" class="stepper-btn" data-step-target="3">
                        <span class="stepper-num">3</span>
                        <span class="stepper-label">Interests &amp; Role</span>
                    </button>
                </li>
                <li>
                    <button type="button" class="stepper-btn" data-step-target="4">
                        <span class="stepper-num">4</span>
                        <span class="stepper-label">Projects &amp; Resume</span>
                    </button>
                </li>
            </ol>
        </div>

        <form
            id="internshipForm"
            class="wizard-card"
            action="process.php"
            method="POST"
            enctype="multipart/form-data"
            novalidate
        >
            <!-- CSRF token prevents cross-site request forgery attacks -->
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <!-- Honeypot field: hidden from human users, bots often fill every input -->
            <div class="hp-field" aria-hidden="true">
                <label for="website_url">Leave this field blank</label>
                <input type="text" id="website_url" name="website_url" tabindex="-1" autocomplete="off">
            </div>

            <!-- ===================== STEP 1: APPLICANT DETAILS ===================== -->
            <fieldset class="wizard-step is-active" data-step="1" id="step-1">
                <legend class="sr-only">Step 1: Applicant Details</legend>
                <div class="step-heading">
                    <h2>Step 1 of 4 — Applicant Details</h2>
                    <p>Tell us who you are and how startups can reach you for interviews.</p>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="full_name">Full Name <span class="required-star">*</span></label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            class="form-control"
                            placeholder="e.g., John Doe"
                            value="<?= e((string) ($old['full_name'] ?? '')) ?>"
                            autocomplete="name"
                            maxlength="80"
                            aria-describedby="err_full_name"
                            required
                        >
                        <span class="field-error" id="err_full_name" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="email">Email Address <span class="required-star">*</span></label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="you@example.com"
                            value="<?= e((string) ($old['email'] ?? '')) ?>"
                            autocomplete="email"
                            maxlength="120"
                            aria-describedby="err_email"
                            required
                        >
                        <span class="field-error" id="err_email" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="phone">Indian Mobile Number <span class="required-star">*</span></label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            class="form-control"
                            placeholder="10 digits starting with 6–9"
                            inputmode="numeric"
                            maxlength="10"
                            value="<?= e((string) ($old['phone'] ?? '')) ?>"
                            autocomplete="tel-national"
                            aria-describedby="err_phone"
                            required
                        >
                        <span class="field-error" id="err_phone" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="dob">Date of Birth <span class="required-star">*</span></label>
                        <input
                            type="date"
                            id="dob"
                            name="dob"
                            class="form-control"
                            value="<?= e((string) ($old['dob'] ?? '')) ?>"
                            aria-describedby="hint_dob err_dob"
                            required
                        >
                        <span class="field-hint" id="hint_dob">Applicants must be at least 17 years old.</span>
                        <span class="field-error" id="err_dob" role="alert"></span>
                        <span class="field-valid" id="ok_dob"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="gender">Gender <span class="required-star">*</span></label>
                        <select id="gender" name="gender" class="form-control" aria-describedby="err_gender" required>
                            <option value="">Select gender...</option>
                            <?php foreach ($genders as $g): ?>
                                <option value="<?= e($g) ?>" <?= (($old['gender'] ?? '') === $g) ? 'selected' : '' ?>>
                                    <?= e($g) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="err_gender" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="city">Current City <span class="required-star">*</span></label>
                        <input
                            type="text"
                            id="city"
                            name="city"
                            class="form-control"
                            placeholder="e.g., Bengaluru"
                            value="<?= e((string) ($old['city'] ?? '')) ?>"
                            autocomplete="address-level2"
                            maxlength="60"
                            aria-describedby="err_city"
                            required
                        >
                        <span class="field-error" id="err_city" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="linkedin_url">LinkedIn URL <span class="optional-tag">(Optional)</span></label>
                        <input
                            type="url"
                            id="linkedin_url"
                            name="linkedin_url"
                            class="form-control"
                            placeholder="https://linkedin.com/in/your-profile"
                            value="<?= e((string) ($old['linkedin_url'] ?? '')) ?>"
                            maxlength="255"
                            aria-describedby="err_linkedin_url"
                        >
                        <span class="field-error" id="err_linkedin_url" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="github_url">GitHub URL <span class="optional-tag">(Optional)</span></label>
                        <input
                            type="url"
                            id="github_url"
                            name="github_url"
                            class="form-control"
                            placeholder="https://github.com/your-username"
                            value="<?= e((string) ($old['github_url'] ?? '')) ?>"
                            maxlength="255"
                            aria-describedby="err_github_url"
                        >
                        <span class="field-error" id="err_github_url" role="alert"></span>
                    </div>
                </div>
            </fieldset>

            <!-- ===================== STEP 2: EDUCATION ===================== -->
            <fieldset class="wizard-step" data-step="2" id="step-2">
                <legend class="sr-only">Step 2: Educational Qualifications</legend>
                <div class="step-heading">
                    <h2>Step 2 of 4 — Educational Qualifications</h2>
                    <p>Share your current degree progress along with your Class XII and Class X scores.</p>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="degree">Degree / Program <span class="required-star">*</span></label>
                        <select id="degree" name="degree" class="form-control" aria-describedby="err_degree" required>
                            <option value="">Select degree...</option>
                            <?php foreach ($degrees as $deg): ?>
                                <option value="<?= e($deg) ?>" <?= (($old['degree'] ?? '') === $deg) ? 'selected' : '' ?>>
                                    <?= e($deg) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="err_degree" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="year_semester">Year / Semester <span class="required-star">*</span></label>
                        <select id="year_semester" name="year_semester" class="form-control" aria-describedby="err_year_semester" required>
                            <option value="">Select semester...</option>
                            <?php foreach ($semesters as $sem): ?>
                                <option value="<?= e($sem) ?>" <?= (($old['year_semester'] ?? '') === $sem) ? 'selected' : '' ?>>
                                    <?= e($sem) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="err_year_semester" role="alert"></span>
                    </div>

                    <div class="form-group form-group-full">
                        <label class="form-label" for="college">College / University Name <span class="required-star">*</span></label>
                        <input
                            type="text"
                            id="college"
                            name="college"
                            class="form-control"
                            placeholder="e.g., East Point College of Engineering &amp; Technology"
                            value="<?= e((string) ($old['college'] ?? '')) ?>"
                            maxlength="120"
                            aria-describedby="err_college"
                            required
                        >
                        <span class="field-error" id="err_college" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="branch">Branch / Specialization <span class="required-star">*</span></label>
                        <input
                            type="text"
                            id="branch"
                            name="branch"
                            class="form-control"
                            placeholder="e.g., Computer Science &amp; Engineering"
                            value="<?= e((string) ($old['branch'] ?? '')) ?>"
                            maxlength="80"
                            aria-describedby="err_branch"
                            required
                        >
                        <span class="field-error" id="err_branch" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="score_value">Current CGPA / Percentage <span class="required-star">*</span></label>
                        <div class="score-combo">
                            <select id="score_type" name="score_type" class="form-control" aria-label="Score scale">
                                <option value="cgpa" <?= $oldScoreType === 'cgpa' ? 'selected' : '' ?>>CGPA (0–10)</option>
                                <option value="percentage" <?= $oldScoreType === 'percentage' ? 'selected' : '' ?>>Percent (0–100)</option>
                            </select>
                            <input
                                type="number"
                                id="score_value"
                                name="score_value"
                                class="form-control"
                                step="0.01"
                                min="0"
                                max="<?= $oldScoreType === 'cgpa' ? '10' : '100' ?>"
                                placeholder="<?= $oldScoreType === 'cgpa' ? 'e.g., 8.45' : 'e.g., 84.5' ?>"
                                value="<?= e((string) ($old['score_value'] ?? '')) ?>"
                                aria-describedby="err_score_value"
                                required
                            >
                        </div>
                        <span class="field-error" id="err_score_value" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="twelfth_percent">12th / PUC Percentage (%) <span class="required-star">*</span></label>
                        <input
                            type="number"
                            id="twelfth_percent"
                            name="twelfth_percent"
                            class="form-control"
                            step="0.01"
                            min="0"
                            max="100"
                            placeholder="0 to 100 (e.g., 88.5)"
                            value="<?= e((string) ($old['twelfth_percent'] ?? '')) ?>"
                            aria-describedby="err_twelfth_percent"
                            required
                        >
                        <span class="field-error" id="err_twelfth_percent" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="tenth_percent">10th / SSLC Percentage (%) <span class="required-star">*</span></label>
                        <input
                            type="number"
                            id="tenth_percent"
                            name="tenth_percent"
                            class="form-control"
                            step="0.01"
                            min="0"
                            max="100"
                            placeholder="0 to 100 (e.g., 91.2)"
                            value="<?= e((string) ($old['tenth_percent'] ?? '')) ?>"
                            aria-describedby="err_tenth_percent"
                            required
                        >
                        <span class="field-error" id="err_tenth_percent" role="alert"></span>
                    </div>
                </div>
            </fieldset>

            <!-- ===================== STEP 3: INTERESTS & PREFERENCES ===================== -->
            <fieldset class="wizard-step" data-step="3" id="step-3">
                <legend class="sr-only">Step 3: Technical Interests and Role Preferences</legend>
                <div class="step-heading">
                    <h2>Step 3 of 4 — Technical Interests &amp; Role</h2>
                    <p>Help us match you with the right startup team, mentorship track, and schedule.</p>
                </div>

                <div class="form-group">
                    <span class="form-label">Technical Interests <span class="required-star">*</span> <span class="optional-tag">(Select at least 1)</span></span>
                    <div class="option-grid" id="interestsGroup" aria-describedby="err_interests">
                        <?php foreach ($interestsCatalog as $interest): ?>
                            <?php $checked = in_array($interest, $oldInterests, true); ?>
                            <label class="option-card<?= $checked ? ' is-selected' : '' ?>">
                                <input
                                    type="checkbox"
                                    name="interests[]"
                                    value="<?= e($interest) ?>"
                                    <?= $checked ? 'checked' : '' ?>
                                >
                                <span><?= e($interest) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <span class="field-error" id="err_interests" role="alert"></span>
                </div>

                <div class="form-grid">
                    <div class="form-group form-group-full">
                        <label class="form-label" for="preferred_role">Preferred Internship Role <span class="required-star">*</span></label>
                        <select id="preferred_role" name="preferred_role" class="form-control" aria-describedby="err_preferred_role" required>
                            <option value="">Choose a role...</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= e($role['title']) ?>" <?= $selectedRole === $role['title'] ? 'selected' : '' ?>>
                                    <?= e($role['title']) ?> — <?= e($role['startup']) ?> (<?= e($role['stipend']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="field-error" id="err_preferred_role" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <span class="form-label">Preferred Duration <span class="required-star">*</span></span>
                        <div class="option-grid option-grid-3" id="durationGroup" aria-describedby="err_preferred_duration">
                            <?php foreach ($durations as $dur): ?>
                                <?php $durChecked = ($oldDuration === $dur); ?>
                                <label class="option-card<?= $durChecked ? ' is-selected' : '' ?>">
                                    <input
                                        type="radio"
                                        name="preferred_duration"
                                        value="<?= e($dur) ?>"
                                        <?= $durChecked ? 'checked' : '' ?>
                                    >
                                    <span><?= e($dur) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <span class="field-error" id="err_preferred_duration" role="alert"></span>
                    </div>

                    <div class="form-group">
                        <span class="form-label">Preferred Work Mode <span class="required-star">*</span></span>
                        <div class="option-grid option-grid-3" id="modeGroup" aria-describedby="err_preferred_mode">
                            <?php foreach ($modes as $mode): ?>
                                <?php $modeChecked = ($oldMode === $mode); ?>
                                <label class="option-card<?= $modeChecked ? ' is-selected' : '' ?>">
                                    <input
                                        type="radio"
                                        name="preferred_mode"
                                        value="<?= e($mode) ?>"
                                        <?= $modeChecked ? 'checked' : '' ?>
                                    >
                                    <span><?= e($mode) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <span class="field-error" id="err_preferred_mode" role="alert"></span>
                    </div>
                </div>

                <div class="form-group mt-2">
                    <label class="form-label" for="skillsTagsHidden">Languages &amp; Tools <span class="required-star">*</span> <span class="optional-tag">(Comma-separated; tag pills activate with JS)</span></label>
                    <!-- Real visible text input by default so users can ALWAYS type even if JS fails! -->
                    <input type="text" class="form-control" name="skills_tags" id="skillsTagsHidden" placeholder="e.g., Java, Python, SQLite" value="<?= e((string) ($old['skills_tags'] ?? '')) ?>" aria-describedby="err_skills_tags" required>
                    <div id="tagUiWrapper" class="js-only" hidden>
                        <div class="tag-input-box" id="tagInputBox">
                            <input
                                type="text"
                                id="skillTagInput"
                                class="tag-text-input"
                                placeholder="Type a skill (e.g., Java, Docker) and press Enter"
                                autocomplete="off"
                            >
                        </div>
                        <div class="tag-suggestions" aria-label="Quick-add popular skills">
                            <?php foreach ($suggestedSkills as $s): ?>
                                <button type="button" class="tag-suggestion-btn" data-add-tag="<?= e($s) ?>">+ <?= e($s) ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <span class="field-error" id="err_skills_tags" role="alert"></span>
                </div>
            </fieldset>

            <!-- ===================== STEP 4: PROJECTS, RESUME & DECLARATION ===================== -->
            <fieldset class="wizard-step" data-step="4" id="step-4">
                <legend class="sr-only">Step 4: Project Experience, Resume Upload, and Declaration</legend>
                <div class="step-heading">
                    <h2>Step 4 of 4 — Projects, Resume &amp; Final Statement</h2>
                    <p>Highlight at least one project you have built, attach your resume, and confirm your declaration.</p>
                </div>

                <div class="form-group">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.65rem;">
                        <span class="form-label mb-0">Project Experience <span class="required-star">*</span> <span class="optional-tag">(1 to 5 projects)</span></span>
                        <button type="button" class="btn btn-outline-accent btn-sm" id="addProjectBtn">+ Add Another Project</button>
                    </div>

                    <div class="projects-list" id="projectsContainer">
                        <?php foreach ($oldProjects as $idx => $proj): ?>
                            <div class="project-block" data-project-index="<?= (int) $idx ?>">
                                <div class="project-block-header">
                                    <h3 class="project-block-title">Project #<?= (int) ($idx + 1) ?></h3>
                                    <button type="button" class="btn btn-danger-ghost remove-project-btn" <?= count($oldProjects) <= 1 ? 'hidden' : '' ?>>Remove</button>
                                </div>
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label" for="project_title_<?= (int) $idx ?>">Project Title <span class="required-star">*</span></label>
                                        <input
                                            type="text"
                                            id="project_title_<?= (int) $idx ?>"
                                            name="projects[<?= (int) $idx ?>][title]"
                                            class="form-control proj-title"
                                            placeholder="e.g., Campus Issue Tracker API"
                                            maxlength="100"
                                            value="<?= e((string) ($proj['title'] ?? '')) ?>"
                                            required
                                        >
                                        <span class="field-error" role="alert"></span>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="project_tech_<?= (int) $idx ?>">Technologies Used <span class="required-star">*</span></label>
                                        <input
                                            type="text"
                                            id="project_tech_<?= (int) $idx ?>"
                                            name="projects[<?= (int) $idx ?>][tech_stack]"
                                            class="form-control proj-tech"
                                            placeholder="e.g., Node.js, Express, SQLite"
                                            maxlength="140"
                                            value="<?= e((string) ($proj['tech_stack'] ?? '')) ?>"
                                            required
                                        >
                                        <span class="field-error" role="alert"></span>
                                    </div>
                                    <div class="form-group form-group-full">
                                        <label class="form-label" for="project_desc_<?= (int) $idx ?>">Description <span class="required-star">*</span> <span class="optional-tag">(Min 30 characters)</span></label>
                                        <textarea
                                            id="project_desc_<?= (int) $idx ?>"
                                            name="projects[<?= (int) $idx ?>][description]"
                                            class="form-control proj-desc"
                                            placeholder="What problem did it solve, what did you build, and what was the outcome?"
                                            maxlength="600"
                                            required
                                        ><?= e((string) ($proj['description'] ?? '')) ?></textarea>
                                        <span class="field-error" role="alert"></span>
                                    </div>
                                    <div class="form-group form-group-full">
                                        <label class="form-label" for="project_url_<?= (int) $idx ?>">Project / GitHub Link <span class="optional-tag">(Optional)</span></label>
                                        <input
                                            type="url"
                                            id="project_url_<?= (int) $idx ?>"
                                            name="projects[<?= (int) $idx ?>][project_url]"
                                            class="form-control proj-url"
                                            placeholder="https://github.com/username/repo"
                                            maxlength="255"
                                            value="<?= e((string) ($proj['project_url'] ?? '')) ?>"
                                        >
                                        <span class="field-error" role="alert"></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Drag-and-drop Resume Upload -->
                <div class="form-group">
                    <label class="form-label" for="resume">Upload Resume <span class="required-star">*</span> <span class="optional-tag">(PDF, DOC, or DOCX &middot; Max 2 MB)</span></label>
                    <div class="upload-dropzone" id="resumeDropzone">
                        <input
                            type="file"
                            id="resume"
                            name="resume"
                            class="upload-file-input"
                            accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                            aria-describedby="err_resume"
                            required
                        >
                        <div class="upload-icon" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                        </div>
                        <p class="upload-title">Drag &amp; drop your resume here, or click to browse</p>
                        <p class="upload-subtitle">Accepted formats: .pdf, .doc, .docx &middot; Maximum file size: 2 MB</p>
                    </div>

                    <div class="file-preview" id="filePreview" aria-live="polite">
                        <div class="file-preview-info">
                            <span class="badge badge-success" id="filePreviewExt">PDF</span>
                            <div style="min-width: 0;">
                                <div class="file-preview-name" id="filePreviewName"></div>
                                <div class="file-preview-meta" id="filePreviewMeta"></div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-danger-ghost" id="clearFileBtn">Remove</button>
                    </div>
                    <span class="field-error" id="err_resume" role="alert"></span>
                </div>

                <!-- Motivation Statement -->
                <div class="form-group">
                    <label class="form-label" for="motivation">Why should we select you? <span class="required-star">*</span></label>
                    <textarea
                        id="motivation"
                        name="motivation"
                        class="form-control"
                        placeholder="Share what excites you about startups, your strongest technical strengths, and what you hope to learn during this internship (50–1000 characters)."
                        maxlength="1000"
                        aria-describedby="charCounter err_motivation"
                        required
                    ><?= e((string) ($old['motivation'] ?? '')) ?></textarea>
                    <div class="char-counter-row">
                        <span>Minimum 50 characters required</span>
                        <span class="char-counter" id="charCounter">0 / 1000</span>
                    </div>
                    <span class="field-error" id="err_motivation" role="alert"></span>
                </div>

                <!-- Declaration Checkbox -->
                <div class="declaration-box">
                    <label class="declaration-label" for="declaration">
                        <input
                            type="checkbox"
                            id="declaration"
                            name="declaration"
                            value="1"
                            aria-describedby="err_declaration"
                            <?= !empty($old['declaration']) ? 'checked' : '' ?>
                            required
                        >
                        <span>
                            I hereby declare that all details provided in this internship application—including my academic scores, project experience, and attached resume—are true and accurate to the best of my knowledge.
                        </span>
                    </label>
                    <span class="field-error" id="err_declaration" role="alert"></span>
                </div>
            </fieldset>

            <!-- Wizard Footer Controls: Submit is NOT disabled in raw HTML! -->
            <div class="wizard-actions">
                <button type="button" class="btn btn-secondary js-only" id="prevStepBtn" hidden>&larr; Back</button>
                <div class="wizard-actions-right">
                    <button type="button" class="btn btn-primary js-only" id="nextStepBtn">Next Step &rarr;</button>
                    <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">Submit Application</button>
                </div>
            </div>
            <p class="submit-status-hint js-only" id="submitStatusHint" aria-live="polite" hidden></p>
        </form>
    </div>
</div>

<!-- Template cloned by jQuery when the applicant clicks "+ Add Another Project" -->
<template id="projectBlockTemplate">
    <div class="project-block" data-project-index="__INDEX__">
        <div class="project-block-header">
            <h3 class="project-block-title">Project #__NUM__</h3>
            <button type="button" class="btn btn-danger-ghost remove-project-btn">Remove</button>
        </div>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="project_title___INDEX__">Project Title <span class="required-star">*</span></label>
                <input
                    type="text"
                    id="project_title___INDEX__"
                    name="projects[__INDEX__][title]"
                    class="form-control proj-title"
                    placeholder="e.g., Real-Time Attendance Tracker"
                    maxlength="100"
                    required
                >
                <span class="field-error" role="alert"></span>
            </div>
            <div class="form-group">
                <label class="form-label" for="project_tech___INDEX__">Technologies Used <span class="required-star">*</span></label>
                <input
                    type="text"
                    id="project_tech___INDEX__"
                    name="projects[__INDEX__][tech_stack]"
                    class="form-control proj-tech"
                    placeholder="e.g., Python, Flask, SQLite"
                    maxlength="140"
                    required
                >
                <span class="field-error" role="alert"></span>
            </div>
            <div class="form-group form-group-full">
                <label class="form-label" for="project_desc___INDEX__">Description <span class="required-star">*</span> <span class="optional-tag">(Min 30 characters)</span></label>
                <textarea
                    id="project_desc___INDEX__"
                    name="projects[__INDEX__][description]"
                    class="form-control proj-desc"
                    placeholder="What problem did it solve, what did you build, and what was the outcome?"
                    maxlength="600"
                    required
                ></textarea>
                <span class="field-error" role="alert"></span>
            </div>
            <div class="form-group form-group-full">
                <label class="form-label" for="project_url___INDEX__">Project / GitHub Link <span class="optional-tag">(Optional)</span></label>
                <input
                    type="url"
                    id="project_url___INDEX__"
                    name="projects[__INDEX__][project_url]"
                    class="form-control proj-url"
                    placeholder="https://github.com/username/repo"
                    maxlength="255"
                >
                <span class="field-error" role="alert"></span>
            </div>
        </div>
    </div>
</template>

<?php require __DIR__ . '/../includes/footer.php'; ?>
