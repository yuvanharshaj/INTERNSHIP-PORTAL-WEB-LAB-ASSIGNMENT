/**
 * assets/js/validation.js
 * Client-side validation, 4-step wizard controller, interactive skill tag input,
 * dynamic jQuery project blocks, and drag-and-drop resume preview for apply.php.
 *
 * IMPORTANT FOR VIVA:
 * Client-side validation improves user experience with instant inline feedback and
 * zero alert() popups. However, users can bypass JavaScript via DevTools or curl —
 * so process.php independently re-validates every single rule on the server.
 */

(function () {
    'use strict';

    var formEl = document.getElementById('internshipForm');
    if (!formEl) {
        return;
    }

    // Graceful guard: if jQuery failed to load (CDN + local fallback), reveal warning
    // banner and leave the plain HTML form 100% visible, typeable, and submittable.
    if (typeof window.jQuery === 'undefined') {
        var warnBanner = document.getElementById('scriptFailBanner');
        if (warnBanner) {
            warnBanner.hidden = false;
        }
        return;
    }

    var $ = window.jQuery;
    var $form = $(formEl);

    // Upgrade visible skills text input into interactive pill tag box only when JS runs
    $('#skillsTagsHidden').attr('type', 'hidden');
    $('#tagUiWrapper').prop('hidden', false);

    // ---------- Constants (mirror includes/functions.php so client & server agree) ----------
    var TOTAL_STEPS = 4;
    var MAX_PROJECTS = 5;
    var MAX_TAGS = 15;
    var MAX_RESUME_BYTES = 2 * 1024 * 1024; // 2 MB
    var ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx'];
    var MIN_AGE = 17;
    var MIN_PROJECT_DESC = 30;
    var MAX_PROJECT_DESC = 600;
    var MIN_MOTIVATION = 50;
    var MAX_MOTIVATION = 1000;

    // Regex patterns used for immediate format feedback
    var NAME_REGEX = /^[A-Za-z][A-Za-z\s.'-]{1,79}$/;
    var EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    var INDIAN_MOBILE_REGEX = /^[6-9]\d{9}$/;

    // Track wizard state
    var currentStep = 1;
    var maxReachedStep = 1;
    var tags = [];

    // Cached DOM references
    var $prevBtn = $('#prevStepBtn');
    var $nextBtn = $('#nextStepBtn');
    var $submitBtn = $('#submitBtn');
    var $submitHint = $('#submitStatusHint');
    var $progressFill = $('#progressFill');
    var $progressTrack = $('#progressBarTrack');
    var $projectsContainer = $('#projectsContainer');
    var $addProjectBtn = $('#addProjectBtn');
    var $skillsHidden = $('#skillsTagsHidden');
    var $tagBox = $('#tagInputBox');
    var $tagInput = $('#skillTagInput');
    var $resumeInput = $('#resume');
    var $dropzone = $('#resumeDropzone');
    var $filePreview = $('#filePreview');
    var $motivation = $('#motivation');
    var $charCounter = $('#charCounter');

    // ---------- Reusable Inline UI Helpers (no alert() popups anywhere!) ----------

    /**
     * Show a red inline error message beneath a field and mark it invalid for
     * screen readers (aria-invalid="true").
     */
    function setFieldError($input, message, errorSelector) {
        var $err = errorSelector ? $(errorSelector) : $input.closest('.form-group').find('.field-error').first();
        $input.removeClass('is-valid').addClass('is-invalid').attr('aria-invalid', 'true');
        $err.text(message).addClass('is-visible');
        return false;
    }

    /**
     * Clear any error message and optionally paint a green valid border.
     * Optional empty fields stay neutral instead of turning green.
     */
    function setFieldValid($input, errorSelector, showGreen) {
        var $err = errorSelector ? $(errorSelector) : $input.closest('.form-group').find('.field-error').first();
        $input.removeClass('is-invalid').attr('aria-invalid', 'false');
        if (showGreen !== false) {
            $input.addClass('is-valid');
        } else {
            $input.removeClass('is-valid');
        }
        $err.text('').removeClass('is-visible');
        return true;
    }

    /**
     * Strictly verify optional URLs start with http:// or https://.
     * Using the built-in URL parser avoids fragile hand-written URL regexes.
     */
    function isValidWebUrl(raw) {
        try {
            var parsed = new URL(raw);
            return parsed.protocol === 'http:' || parsed.protocol === 'https:';
        } catch (err) {
            return false;
        }
    }

    /**
     * Compute exact completed age in years from a YYYY-MM-DD date string.
     * Checking month and day prevents counting someone who turns 17 later this year.
     */
    function computeExactAge(dobValue) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(dobValue)) {
            return null;
        }
        var parts = dobValue.split('-').map(Number);
        var birthDate = new Date(parts[0], parts[1] - 1, parts[2]);

        // Guard against impossible calendar dates like 2005-02-31
        if (
            birthDate.getFullYear() !== parts[0] ||
            birthDate.getMonth() !== parts[1] - 1 ||
            birthDate.getDate() !== parts[2]
        ) {
            return null;
        }

        var today = new Date();
        today.setHours(0, 0, 0, 0);
        if (birthDate > today) {
            return null;
        }

        var age = today.getFullYear() - birthDate.getFullYear();
        var monthDiff = today.getMonth() - birthDate.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age -= 1;
        }
        return age;
    }

    function formatBytes(bytes) {
        if (bytes < 1024) {
            return bytes + ' B';
        }
        if (bytes < 1024 * 1024) {
            return (bytes / 1024).toFixed(1) + ' KB';
        }
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    // ---------- Individual Field Validators ----------
    // Each accepts `silent = true` when checking overall submit eligibility so
    // untouched fields don't flash red before the user interacts with them.

    function validateFullName(silent) {
        var $el = $('#full_name');
        var val = $.trim($el.val());
        if (val === '') {
            return silent ? false : setFieldError($el, 'Please enter your full name.', '#err_full_name');
        }
        if (val.length < 2 || !NAME_REGEX.test(val)) {
            return silent ? false : setFieldError($el, 'Use 2–80 letters, spaces, dots, hyphens, or apostrophes only.', '#err_full_name');
        }
        return silent ? true : setFieldValid($el, '#err_full_name');
    }

    function validateEmail(silent) {
        var $el = $('#email');
        var val = $.trim($el.val());
        if (val === '') {
            return silent ? false : setFieldError($el, 'Email address is required.', '#err_email');
        }
        if (!EMAIL_REGEX.test(val)) {
            return silent ? false : setFieldError($el, 'Enter a valid email address (e.g., name@domain.com).', '#err_email');
        }
        return silent ? true : setFieldValid($el, '#err_email');
    }

    function validatePhone(silent) {
        var $el = $('#phone');
        var val = $.trim($el.val());
        if (val === '') {
            return silent ? false : setFieldError($el, 'Mobile number is required.', '#err_phone');
        }
        if (!INDIAN_MOBILE_REGEX.test(val)) {
            return silent ? false : setFieldError($el, 'Enter a valid 10-digit Indian mobile number starting with 6, 7, 8, or 9.', '#err_phone');
        }
        return silent ? true : setFieldValid($el, '#err_phone');
    }

    function validateDob(silent) {
        var $el = $('#dob');
        var $ok = $('#ok_dob');
        var val = $.trim($el.val());
        if (val === '') {
            if (!silent) {
                $ok.text('').removeClass('is-visible');
                return setFieldError($el, 'Date of birth is required.', '#err_dob');
            }
            return false;
        }
        var age = computeExactAge(val);
        if (age === null) {
            if (!silent) {
                $ok.text('').removeClass('is-visible');
                return setFieldError($el, 'Please enter a valid date of birth in the past.', '#err_dob');
            }
            return false;
        }
        if (age < MIN_AGE) {
            if (!silent) {
                $ok.text('').removeClass('is-visible');
                return setFieldError($el, 'You must be at least ' + MIN_AGE + ' years old to apply (calculated age: ' + age + ').', '#err_dob');
            }
            return false;
        }
        if (!silent) {
            $ok.text('Calculated age: ' + age + ' years — eligible.').addClass('is-visible');
            return setFieldValid($el, '#err_dob');
        }
        return true;
    }

    function validateSelectRequired($el, errorSelector, label, silent) {
        var val = $.trim($el.val());
        if (val === '') {
            return silent ? false : setFieldError($el, 'Please select your ' + label + '.', errorSelector);
        }
        return silent ? true : setFieldValid($el, errorSelector);
    }

    function validateTextRequired($el, errorSelector, label, minLen, maxLen, silent) {
        var val = $.trim($el.val());
        if (val === '') {
            return silent ? false : setFieldError($el, label + ' is required.', errorSelector);
        }
        if (val.length < minLen || val.length > maxLen) {
            return silent ? false : setFieldError($el, label + ' must be between ' + minLen + ' and ' + maxLen + ' characters.', errorSelector);
        }
        return silent ? true : setFieldValid($el, errorSelector);
    }

    function validateOptionalUrl($el, errorSelector, label, silent) {
        var val = $.trim($el.val());
        if (val === '') {
            return silent ? true : setFieldValid($el, errorSelector, false);
        }
        if (!isValidWebUrl(val)) {
            return silent ? false : setFieldError($el, 'Enter a valid ' + label + ' starting with https:// or http://.', errorSelector);
        }
        return silent ? true : setFieldValid($el, errorSelector);
    }

    function validateScore(silent) {
        var scale = $('#score_type').val();
        var $el = $('#score_value');
        var raw = $.trim($el.val());
        var maxVal = (scale === 'percentage') ? 100 : 10;
        var label = (scale === 'percentage') ? 'Percentage' : 'CGPA';

        if (raw === '') {
            return silent ? false : setFieldError($el, 'Current ' + label + ' is required.', '#err_score_value');
        }
        var num = Number(raw);
        if (!Number.isFinite(num) || num < 0 || num > maxVal) {
            return silent ? false : setFieldError($el, label + ' must be a number between 0 and ' + maxVal + '.', '#err_score_value');
        }
        return silent ? true : setFieldValid($el, '#err_score_value');
    }

    function validatePercentage($el, errorSelector, label, silent) {
        var raw = $.trim($el.val());
        if (raw === '') {
            return silent ? false : setFieldError($el, label + ' is required.', errorSelector);
        }
        var num = Number(raw);
        if (!Number.isFinite(num) || num < 0 || num > 100) {
            return silent ? false : setFieldError($el, label + ' must be between 0 and 100.', errorSelector);
        }
        return silent ? true : setFieldValid($el, errorSelector);
    }

    function validateInterests(silent) {
        var count = $('input[name="interests[]"]:checked').length;
        var $err = $('#err_interests');
        if (count === 0) {
            if (!silent) {
                $err.text('Please select at least one technical interest.').addClass('is-visible');
            }
            return false;
        }
        if (!silent) {
            $err.text('').removeClass('is-visible');
        }
        return true;
    }

    function validateRadioGroup(name, errorSelector, label, silent) {
        var selected = $('input[name="' + name + '"]:checked').length > 0;
        var $err = $(errorSelector);
        if (!selected) {
            if (!silent) {
                $err.text('Please choose a ' + label + '.').addClass('is-visible');
            }
            return false;
        }
        if (!silent) {
            $err.text('').removeClass('is-visible');
        }
        return true;
    }

    function validateTags(silent) {
        var $err = $('#err_skills_tags');
        if (tags.length === 0) {
            if (!silent) {
                $tagBox.removeClass('is-valid').addClass('is-invalid');
                $err.text('Add at least one programming language or tool (press Enter or click a chip).').addClass('is-visible');
            }
            return false;
        }
        if (tags.length > MAX_TAGS) {
            if (!silent) {
                $tagBox.removeClass('is-valid').addClass('is-invalid');
                $err.text('You can add at most ' + MAX_TAGS + ' skills.').addClass('is-visible');
            }
            return false;
        }
        if (!silent) {
            $tagBox.removeClass('is-invalid').addClass('is-valid');
            $err.text('').removeClass('is-visible');
        }
        return true;
    }

    function validateSingleProject($block, silent) {
        var ok = true;
        var $title = $block.find('.proj-title');
        var $tech = $block.find('.proj-tech');
        var $desc = $block.find('.proj-desc');
        var $url = $block.find('.proj-url');

        var titleVal = $.trim($title.val());
        if (titleVal.length < 3 || titleVal.length > 100) {
            ok = false;
            if (!silent) setFieldError($title, 'Project title must be 3–100 characters.');
        } else if (!silent) {
            setFieldValid($title);
        }

        var techVal = $.trim($tech.val());
        if (techVal.length < 2 || techVal.length > 140) {
            ok = false;
            if (!silent) setFieldError($tech, 'List the technologies used (2–140 characters).');
        } else if (!silent) {
            setFieldValid($tech);
        }

        var descVal = $.trim($desc.val());
        if (descVal.length < MIN_PROJECT_DESC) {
            ok = false;
            if (!silent) setFieldError($desc, 'Description must be at least ' + MIN_PROJECT_DESC + ' characters (' + descVal.length + ' entered).');
        } else if (descVal.length > MAX_PROJECT_DESC) {
            ok = false;
            if (!silent) setFieldError($desc, 'Description cannot exceed ' + MAX_PROJECT_DESC + ' characters.');
        } else if (!silent) {
            setFieldValid($desc);
        }

        var urlVal = $.trim($url.val());
        if (urlVal === '') {
            if (!silent) setFieldValid($url, null, false);
        } else if (!isValidWebUrl(urlVal)) {
            ok = false;
            if (!silent) setFieldError($url, 'Enter a valid URL starting with https:// or http://.');
        } else if (!silent) {
            setFieldValid($url);
        }

        return ok;
    }

    function validateAllProjects(silent) {
        var $blocks = $projectsContainer.find('.project-block');
        if ($blocks.length === 0) {
            return false;
        }
        var allOk = true;
        $blocks.each(function () {
            if (!validateSingleProject($(this), silent)) {
                allOk = false;
            }
        });
        return allOk;
    }

    function validateResume(silent) {
        var input = $resumeInput[0];
        var $err = $('#err_resume');

        if (!input || !input.files || input.files.length === 0) {
            if (!silent) {
                $dropzone.removeClass('is-valid').addClass('is-invalid');
                $err.text('Please upload your resume in PDF, DOC, or DOCX format (max 2 MB).').addClass('is-visible');
                $filePreview.removeClass('is-visible');
            }
            return false;
        }

        var file = input.files[0];
        var ext = '';
        var dotIdx = file.name.lastIndexOf('.');
        if (dotIdx !== -1) {
            ext = file.name.slice(dotIdx + 1).toLowerCase();
        }

        if (ALLOWED_EXTENSIONS.indexOf(ext) === -1) {
            if (!silent) {
                $dropzone.removeClass('is-valid').addClass('is-invalid');
                $err.text('Unsupported file type (.' + (ext || 'unknown') + '). Only PDF, DOC, and DOCX files are allowed.').addClass('is-visible');
                $filePreview.removeClass('is-visible');
            }
            return false;
        }

        if (file.size === 0) {
            if (!silent) {
                $dropzone.removeClass('is-valid').addClass('is-invalid');
                $err.text('The selected file is empty (0 bytes). Please choose a valid resume.').addClass('is-visible');
                $filePreview.removeClass('is-visible');
            }
            return false;
        }

        if (file.size > MAX_RESUME_BYTES) {
            if (!silent) {
                $dropzone.removeClass('is-valid').addClass('is-invalid');
                $err.text('File is too large (' + formatBytes(file.size) + '). Maximum allowed size is 2 MB.').addClass('is-visible');
                $filePreview.removeClass('is-visible');
            }
            return false;
        }

        if (!silent) {
            $dropzone.removeClass('is-invalid').addClass('is-valid');
            $err.text('').removeClass('is-visible');
            $('#filePreviewExt').text(ext.toUpperCase());
            $('#filePreviewName').text(file.name);
            $('#filePreviewMeta').text(formatBytes(file.size) + ' · Ready to upload');
            $filePreview.addClass('is-visible');
        }
        return true;
    }

    function updateCharCounter() {
        var len = ($motivation.val() || '').length;
        $charCounter.text(len + ' / ' + MAX_MOTIVATION);
        $charCounter.removeClass('is-ok is-warn');
        if (len >= MIN_MOTIVATION && len <= MAX_MOTIVATION) {
            $charCounter.addClass('is-ok');
        } else if (len > 0) {
            $charCounter.addClass('is-warn');
        }
    }

    function validateMotivation(silent) {
        updateCharCounter();
        var val = $.trim($motivation.val());
        if (val.length < MIN_MOTIVATION) {
            return silent ? false : setFieldError($motivation, 'Please write at least ' + MIN_MOTIVATION + ' characters (' + val.length + ' entered).', '#err_motivation');
        }
        if (val.length > MAX_MOTIVATION) {
            return silent ? false : setFieldError($motivation, 'Please keep your answer under ' + MAX_MOTIVATION + ' characters.', '#err_motivation');
        }
        return silent ? true : setFieldValid($motivation, '#err_motivation');
    }

    function validateDeclaration(silent) {
        var checked = $('#declaration').is(':checked');
        var $err = $('#err_declaration');
        if (!checked) {
            if (!silent) {
                $err.text('Please confirm the declaration before submitting.').addClass('is-visible');
            }
            return false;
        }
        if (!silent) {
            $err.text('').removeClass('is-visible');
        }
        return true;
    }

    // ---------- Step-level & Whole-form Validation ----------

    function validateStep(stepNumber, silent) {
        var results = [];
        if (stepNumber === 1) {
            results = [
                validateFullName(silent),
                validateEmail(silent),
                validatePhone(silent),
                validateDob(silent),
                validateSelectRequired($('#gender'), '#err_gender', 'gender', silent),
                validateTextRequired($('#city'), '#err_city', 'City', 2, 60, silent),
                validateOptionalUrl($('#linkedin_url'), '#err_linkedin_url', 'LinkedIn URL', silent),
                validateOptionalUrl($('#github_url'), '#err_github_url', 'GitHub URL', silent)
            ];
        } else if (stepNumber === 2) {
            results = [
                validateSelectRequired($('#degree'), '#err_degree', 'degree', silent),
                validateSelectRequired($('#year_semester'), '#err_year_semester', 'year / semester', silent),
                validateTextRequired($('#college'), '#err_college', 'College name', 3, 120, silent),
                validateTextRequired($('#branch'), '#err_branch', 'Branch', 2, 80, silent),
                validateScore(silent),
                validatePercentage($('#twelfth_percent'), '#err_twelfth_percent', '12th / PUC percentage', silent),
                validatePercentage($('#tenth_percent'), '#err_tenth_percent', '10th / SSLC percentage', silent)
            ];
        } else if (stepNumber === 3) {
            results = [
                validateInterests(silent),
                validateSelectRequired($('#preferred_role'), '#err_preferred_role', 'preferred role', silent),
                validateRadioGroup('preferred_duration', '#err_preferred_duration', 'preferred duration', silent),
                validateRadioGroup('preferred_mode', '#err_preferred_mode', 'preferred work mode', silent),
                validateTags(silent)
            ];
        } else if (stepNumber === 4) {
            results = [
                validateAllProjects(silent),
                validateResume(silent),
                validateMotivation(silent),
                validateDeclaration(silent)
            ];
        }
        return results.every(Boolean);
    }

    /**
     * Enables/disables the final Submit button silently whenever any field changes.
     * Prevents submitting incomplete data while still letting users see what's left.
     */
    function refreshSubmitButtonState() {
        var missingItems = [];
        if (!validateStep(1, true)) missingItems.push('Step 1 details');
        if (!validateStep(2, true)) missingItems.push('Step 2 education');
        if (!validateStep(3, true)) missingItems.push('Step 3 interests/role/tags');
        if (!validateAllProjects(true)) missingItems.push('project details');
        if (!validateResume(true)) missingItems.push('valid resume file');
        if (!validateMotivation(true)) missingItems.push('motivation (50+ chars)');
        if (!validateDeclaration(true)) missingItems.push('declaration checkbox');

        var allValid = missingItems.length === 0;
        $submitBtn.prop('disabled', !allValid);

        if (currentStep === TOTAL_STEPS) {
            $submitHint.prop('hidden', false);
            if (allValid) {
                $submitHint.text('Everything looks great — ready to submit!').css('color', 'var(--success)');
            } else {
                $submitHint.text('Still needed to enable Submit: ' + missingItems.join(', ') + '.').css('color', 'var(--text-muted)');
            }
        } else {
            $submitHint.prop('hidden', true);
        }
    }

    // ---------- Wizard Navigation ----------

    function renderStep(stepNumber) {
        currentStep = stepNumber;
        if (stepNumber > maxReachedStep) {
            maxReachedStep = stepNumber;
        }

        // Toggle active fieldset
        $('.wizard-step').removeClass('is-active');
        $('#step-' + stepNumber).addClass('is-active');

        // Update progress bar percentage
        var pct = Math.round((stepNumber / TOTAL_STEPS) * 100);
        $progressFill.css('width', pct + '%');
        $progressTrack.attr('aria-valuenow', pct);

        // Update stepper indicators (allow clicking any previously visited step)
        $('#wizardStepper .stepper-btn').each(function () {
            var $btn = $(this);
            var target = Number($btn.data('step-target'));
            $btn.removeClass('is-active is-complete');
            if (target === stepNumber) {
                $btn.addClass('is-active').prop('disabled', false);
            } else if (target < stepNumber || (target <= maxReachedStep && validateStep(target, true))) {
                $btn.addClass('is-complete').prop('disabled', false);
            } else if (target <= maxReachedStep) {
                $btn.prop('disabled', false);
            } else {
                $btn.prop('disabled', true);
            }
        });

        // Show/hide navigation buttons
        $prevBtn.prop('hidden', stepNumber === 1);
        $nextBtn.prop('hidden', stepNumber === TOTAL_STEPS);
        $submitBtn.prop('hidden', stepNumber !== TOTAL_STEPS);

        refreshSubmitButtonState();

        // Scroll smoothly to the top of the wizard card when switching steps
        var offsetTop = $('.wizard-progress').offset().top - 84;
        window.scrollTo({ top: Math.max(0, offsetTop), behavior: 'smooth' });
    }

    $nextBtn.on('click', function () {
        if (validateStep(currentStep, false)) {
            renderStep(currentStep + 1);
        } else {
            // Focus the first invalid control so keyboard & mobile users spot it immediately
            var $firstInvalid = $('#step-' + currentStep).find('.is-invalid').first();
            if ($firstInvalid.length) {
                $firstInvalid.trigger('focus');
            }
        }
    });

    $prevBtn.on('click', function () {
        if (currentStep > 1) {
            renderStep(currentStep - 1);
        }
    });

    $('#wizardStepper').on('click', '.stepper-btn', function () {
        var target = Number($(this).data('step-target'));
        if (target < currentStep || target <= maxReachedStep) {
            // If moving forward, make sure current step has no errors first
            if (target > currentStep && !validateStep(currentStep, false)) {
                return;
            }
            renderStep(target);
        }
    });

    // ---------- Interactive Tag Input (Languages & Tools) ----------

    function syncTagsHidden() {
        $skillsHidden.val(tags.join(', '));
    }

    function renderTags() {
        $tagBox.find('.tag-pill').remove();
        tags.forEach(function (tag, index) {
            var $pill = $('<span>', { 'class': 'tag-pill' });
            $pill.text(tag + ' ');
            var $remove = $('<button>', {
                type: 'button',
                'class': 'tag-remove',
                'aria-label': 'Remove ' + tag,
                'data-tag-index': index
            }).html('&times;');
            $pill.append($remove);
            $pill.insertBefore($tagInput);
        });
        syncTagsHidden();
    }

    function addTag(rawText) {
        var clean = $.trim(rawText).replace(/,/g, '');
        if (clean === '') {
            return;
        }
        // Keep tag length tidy
        clean = clean.slice(0, 32);
        var exists = tags.some(function (t) {
            return t.toLowerCase() === clean.toLowerCase();
        });
        if (!exists && tags.length < MAX_TAGS) {
            tags.push(clean);
            renderTags();
        }
        validateTags(false);
        refreshSubmitButtonState();
    }

    // Hydrate existing tags if process.php redirected back with old input
    var initialTagsRaw = $.trim($skillsHidden.val());
    if (initialTagsRaw !== '') {
        initialTagsRaw.split(',').forEach(function (t) {
            var clean = $.trim(t);
            if (clean !== '' && tags.length < MAX_TAGS) {
                tags.push(clean);
            }
        });
        renderTags();
    }

    $tagBox.on('click', function (event) {
        if ($(event.target).is($tagBox)) {
            $tagInput.trigger('focus');
        }
    });

    $tagInput.on('keydown', function (event) {
        if (event.key === 'Enter' || event.key === ',') {
            event.preventDefault();
            addTag($tagInput.val());
            $tagInput.val('');
        } else if (event.key === 'Backspace' && $tagInput.val() === '' && tags.length > 0) {
            tags.pop();
            renderTags();
            validateTags(false);
            refreshSubmitButtonState();
        }
    });

    $tagInput.on('blur', function () {
        if ($.trim($tagInput.val()) !== '') {
            addTag($tagInput.val());
            $tagInput.val('');
        } else if (tags.length > 0) {
            validateTags(false);
        }
    });

    $tagBox.on('click', '.tag-remove', function () {
        var idx = Number($(this).data('tag-index'));
        tags.splice(idx, 1);
        renderTags();
        validateTags(false);
        refreshSubmitButtonState();
    });

    $('.tag-suggestion-btn').on('click', function () {
        addTag($(this).data('add-tag'));
    });

    // ---------- Dynamic Project Experience Blocks (jQuery) ----------

    /**
     * Re-number headings, labels, IDs, and name="projects[i][...]" attributes
     * after any block is added or removed so PHP always receives contiguous indices.
     */
    function reindexProjectBlocks() {
        var $blocks = $projectsContainer.find('.project-block');
        var total = $blocks.length;

        $blocks.each(function (idx) {
            var $block = $(this);
            $block.attr('data-project-index', idx);
            $block.find('.project-block-title').text('Project #' + (idx + 1));

            // Keep at least 1 project block required
            $block.find('.remove-project-btn').prop('hidden', total <= 1);

            $block.find('.proj-title').attr({ id: 'project_title_' + idx, name: 'projects[' + idx + '][title]' });
            $block.find('label[for^="project_title_"]').attr('for', 'project_title_' + idx);

            $block.find('.proj-tech').attr({ id: 'project_tech_' + idx, name: 'projects[' + idx + '][tech_stack]' });
            $block.find('label[for^="project_tech_"]').attr('for', 'project_tech_' + idx);

            $block.find('.proj-desc').attr({ id: 'project_desc_' + idx, name: 'projects[' + idx + '][description]' });
            $block.find('label[for^="project_desc_"]').attr('for', 'project_desc_' + idx);

            $block.find('.proj-url').attr({ id: 'project_url_' + idx, name: 'projects[' + idx + '][project_url]' });
            $block.find('label[for^="project_url_"]').attr('for', 'project_url_' + idx);
        });

        $addProjectBtn.prop('disabled', total >= MAX_PROJECTS);
        $addProjectBtn.text(total >= MAX_PROJECTS ? 'Max ' + MAX_PROJECTS + ' Projects Reached' : '+ Add Another Project');
    }

    $addProjectBtn.on('click', function () {
        var count = $projectsContainer.find('.project-block').length;
        if (count >= MAX_PROJECTS) {
            return;
        }
        var templateHtml = $('#projectBlockTemplate').html()
            .replace(/__INDEX__/g, String(count))
            .replace(/__NUM__/g, String(count + 1));

        var $newBlock = $(templateHtml).hide();
        $projectsContainer.append($newBlock);
        $newBlock.slideDown(180);
        reindexProjectBlocks();
        refreshSubmitButtonState();
    });

    // Event delegation handles Remove clicks even on blocks appended dynamically
    $projectsContainer.on('click', '.remove-project-btn', function () {
        if ($projectsContainer.find('.project-block').length <= 1) {
            return;
        }
        var $block = $(this).closest('.project-block');
        $block.slideUp(160, function () {
            $block.remove();
            reindexProjectBlocks();
            refreshSubmitButtonState();
        });
    });

    // ---------- Drag-and-Drop Resume Upload Preview ----------

    $dropzone.on('dragenter dragover', function (event) {
        event.preventDefault();
        event.stopPropagation();
        $dropzone.addClass('is-dragover');
    });

    $dropzone.on('dragleave dragend drop', function (event) {
        event.preventDefault();
        event.stopPropagation();
        $dropzone.removeClass('is-dragover');
    });

    $dropzone.on('drop', function (event) {
        var dt = event.originalEvent && event.originalEvent.dataTransfer;
        if (dt && dt.files && dt.files.length > 0) {
            // Assign dropped FileList directly to the real <input type="file">
            $resumeInput[0].files = dt.files;
            validateResume(false);
            refreshSubmitButtonState();
        }
    });

    $resumeInput.on('change', function () {
        validateResume(false);
        refreshSubmitButtonState();
    });

    $('#clearFileBtn').on('click', function () {
        $resumeInput.val('');
        $filePreview.removeClass('is-visible');
        $dropzone.removeClass('is-valid is-invalid');
        $('#err_resume').text('').removeClass('is-visible');
        refreshSubmitButtonState();
    });

    // ---------- Real-Time Event Bindings ----------

    // Option cards visual highlight toggle
    $form.on('change', '.option-card input', function () {
        var $input = $(this);
        if ($input.attr('type') === 'radio') {
            var name = $input.attr('name');
            $('input[name="' + name + '"]').closest('.option-card').removeClass('is-selected');
        }
        $input.closest('.option-card').toggleClass('is-selected', $input.is(':checked'));
    });

    // Step 1 listeners
    $('#full_name').on('input blur', function () { validateFullName(false); refreshSubmitButtonState(); });
    $('#email').on('input blur', function () { validateEmail(false); refreshSubmitButtonState(); });
    $('#phone').on('input blur', function () {
        // Keep only digits while typing so mobile input stays clean
        var digits = this.value.replace(/\D/g, '').slice(0, 10);
        if (this.value !== digits) {
            this.value = digits;
        }
        validatePhone(false);
        refreshSubmitButtonState();
    });
    $('#dob').on('change blur', function () { validateDob(false); refreshSubmitButtonState(); });
    $('#gender').on('change blur', function () { validateSelectRequired($(this), '#err_gender', 'gender', false); refreshSubmitButtonState(); });
    $('#city').on('input blur', function () { validateTextRequired($(this), '#err_city', 'City', 2, 60, false); refreshSubmitButtonState(); });
    $('#linkedin_url').on('input blur', function () { validateOptionalUrl($(this), '#err_linkedin_url', 'LinkedIn URL', false); refreshSubmitButtonState(); });
    $('#github_url').on('input blur', function () { validateOptionalUrl($(this), '#err_github_url', 'GitHub URL', false); refreshSubmitButtonState(); });

    // Step 2 listeners
    $('#degree').on('change blur', function () { validateSelectRequired($(this), '#err_degree', 'degree', false); refreshSubmitButtonState(); });
    $('#year_semester').on('change blur', function () { validateSelectRequired($(this), '#err_year_semester', 'year / semester', false); refreshSubmitButtonState(); });
    $('#college').on('input blur', function () { validateTextRequired($(this), '#err_college', 'College name', 3, 120, false); refreshSubmitButtonState(); });
    $('#branch').on('input blur', function () { validateTextRequired($(this), '#err_branch', 'Branch', 2, 80, false); refreshSubmitButtonState(); });
    $('#score_type').on('change', function () {
        var isPct = $(this).val() === 'percentage';
        $('#score_value').attr({
            max: isPct ? '100' : '10',
            placeholder: isPct ? 'e.g., 84.5' : 'e.g., 8.45'
        });
        if ($.trim($('#score_value').val()) !== '') {
            validateScore(false);
        }
        refreshSubmitButtonState();
    });
    $('#score_value').on('input blur', function () { validateScore(false); refreshSubmitButtonState(); });
    $('#twelfth_percent').on('input blur', function () { validatePercentage($(this), '#err_twelfth_percent', '12th / PUC percentage', false); refreshSubmitButtonState(); });
    $('#tenth_percent').on('input blur', function () { validatePercentage($(this), '#err_tenth_percent', '10th / SSLC percentage', false); refreshSubmitButtonState(); });

    // Step 3 listeners
    $('input[name="interests[]"]').on('change', function () { validateInterests(false); refreshSubmitButtonState(); });
    $('#preferred_role').on('change blur', function () { validateSelectRequired($(this), '#err_preferred_role', 'preferred role', false); refreshSubmitButtonState(); });
    $('input[name="preferred_duration"]').on('change', function () { validateRadioGroup('preferred_duration', '#err_preferred_duration', 'preferred duration', false); refreshSubmitButtonState(); });
    $('input[name="preferred_mode"]').on('change', function () { validateRadioGroup('preferred_mode', '#err_preferred_mode', 'preferred work mode', false); refreshSubmitButtonState(); });

    // Step 4 listeners (delegated so dynamically added project fields validate immediately)
    $projectsContainer.on('input blur', '.proj-title, .proj-tech, .proj-desc, .proj-url', function () {
        validateSingleProject($(this).closest('.project-block'), false);
        refreshSubmitButtonState();
    });
    $motivation.on('input blur', function () { validateMotivation(false); refreshSubmitButtonState(); });
    $('#declaration').on('change', function () { validateDeclaration(false); refreshSubmitButtonState(); });

    // Final submit guard — prevents submitting incomplete data via Enter key
    $form.on('submit', function (event) {
        for (var step = 1; step <= TOTAL_STEPS; step += 1) {
            if (!validateStep(step, false)) {
                event.preventDefault();
                renderStep(step);
                var $firstErr = $('#step-' + step).find('.is-invalid').first();
                if ($firstErr.length) {
                    $firstErr.trigger('focus');
                }
                return;
            }
        }
        // Prevent double-clicking submit while server processes the upload
        $submitBtn.prop('disabled', true).text('Submitting...');
    });

    // ---------- Initial Boot ----------
    reindexProjectBlocks();
    updateCharCounter();

    // If process.php sent back errors, reveal all step buttons so the user can jump directly
    if ($('#serverErrorBanner').length > 0) {
        maxReachedStep = TOTAL_STEPS;
    }
    renderStep(1);
})();
