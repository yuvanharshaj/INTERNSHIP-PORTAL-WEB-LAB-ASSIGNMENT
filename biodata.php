<?php
/**
 * biodata.php
 * Component 3: Formal Bio-Data Webpage for Yuvan Harshaj.
 * Print-friendly structured layout with personal details, career objective,
 * education table, technical skills, and formal declaration.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Bio-Data – Yuvan Harshaj | InternLaunch';
$pageDescription = 'Formal print-ready bio-data sheet of Yuvan Harshaj (USN: 1EP24CS181), Dept. of Computer Science & Engineering, EPCET.';
$activePage = 'biodata';

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero no-print">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="index.php">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Bio-Data</span>
        </nav>
        <div class="page-hero-row">
            <div>
                <span class="eyebrow">Component 3 &middot; Bio-Data Webpage</span>
                <h1 class="page-title">Formal Bio-Data</h1>
                <p class="page-subtitle">
                    Structured personal and academic bio-data formatted for clean A4 printing. Fill in the highlighted placeholders before submitting printed copies.
                </p>
            </div>
            <div class="action-bar">
                <button type="button" class="btn btn-primary" data-print-page>Print Bio-Data</button>
                <a href="resume.php" class="btn btn-secondary">View Resume</a>
            </div>
        </div>
    </div>
</section>

<div class="page-body">
    <div class="container">
        <article class="doc-sheet" aria-label="Formal Bio-Data of Yuvan Harshaj">
            <header class="biodata-banner">
                <h2>Bio-Data</h2>
                <p>Yuvan Harshaj &middot; USN: 1EP24CS181 &middot; Sem V / Sec C &middot; Dept. of Computer Science &amp; Engineering</p>
            </header>

            <section class="doc-section">
                <h3 class="doc-section-title">1. Personal Details</h3>
                <div class="biodata-top-grid">
                    <table class="data-table kv-table">
                        <tbody>
                            <tr>
                                <th scope="row">Full Name</th>
                                <td><strong>Yuvan Harshaj</strong></td>
                            </tr>
                            <tr>
                                <th scope="row">USN / Register No.</th>
                                <td>1EP24CS181</td>
                            </tr>
                            <tr>
                                <th scope="row">Date of Birth</th>
                                <td><span class="placeholder">[DD / MM / YYYY]</span></td>
                            </tr>
                            <tr>
                                <th scope="row">Gender</th>
                                <td><span class="placeholder">[GENDER]</span></td>
                            </tr>
                            <tr>
                                <th scope="row">Father's Name</th>
                                <td><span class="placeholder">[FATHER_NAME]</span></td>
                            </tr>
                            <tr>
                                <th scope="row">Mother's Name</th>
                                <td><span class="placeholder">[MOTHER_NAME]</span></td>
                            </tr>
                            <tr>
                                <th scope="row">Nationality</th>
                                <td><span class="placeholder">[NATIONALITY]</span></td>
                            </tr>
                            <tr>
                                <th scope="row">Marital Status</th>
                                <td><span class="placeholder">[MARITAL_STATUS]</span></td>
                            </tr>
                            <tr>
                                <th scope="row">Languages Known</th>
                                <td><span class="placeholder">[LANGUAGES]</span></td>
                            </tr>
                            <tr>
                                <th scope="row">Mobile Number</th>
                                <td><span class="placeholder">[PHONE]</span></td>
                            </tr>
                            <tr>
                                <th scope="row">Email Address</th>
                                <td><span class="placeholder">[EMAIL]</span></td>
                            </tr>
                            <tr>
                                <th scope="row">Permanent Address</th>
                                <td><span class="placeholder">[FULL_ADDRESS, CITY, STATE, PIN]</span></td>
                            </tr>
                            <tr>
                                <th scope="row">LinkedIn / GitHub</th>
                                <td><span class="placeholder">[LINKEDIN]</span> &middot; <span class="placeholder">[GITHUB]</span></td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="photo-frame" aria-label="Passport photo placeholder">
                        <div class="photo-initials" aria-hidden="true">YH</div>
                        <span>Affix Passport<br>Size Photo<br><span class="placeholder" style="margin-top: 0.4rem;">[PHOTO]</span></span>
                    </div>
                </div>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">2. Career Objective</h3>
                <p>
                    To apply my strong foundation in computer science, backend engineering, databases, and AI fluency within an innovative startup or software engineering team—delivering reliable, maintainable software while continuously sharpening my problem-solving and system design capabilities.
                </p>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">3. Educational Qualifications</h3>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Qualification</th>
                                <th scope="col">Institution &amp; Board / University</th>
                                <th scope="col">Year</th>
                                <th scope="col">Score / CGPA</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>B.E. (CSE)</strong><br>Semester V</td>
                                <td>East Point College of Engineering &amp; Technology, Bengaluru (VTU)</td>
                                <td><span class="placeholder">[2024–2028]</span></td>
                                <td><span class="placeholder">[CGPA]</span></td>
                            </tr>
                            <tr>
                                <td><strong>Class XII / PUC</strong></td>
                                <td><span class="placeholder">[12TH COLLEGE / BOARD]</span></td>
                                <td><span class="placeholder">[YEAR]</span></td>
                                <td><span class="placeholder">[PERCENTAGE %]</span></td>
                            </tr>
                            <tr>
                                <td><strong>Class X / SSLC</strong></td>
                                <td><span class="placeholder">[10TH SCHOOL / BOARD]</span></td>
                                <td><span class="placeholder">[YEAR]</span></td>
                                <td><span class="placeholder">[PERCENTAGE %]</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">4. Internship &amp; Technical Profile</h3>
                <table class="data-table kv-table">
                    <tbody>
                        <tr>
                            <th scope="row">Internship Experience</th>
                            <td>Intern at <strong>FlyRank</strong> — Backend AI Engineering Track &amp; AI Fluency Track (<span class="placeholder">[DURATION]</span>)</td>
                        </tr>
                        <tr>
                            <th scope="row">Programming Languages</th>
                            <td>Java, C#, Python, JavaScript, PHP 8</td>
                        </tr>
                        <tr>
                            <th scope="row">Frameworks &amp; Web Tech</th>
                            <td>Node.js, Express.js, REST APIs, HTML5, CSS3, jQuery</td>
                        </tr>
                        <tr>
                            <th scope="row">Databases</th>
                            <td>MongoDB, MySQL, SQLite</td>
                        </tr>
                        <tr>
                            <th scope="row">Hobbies &amp; Activities</th>
                            <td><span class="placeholder">[HOBBIES / CLUBS / SPORTS]</span></td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="doc-section">
                <h3 class="doc-section-title">5. Declaration</h3>
                <p>
                    I hereby solemnly declare that all the information furnished above is true, complete, and correct to the best of my knowledge and belief. I understand that any misrepresentation or omission may lead to disqualification.
                </p>

                <div class="signature-row">
                    <div>
                        <p class="mb-0"><strong>Place:</strong> <span class="placeholder">[CITY]</span></p>
                        <p class="mb-0 mt-1"><strong>Date:</strong> <span class="placeholder">[DD / MM / YYYY]</span></p>
                    </div>
                    <div class="signature-line">
                        (Yuvan Harshaj)
                    </div>
                </div>
            </section>
        </article>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
