<?php
/**
 * SOUND — Contact page with a working message form (stored in MySQL).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();

$subjects = ['General enquiry', 'Music submission', 'Press & partnerships', 'Technical support'];
$errors = [];
$old = ['name' => '', 'email' => '', 'subject' => $subjects[0], 'message' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    // Honeypot: real visitors never see or fill this field.
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        flash('success', 'Thanks for your message. We will be in touch soon.');
        redirect('contact.php');
    }

    if (!verify_csrf()) {
        $errors[] = 'Your session expired before the form was sent. Please try again.';
    } else {
        $old['name'] = trim((string) ($_POST['name'] ?? ''));
        $old['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
        $old['subject'] = trim((string) ($_POST['subject'] ?? ''));
        $old['message'] = trim((string) ($_POST['message'] ?? ''));

        if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 100) {
            $errors[] = 'Enter your name (between 2 and 100 characters).';
        }
        if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 190) {
            $errors[] = 'Enter a valid email address so we can reply.';
        }
        if (!in_array($old['subject'], $subjects, true)) {
            $errors[] = 'Choose a subject from the list.';
        }
        if (mb_strlen($old['message']) < 10) {
            $errors[] = 'Tell us a little more. Messages need at least 10 characters.';
        } elseif (mb_strlen($old['message']) > 3000) {
            $errors[] = 'Keep your message under 3,000 characters.';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare('INSERT INTO contacts (name, email, subject, message) VALUES (?, ?, ?, ?)');
                $stmt->execute([$old['name'], $old['email'], $old['subject'], $old['message']]);
                flash('success', 'Thanks, ' . (explode(' ', $old['name'])[0] ?: $old['name']) . '. Your message is with the SOUND team. We reply within two working days.');
                redirect('contact.php');
            } catch (PDOException $exception) {
                error_log('[SOUND] Contact form failed: ' . $exception->getMessage());
                $errors[] = 'We could not send your message just now. Please try again in a moment.';
            }
        }
    }
}

$pageTitle = 'Contact — SOUND';
$pageDescription = 'Get in touch with the SOUND team about music submissions, press, partnerships or support.';
$activePage = '';
$headerSolid = true;

include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li aria-current="page">Contact</li>
            </ol>
        </nav>
        <div class="page-head__inner">
            <div class="page-head__main">
                <p class="eyebrow"><span class="eyebrow__num">Say hello</span></p>
                <h1 class="page-head__title">Contact</h1>
                <p class="page-head__lead">A question about the catalogue, a record we should hear, or a partnership idea? Send a note. A real person reads every message.</p>
            </div>
        </div>
    </div>
</section>

<section class="page-section">
    <div class="container sound-container">
        <div class="contact-layout">
            <div class="contact-intro">
                <h2>Questions, ideas, <em>good records.</em></h2>
                <p>Pick the address that fits, or use the form and we will route your message to the right desk. We answer Monday to Friday.</p>

                <div class="contact-list">
                    <div class="contact-item">
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        <div>
                            <span>General enquiries</span>
                            <a href="mailto:<?= e(setting('contact_email', 'hello@sound.world')) ?>"><?= e(setting('contact_email', 'hello@sound.world')) ?></a>
                            <small>Anything about SOUND, your account or the catalogue.</small>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="bi bi-music-note-beamed" aria-hidden="true"></i>
                        <div>
                            <span>Music &amp; artist submissions</span>
                            <a href="mailto:music@sound.world">music@sound.world</a>
                            <small>Send a private streaming link and a short introduction.</small>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="bi bi-broadcast" aria-hidden="true"></i>
                        <div>
                            <span>Press &amp; partnerships</span>
                            <a href="mailto:press@sound.world">press@sound.world</a>
                            <small>Interviews, features, screenings and collaborations.</small>
                        </div>
                    </div>
                    <?php if (setting('contact_phone', '') !== ''): ?>
                        <div class="contact-item">
                            <i class="bi bi-telephone" aria-hidden="true"></i>
                            <div>
                                <span>Call the studio</span>
                                <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', setting('contact_phone'))) ?>"><?= e(setting('contact_phone')) ?></a>
                                <small>Monday to Friday, 09:00–17:00.</small>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="contact-item">
                        <i class="bi bi-clock" aria-hidden="true"></i>
                        <div>
                            <span>Response time</span>
                            <strong>Within two working days</strong>
                            <small>We reply to every genuine message, even when things are busy.</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="contact-form-wrap">
                <?php if ($errors): ?>
                    <div class="form-errors" role="alert">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <div>
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <form class="contact-form" method="post" action="<?= url('contact.php') ?>" novalidate>
                    <?= csrf_field() ?>

                    <div class="hp-field" aria-hidden="true">
                        <label for="contact-website">Website</label>
                        <input id="contact-website" type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="contact-name">Your name</label>
                            <input id="contact-name" type="text" name="name" value="<?= e($old['name']) ?>" placeholder="Alex Morgan" autocomplete="name" maxlength="100" required>
                        </div>
                        <div class="form-field">
                            <label for="contact-email">Email address</label>
                            <input id="contact-email" type="email" name="email" value="<?= e($old['email']) ?>" placeholder="you@example.com" autocomplete="email" inputmode="email" maxlength="190" required>
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="contact-subject">Subject</label>
                        <select id="contact-subject" name="subject" required>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?= e($subject) ?>"<?= $old['subject'] === $subject ? ' selected' : '' ?>><?= e($subject) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="contact-message">Message <span class="form-hint">10–3,000 characters</span></label>
                        <textarea id="contact-message" name="message" rows="7" placeholder="Tell us what is on your mind…" maxlength="3000" required><?= e($old['message']) ?></textarea>
                    </div>

                    <button class="btn btn-sound-primary" type="submit">Send message <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                    <p class="contact-form-note">By sending this message you agree to our <a class="text-accent" href="<?= url('privacy.php') ?>" style="text-decoration: underline; text-underline-offset: 3px;">Privacy Policy</a>. We only use your details to reply.</p>
                </form>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
