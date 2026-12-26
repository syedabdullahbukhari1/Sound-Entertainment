<?php
/**
 * SOUND Admin — website settings (super admin only).
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('settings');
$pdo = db();
$admin = current_admin();

$defaults = [
    'site_name' => 'SOUND',
    'site_tagline' => 'Discover Music. Experience Movies.',
    'homepage_description' => 'Explore the latest songs, iconic artists and unforgettable music videos. Everything you love, all in one place.',
    'contact_email' => 'hello@sound.world',
    'contact_phone' => '',
    'social_instagram' => '',
    'social_x' => '',
    'social_youtube' => '',
    'footer_text' => 'Independent music and film, curated in one place.',
    'footer_note' => '',
    'site_logo' => '',
    'homepage_featured_song_id' => '',
    'homepage_featured_video_id' => '',
];

$errors = [];
$form = $defaults;
$rows = $pdo->query('SELECT setting_key, setting_value FROM website_settings')->fetchAll();
foreach ($rows as $row) {
    if (array_key_exists($row['setting_key'], $form)) {
        $form[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
    }
}

$songs = $pdo->query('SELECT s.id, s.title, ar.name AS artist_name FROM songs s JOIN artists ar ON ar.id = s.artist_id ORDER BY s.title ASC')->fetchAll();
$videos = $pdo->query('SELECT v.id, v.title, ar.name AS artist_name FROM videos v JOIN artists ar ON ar.id = v.artist_id ORDER BY v.title ASC')->fetchAll();

if (admin_is_post()) {
    $keys = ['site_name', 'site_tagline', 'homepage_description', 'contact_email', 'contact_phone', 'social_instagram', 'social_x', 'social_youtube', 'footer_text', 'footer_note', 'homepage_featured_song_id', 'homepage_featured_video_id'];
    foreach ($keys as $key) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if (!verify_csrf()) { $errors[] = 'Your session expired before the form was sent. Please try again.'; }
    if ($form['site_name'] === '' || mb_strlen($form['site_name']) > 60) { $errors[] = 'Website name is required (up to 60 characters).'; }
    if (mb_strlen($form['site_tagline']) > 120) { $errors[] = 'Tagline must be 120 characters or fewer.'; }
    if (mb_strlen($form['homepage_description']) < 10 || mb_strlen($form['homepage_description']) > 500) { $errors[] = 'Homepage description should be 10–500 characters.'; }
    if ($form['contact_email'] === '' || !filter_var($form['contact_email'], FILTER_VALIDATE_EMAIL) || strlen($form['contact_email']) > 190) { $errors[] = 'Enter a valid contact email address.'; }
    if (mb_strlen($form['contact_phone']) > 40) { $errors[] = 'Contact number must be 40 characters or fewer.'; }
    foreach (['social_instagram' => 'Instagram', 'social_x' => 'X', 'social_youtube' => 'YouTube'] as $key => $label) {
        if ($form[$key] !== '' && (!filter_var($form[$key], FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $form[$key]) || strlen($form[$key]) > 255)) {
            $errors[] = "$label link must be a full http(s) URL (up to 255 characters), or left empty.";
        }
    }
    if (mb_strlen($form['footer_text']) > 255) { $errors[] = 'Footer text must be 255 characters or fewer.'; }
    if (mb_strlen($form['footer_note']) > 255) { $errors[] = 'Footer note must be 255 characters or fewer.'; }

    $songIds = array_map('intval', array_column($songs, 'id'));
    $videoIds = array_map('intval', array_column($videos, 'id'));
    if ($form['homepage_featured_song_id'] !== '' && !in_array((int) $form['homepage_featured_song_id'], $songIds, true)) {
        $errors[] = 'Choose a valid featured song for the homepage, or “Automatic”.';
    }
    if ($form['homepage_featured_video_id'] !== '' && !in_array((int) $form['homepage_featured_video_id'], $videoIds, true)) {
        $errors[] = 'Choose a valid featured video for the homepage, or “Automatic”.';
    }

    $logoPath = $form['site_logo'];
    if (!empty($_POST['remove_logo'])) { $logoPath = ''; }
    $upload = admin_optional_upload('logo', 'image', 'site', (int) $admin['id'], $errors);
    if ($upload !== null) { $logoPath = $upload['path']; }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO website_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
            foreach ($keys as $key) {
                $stmt->execute([$key, $form[$key]]);
            }
            $stmt->execute(['site_logo', $logoPath]);
            $pdo->commit();
            adm_flash('success', 'Website settings were saved.');
            adm_redirect('settings/');
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('[SOUND Admin] Settings save failed: ' . $exception->getMessage());
            $errors[] = 'Settings could not be saved. Please try again.';
        }
    }
    $form['site_logo'] = $logoPath;
}

$adminTitle = 'Website Settings';
$adminPage = 'settings';
$adminEyebrow = 'System';
include dirname(__DIR__) . '/includes/header.php';
?>

<?php if ($errors): ?>
    <div class="adm-errors" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><div><strong>Please fix the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div>
<?php endif; ?>

<form class="adm-form" method="post" action="<?= admin_url('settings/') ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="adm-settings-layout">
        <section class="adm-card">
            <header class="adm-card__head"><div><h2>Brand</h2><p class="adm-card__sub">Name, tagline and logo shown across the public site.</p></div></header>
            <div class="adm-form__body">
                <div class="adm-grid-2 adm-grid-2--form">
                    <div class="adm-field">
                        <label for="site_name">Website name <span class="adm-req">*</span></label>
                        <input id="site_name" type="text" name="site_name" value="<?= e($form['site_name']) ?>" maxlength="60" required>
                    </div>
                    <div class="adm-field">
                        <label for="site_tagline">Tagline</label>
                        <input id="site_tagline" type="text" name="site_tagline" value="<?= e($form['site_tagline']) ?>" maxlength="120">
                    </div>
                </div>
                <div class="adm-grid-2 adm-grid-2--form">
                    <div class="adm-field">
                        <label for="logo">Website logo</label>
                        <input id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp" data-image-input>
                        <small class="adm-hint">PNG with transparency or JPG, up to 5 MB. Leave empty to keep the current logo.</small>
                        <?php if ($form['site_logo'] !== ''): ?>
                            <label class="adm-check adm-check--inline"><input type="checkbox" name="remove_logo" value="1"><span><strong>Remove current logo</strong></span></label>
                        <?php endif; ?>
                    </div>
                    <div class="adm-field">
                        <label>Current logo</label>
                        <div class="adm-preview adm-preview--logo<?= $form['site_logo'] !== '' ? '' : ' is-empty' ?>" data-image-preview-wrap>
                            <img src="<?= e($form['site_logo'] !== '' ? img_url($form['site_logo']) : admin_asset('images/favicon.svg')) ?>" alt="Logo preview" data-image-preview>
                        </div>
                    </div>
                </div>
                <div class="adm-field">
                    <label for="footer_text">Footer text</label>
                    <input id="footer_text" type="text" name="footer_text" value="<?= e($form['footer_text']) ?>" maxlength="255" placeholder="Short description under the footer logo">
                </div>
                <div class="adm-field">
                    <label for="footer_note">Footer note</label>
                    <input id="footer_note" type="text" name="footer_note" value="<?= e($form['footer_note']) ?>" maxlength="255" placeholder="Small line in the footer bottom row">
                </div>
            </div>
        </section>

        <section class="adm-card">
            <header class="adm-card__head"><div><h2>Homepage</h2><p class="adm-card__sub">Description and featured content on the public landing page.</p></div></header>
            <div class="adm-form__body">
                <div class="adm-field">
                    <label for="homepage_description">Homepage description <span class="adm-req">*</span></label>
                    <textarea id="homepage_description" name="homepage_description" rows="3" maxlength="500" required><?= e($form['homepage_description']) ?></textarea>
                    <small class="adm-hint">Shown in the hero section under “Discover Music. Experience Movies.”</small>
                </div>
                <div class="adm-grid-2 adm-grid-2--form">
                    <div class="adm-field">
                        <label for="homepage_featured_song_id">Featured hero song</label>
                        <select id="homepage_featured_song_id" name="homepage_featured_song_id">
                            <option value="">Automatic — latest featured album</option>
                            <?php foreach ($songs as $song): ?>
                                <option value="<?= (int) $song['id'] ?>"<?= $form['homepage_featured_song_id'] === (string) $song['id'] ? ' selected' : '' ?>><?= e($song['title']) ?> — <?= e($song['artist_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="adm-hint">The chosen song’s album becomes the hero artwork.</small>
                    </div>
                    <div class="adm-field">
                        <label for="homepage_featured_video_id">Featured lead video</label>
                        <select id="homepage_featured_video_id" name="homepage_featured_video_id">
                            <option value="">Automatic — latest video</option>
                            <?php foreach ($videos as $video): ?>
                                <option value="<?= (int) $video['id'] ?>"<?= $form['homepage_featured_video_id'] === (string) $video['id'] ? ' selected' : '' ?>><?= e($video['title']) ?> — <?= e($video['artist_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="adm-hint">Pins one film as the large Featured Videos lead.</small>
                    </div>
                </div>
            </div>
        </section>

        <section class="adm-card">
            <header class="adm-card__head"><div><h2>Contact</h2><p class="adm-card__sub">Displayed on the public contact page.</p></div></header>
            <div class="adm-form__body">
                <div class="adm-grid-2 adm-grid-2--form">
                    <div class="adm-field">
                        <label for="contact_email">Contact email <span class="adm-req">*</span></label>
                        <input id="contact_email" type="email" name="contact_email" value="<?= e($form['contact_email']) ?>" maxlength="190" required>
                    </div>
                    <div class="adm-field">
                        <label for="contact_phone">Contact number</label>
                        <input id="contact_phone" type="text" name="contact_phone" value="<?= e($form['contact_phone']) ?>" maxlength="40" placeholder="+44 20 7946 0958">
                    </div>
                </div>
            </div>
        </section>

        <section class="adm-card">
            <header class="adm-card__head"><div><h2>Social media</h2><p class="adm-card__sub">Linked from the public footer. Leave a field empty to hide that link.</p></div></header>
            <div class="adm-form__body">
                <div class="adm-grid-3 adm-grid-3--form">
                    <div class="adm-field">
                        <label for="social_instagram">Instagram URL</label>
                        <input id="social_instagram" type="url" name="social_instagram" value="<?= e($form['social_instagram']) ?>" maxlength="255" placeholder="https://instagram.com/…">
                    </div>
                    <div class="adm-field">
                        <label for="social_x">X (Twitter) URL</label>
                        <input id="social_x" type="url" name="social_x" value="<?= e($form['social_x']) ?>" maxlength="255" placeholder="https://x.com/…">
                    </div>
                    <div class="adm-field">
                        <label for="social_youtube">YouTube URL</label>
                        <input id="social_youtube" type="url" name="social_youtube" value="<?= e($form['social_youtube']) ?>" maxlength="255" placeholder="https://youtube.com/…">
                    </div>
                </div>
            </div>
            <div class="adm-form__actions adm-form__actions--row">
                <button class="adm-btn adm-btn--primary" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> Save website settings</button>
                <a class="adm-btn adm-btn--ghost" href="<?= url('index.php') ?>" target="_blank" rel="noopener">Preview website <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
            </div>
        </section>
    </div>
</form>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
