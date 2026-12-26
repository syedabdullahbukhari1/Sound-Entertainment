<?php
/**
 * SOUND — Privacy Policy.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Privacy Policy — SOUND';
$pageDescription = 'How SOUND collects, uses and protects your personal information.';
$activePage = '';
$headerSolid = true;

$toc = [
    'overview'     => 'Overview',
    'information'  => 'What we collect',
    'use'          => 'How we use it',
    'cookies'      => 'Cookies & sessions',
    'sharing'      => 'Sharing & storage',
    'rights'       => 'Your choices',
    'contact'      => 'Contact us',
];

include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li aria-current="page">Privacy Policy</li>
            </ol>
        </nav>
        <div class="page-head__inner">
            <div class="page-head__main">
                <p class="eyebrow"><span class="eyebrow__num">Legal</span> Your information</p>
                <h1 class="page-head__title">Privacy <em>Policy</em></h1>
                <p class="page-head__lead">We collect as little as possible, use it only to run SOUND and never sell it. Here is exactly what that means.</p>
            </div>
        </div>
    </div>
</section>

<section class="page-section page-section--legal">
    <div class="container sound-container">
        <div class="legal-layout">
            <aside class="legal-toc" aria-label="On this page">
                <p class="eyebrow">On this page</p>
                <nav>
                    <?php foreach ($toc as $id => $label): ?>
                        <a href="#<?= e($id) ?>"><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
            </aside>

            <div class="legal-content">
                <p class="legal-intro">This Privacy Policy explains how SOUND Entertainment ("SOUND", "we", "us") handles personal information when you visit this website, create an account or send us a message. It applies to this website only and is effective from 1 December 2026.</p>

                <section id="overview">
                    <h2>1. Overview</h2>
                    <p>SOUND is a music and film catalogue. You can browse the site without an account. You only need to share personal information if you choose to register for an account or send us a message through the contact form.</p>
                    <p>This is a demonstration platform built for an academic project, so the catalogue is sample content and we do not run advertising, analytics or payment systems.</p>
                </section>

                <section id="information">
                    <h2>2. What we collect</h2>
                    <p>We collect only the information you give us directly, plus basic technical data needed to serve the site:</p>
                    <ul>
                        <li><strong>Account details.</strong> Your name, email address and a one-way hash of your password when you register. We never store your password in plain text.</li>
                        <li><strong>Contact messages.</strong> Your name, email address, chosen subject and message when you use the contact form.</li>
                        <li><strong>Technical data.</strong> Your IP address, browser type and requested pages may be recorded in standard server logs by our hosting environment for security and troubleshooting.</li>
                        <li><strong>Session data.</strong> A session cookie keeps you signed in and protects forms against cross-site request forgery.</li>
                    </ul>
                </section>

                <section id="use">
                    <h2>3. How we use your information</h2>
                    <p>We use your information to:</p>
                    <ul>
                        <li>Create and maintain your SOUND account and confirm who is signed in.</li>
                        <li>Reply to messages you send through the contact form.</li>
                        <li>Protect the site, prevent abuse and fix technical problems.</li>
                        <li>Understand, in broad terms, which parts of the catalogue are used so we can improve the experience.</li>
                    </ul>
                    <p>We do not sell your personal information, and we do not use it for automated profiling or advertising.</p>
                </section>

                <section id="cookies">
                    <h2>4. Cookies and sessions</h2>
                    <p>SOUND uses a single first-party session cookie. It is required for logging in, signing out and validating forms. It does not track you across other websites.</p>
                    <p>We do not use advertising cookies, social media pixels or third-party analytics. Your audio volume preference is stored only in your own browser using local storage and is never sent to us.</p>
                    <p>You can clear cookies in your browser at any time. If you block the session cookie, browsing still works, but logging in and sending the contact form will not.</p>
                </section>

                <section id="sharing">
                    <h2>5. Sharing and storage</h2>
                    <p>Your account and contact messages are stored in the SOUND MySQL database on the server that hosts this website. Access is limited to people who administer the site.</p>
                    <p>We do not share your information with third parties except where strictly necessary to host the site, or where the law requires it. Server logs are kept for a short period for security purposes and then removed.</p>
                    <p>We keep account information for as long as your account exists. Contact messages are kept only as long as needed to handle your enquiry.</p>
                </section>

                <section id="rights">
                    <h2>6. Your choices and rights</h2>
                    <p>Depending on where you live, you may have the right to ask for a copy of your personal information, to correct it, to delete it or to object to how it is used. You can make any of these requests by emailing us.</p>
                    <ul>
                        <li>Ask us to confirm what information we hold about you.</li>
                        <li>Ask us to correct an inaccurate name or email address.</li>
                        <li>Ask us to close your account and delete your details.</li>
                        <li>Withdraw your consent to be contacted at any time.</li>
                    </ul>
                    <p>We will respond within a reasonable period and may need to confirm your identity before acting on a request.</p>
                </section>

                <section id="contact">
                    <h2>7. Contact us</h2>
                    <p>If you have a question about this policy or how your information is handled, email <a href="mailto:privacy@sound.world">privacy@sound.world</a> or use our <a href="<?= url('contact.php') ?>">contact form</a>.</p>
                    <p>If we make a material change to this policy, we will update the effective date above and, where appropriate, tell signed-in account holders by email.</p>
                </section>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
