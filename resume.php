<?php
/**
 * resume.php
 * Component 2: Professional Resume Webpage for Yuvan Harshaj.
 * Clearly marks unknown personal facts with styled placeholders so nothing is fabricated.
 * Includes a "Print / Save as PDF" button backed by dedicated @media print CSS.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Resume – Yuvan Harshaj | InternLaunch';
$pageDescription = 'Professional resume of Yuvan Harshaj, B.E. Computer Science & Engineering undergraduate at East Point College of Engineering & Technology (VTU).';
$activePage = 'resume';

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero no-print">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="index.php">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Resume</span>
        </nav>
        <div class="page-hero-row">
            <div>
                <span class="eyebrow">Component 2 &middot; Resume Webpage</span>
                <h1 class="page-title">Curriculum Vitae / Resume</h1>
                <p class="page-subtitle">
                    Clean, print-ready resume layout for <strong>Yuvan Harshaj</strong>. Replace highlighted placeholder chips (e.g., <span class="placeholder">[PHONE]</span>) with your personal details before final PDF export.
                </p>
            </div>
            <div class="action-bar">
                <button type="button" class="btn btn-primary" data-print-page>Print / Save as PDF</button>
                <a href="biodata.php" class="btn btn-secondary">View Bio-Data</a>
            </div>
        </div>
    </div>
</section>

<div class="page-body">
    <div class="container">
        <article class="doc-sheet" aria-label="Resume of Yuvan Harshaj">
            <header class="resume-header">
                <div>
                    <h2 class="resume-name">Yuvan Harshaj</h2>
                    <p class="resume-role">Computer Science &amp; Engineering Undergraduate</p>
                    <p class="resume-institution">East Point College of Engineering &amp; Technology (VTU, Autonomous) &middot; Sem V, Sec C &middot; USN: 1EP24CS181</p>
                </div>
                <ul class="resume-contact-list" aria-label="Contact details">
                    <li>Location: <span class="placeholder">[CITY, STATE]</span></li>
                    <li>Phone: <span class="placeholder">[PHONE]</span></li>
                    <li>Email: <span class="placeholder">[EMAIL]</span></li>
                    <li>LinkedIn: <span class="placeholder">[LINKEDIN]</span></li>
                    <li>GitHub: <span class="placeholder">[GITHUB]</span></li>
                </ul>
            </header>

            <section class="doc-section">
                <h3 class="doc-section-title">Career Objective</h3>
                <p>
                    Motivated 5th-semester Computer Science &amp; Engineering undergraduate focused on backend systems, RESTful API design, and applied AI workflows. Seeking hands-on software engineering internships at product-driven startups to contribute reliable code while growing across cloud deployment and full-stack development.
                </p>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">Internship Experience</h3>
                <div class="resume-item">
                    <div class="resume-item-head">
                        <span class="resume-item-title">Intern — Backend AI Engineering &amp; AI Fluency Tracks</span>
                        <span class="resume-item-date"><span class="placeholder">[START MONTH YYYY – END MONTH YYYY]</span></span>
                    </div>
                    <p class="resume-item-org">FlyRank &middot; <span class="placeholder">[REMOTE / LOCATION]</span></p>
                    <ul class="clean-list">
                        <li>Completed structured training and engineering tasks across the <strong>Backend AI Engineering</strong> track, building modular backend endpoints and API integration workflows.</li>
                        <li>Participated in the <strong>AI Fluency</strong> track covering practical prompt design, evaluation workflows, and responsible AI-assisted engineering.</li>
                        <li><span class="placeholder">[Add 1–2 specific deliverables, tech stack used, or measured impact from your FlyRank tasks]</span></li>
                    </ul>
                </div>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">Education</h3>
                <div class="resume-item">
                    <div class="resume-item-head">
                        <span class="resume-item-title">B.E. in Computer Science &amp; Engineering (Semester V)</span>
                        <span class="resume-item-date"><span class="placeholder">[2024 – 2028]</span></span>
                    </div>
                    <p class="resume-item-org">East Point College of Engineering &amp; Technology, Bengaluru (Affiliated to VTU)</p>
                    <p class="mb-0" style="font-size: 0.92rem; color: var(--text-secondary);">
                        USN: <strong>1EP24CS181</strong> &middot; Current CGPA: <span class="placeholder">[CGPA / 10]</span>
                    </p>
                </div>
                <div class="resume-item">
                    <div class="resume-item-head">
                        <span class="resume-item-title">Pre-University / Class XII (Science)</span>
                        <span class="resume-item-date"><span class="placeholder">[YEAR]</span></span>
                    </div>
                    <p class="resume-item-org"><span class="placeholder">[12TH COLLEGE / SCHOOL NAME, BOARD]</span> &middot; Score: <span class="placeholder">[12TH %]</span></p>
                </div>
                <div class="resume-item">
                    <div class="resume-item-head">
                        <span class="resume-item-title">SSLC / Class X</span>
                        <span class="resume-item-date"><span class="placeholder">[YEAR]</span></span>
                    </div>
                    <p class="resume-item-org"><span class="placeholder">[10TH SCHOOL NAME, BOARD]</span> &middot; Score: <span class="placeholder">[10TH %]</span></p>
                </div>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">Technical Skills</h3>
                <div class="skills-matrix">
                    <div class="skill-group-card">
                        <h3>Programming Languages</h3>
                        <ul class="chip-list">
                            <li class="chip chip-accent">Java</li>
                            <li class="chip chip-accent">C#</li>
                            <li class="chip chip-accent">Python</li>
                            <li class="chip">JavaScript</li>
                            <li class="chip">PHP 8</li>
                        </ul>
                    </div>
                    <div class="skill-group-card">
                        <h3>Backend &amp; API Development</h3>
                        <ul class="chip-list">
                            <li class="chip chip-accent">Node.js</li>
                            <li class="chip chip-accent">Express.js</li>
                            <li class="chip chip-accent">REST APIs</li>
                            <li class="chip">PDO / Prepared SQL</li>
                        </ul>
                    </div>
                    <div class="skill-group-card">
                        <h3>Databases &amp; Storage</h3>
                        <ul class="chip-list">
                            <li class="chip chip-accent">MongoDB</li>
                            <li class="chip chip-accent">MySQL</li>
                            <li class="chip">SQLite</li>
                        </ul>
                    </div>
                    <div class="skill-group-card">
                        <h3>Web Fundamentals &amp; Tools</h3>
                        <ul class="chip-list">
                            <li class="chip">HTML5 &amp; CSS3</li>
                            <li class="chip">jQuery</li>
                            <li class="chip">Git &amp; GitHub</li>
                            <li class="chip">Docker</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">Academic Projects</h3>
                <div class="resume-item">
                    <div class="resume-item-head">
                        <span class="resume-item-title">InternLaunch — Online Startup Internship Application Portal</span>
                        <span class="resume-item-date">2026–2027</span>
                    </div>
                    <p class="resume-item-org">HTML5, CSS3, JavaScript, jQuery, PHP 8, SQLite, Docker &middot; Web Technology Lab (24CSL54)</p>
                    <ul class="clean-list">
                        <li>Designed and built a responsive multi-page internship portal featuring a 4-step application wizard, dynamic project blocks, interactive skill tags, and live client-side validation without alert popups.</li>
                        <li>Implemented independent PHP 8 server-side validation, CSRF protection, honeypot filtering, MIME-verified resume uploads, PDO prepared statements with SQLite, PRG acknowledgement workflow, and Dockerized Render deployment.</li>
                    </ul>
                </div>
                <div class="resume-item">
                    <div class="resume-item-head">
                        <span class="resume-item-title"><span class="placeholder">[ADDITIONAL PROJECT TITLE]</span></span>
                        <span class="resume-item-date"><span class="placeholder">[YEAR]</span></span>
                    </div>
                    <p class="resume-item-org"><span class="placeholder">[TECH STACK — e.g., Node.js, Express.js, MongoDB / Java / Python]</span></p>
                    <ul class="clean-list">
                        <li><span class="placeholder">[Briefly describe the problem solved, core API or feature built, and repository link]</span></li>
                    </ul>
                </div>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">Certifications, Strengths &amp; Interests</h3>
                <ul class="clean-list">
                    <li><strong>Certifications:</strong> <span class="placeholder">[CERTIFICATION NAME &amp; ISSUER]</span></li>
                    <li><strong>Core Strengths:</strong> Backend problem-solving, structured debugging, clean API documentation, fast learner in collaborative teams.</li>
                    <li><strong>Interests:</strong> Backend Architecture, Applied AI Engineering, Cloud Containers, Open-Source Software.</li>
                    <li><strong>Languages Known:</strong> <span class="placeholder">[LANGUAGES — e.g., English, Kannada, Hindi]</span></li>
                </ul>
            </section>
        </article>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
