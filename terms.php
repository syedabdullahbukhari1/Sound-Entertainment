<?php
/**
 * SOUND — Terms & Conditions.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Terms & Conditions — SOUND';
$pageDescription = 'The terms that apply when you use the SOUND website, create an account or send us a message.';
$activePage = '';
$headerSolid = true;

$toc = [
    'using-sound'  => 'Using SOUND',
    'accounts'     => 'Accounts',
    'content'      => 'Content & previews',
    'acceptable'   => 'Acceptable use',
    'submissions'  => 'Submissions',
    'availability' => 'Availability',
    'liability'    => 'Liability',
    'contact'      => 'Contact',
];

include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li aria-current="page">Terms &amp; Conditions</li>
            </ol>
        </nav>
        <div class="page-head__inner">
            <div class="page-head__main">
                <p class="eyebrow"><span class="eyebrow__num">Legal</span> The ground rules</p>
                <h1 class="page-head__title">Terms &amp; <em>Conditions</em></h1>
                <p class="page-head__lead">A clear, plain-language agreement for using SOUND. By browsing the site, you accept these terms.</p>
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
                <p class="legal-intro">These Terms &amp; Conditions ("Terms") govern your use of the SOUND website operated by SOUND Entertainment. They are effective from 1 December 2026. If you do not agree with them, please do not use the site.</p>

                <section id="using-sound">
                    <h2>1. Using SOUND</h2>
                    <p>SOUND is an entertainment catalogue where you can browse music, albums, artists, films and related information. The public pages are free to view. You are responsible for making sure that your use of the site is lawful in the country where you live.</p>
                    <p>We may update features, add or remove releases, or change these Terms from time to time. The effective date at the top of this page shows when the current version started.</p>
                </section>

                <section id="accounts">
                    <h2>2. Accounts</h2>
                    <ul>
                        <li>You must give accurate information when you register and keep it up to date.</li>
                        <li>You must be old enough to enter into a binding agreement in your country, or have permission from a parent or guardian.</li>
                        <li>Keep your password private. You are responsible for activity carried out through your account.</li>
                        <li>Tell us straight away if you believe someone else has accessed your account.</li>
                        <li>We may suspend or close an account that is used to break these Terms or to harm the site or other people.</li>
                    </ul>
                </section>

                <section id="content">
                    <h2>3. Content and previews</h2>
                    <p>All artist names, album titles, artwork, recordings and films shown in this catalogue are original sample content created for SOUND as a demonstration project. They are not real commercial releases.</p>
                    <p>Play buttons start short audio previews, and video play buttons start short motion previews. Previews are excerpts only and may differ from the full-length track or film. The catalogue's design, text, graphics, interface and code belong to SOUND Entertainment and may not be copied or redistributed without written permission.</p>
                    <p>You may share links to SOUND pages for personal, non-commercial purposes. You may not download, re-upload, resell or publicly perform catalogue content.</p>
                </section>

                <section id="acceptable">
                    <h2>4. Acceptable use</h2>
                    <p>To keep SOUND a calm and safe place, you agree not to:</p>
                    <ul>
                        <li>Use the site in any way that breaks the law or infringes the rights of another person.</li>
                        <li>Attempt to gain unauthorised access to the server, database, accounts or any part of the service.</li>
                        <li>Upload viruses, run automated scraping tools that overload the site, or interfere with its normal operation.</li>
                        <li>Impersonate SOUND, an artist, or another visitor.</li>
                        <li>Use the contact form to send spam, abusive material or misleading information.</li>
                    </ul>
                </section>

                <section id="submissions">
                    <h2>5. Messages and submissions</h2>
                    <p>When you send us a message through the contact form, you confirm that the information is accurate and that you have the right to share it. You give us permission to use your message to reply and to keep a record of the conversation.</p>
                    <p>Please do not send confidential material through the contact form. Unsolicited music submissions should be sent as private streaming links to <a href="mailto:music@sound.world">music@sound.world</a>.</p>
                </section>

                <section id="availability">
                    <h2>6. Availability and changes</h2>
                    <p>We work to keep SOUND available and accurate, but we do not promise uninterrupted access. The site may be unavailable during maintenance, updates or technical problems. Catalogue content, previews and features may change or be removed without notice.</p>
                    <p>We may also add reasonable usage limits, or restrict access to parts of the site, to protect the service or to comply with the law.</p>
                </section>

                <section id="liability">
                    <h2>7. Limitation of liability</h2>
                    <p>SOUND is provided on an "as is" and "as available" basis. To the fullest extent permitted by law, SOUND Entertainment is not liable for indirect or consequential loss arising from your use of the site, from any interruption in availability, or from reliance on catalogue information.</p>
                    <p>Nothing in these Terms limits rights you have under consumer law that cannot be excluded or limited by agreement.</p>
                </section>

                <section id="contact">
                    <h2>8. Contact</h2>
                    <p>Questions about these Terms? Email <a href="mailto:hello@sound.world">hello@sound.world</a> or use our <a href="<?= url('contact.php') ?>">contact form</a>.</p>
                </section>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
