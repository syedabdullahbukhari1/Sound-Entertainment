<?php
/**
 * SOUND Admin — add / edit an artist.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('artists');
$pdo = db();
$admin = current_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$artist = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM artists WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $artist = $stmt->fetch();
    if (!$artist) {
        adm_flash('error', 'That artist could not be found.');
        adm_redirect('artists/');
    }
}

$errors = [];
$form = [
    'name'       => (string) ($artist['name'] ?? ''),
    'role'       => (string) ($artist['role'] ?? ''),
    'origin'     => (string) ($artist['origin'] ?? ''),
    'bio'        => (string) ($artist['bio'] ?? ''),
    'image'      => (string) ($artist['image'] ?? ''),
    'featured'   => (int) ($artist['featured'] ?? 1),
    'sort_order' => (int) ($artist['sort_order'] ?? 0),
];

if (admin_is_post()) {
    $form = [
        'name'       => trim(preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')) ?? ''),
        'role'       => trim((string) ($_POST['role'] ?? '')),
        'origin'     => trim((string) ($_POST['origin'] ?? '')),
        'bio'        => trim((string) ($_POST['bio'] ?? '')),
        'image'      => $form['image'],
        'featured'   => !empty($_POST['featured']) ? 1 : 0,
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
    ];

    if (!verify_csrf()) { $errors[] = 'Your session expired before the form was sent. Please try again.'; }
    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 120) { $errors[] = 'Enter the artist name (2–120 characters).'; }
    if ($form['role'] === '' || mb_strlen($form['role']) > 80) { $errors[] = 'Enter a role or genre (up to 80 characters).'; }
    if ($form['origin'] === '' || mb_strlen($form['origin']) > 80) { $errors[] = 'Enter the artist origin (up to 80 characters).'; }
    if (mb_strlen($form['bio']) < 20 || mb_strlen($form['bio']) > 3000) { $errors[] = 'Write a biography between 20 and 3,000 characters.'; }
    if ($form['sort_order'] < 0 || $form['sort_order'] > 9999) { $errors[] = 'Display order must be between 0 and 9,999.'; }

    $upload = admin_optional_upload('image', 'image', 'artists', (int) $admin['id'], $errors);
    if ($upload !== null) { $form['image'] = $upload['path']; }
    if ($form['image'] === '') { $errors[] = 'Upload an artist photograph (JPG, PNG or WebP).'; }

    if (!$errors) {
        try {
            if ($artist) {
                $pdo->prepare('UPDATE artists SET name = ?, role = ?, origin = ?, bio = ?, image = ?, featured = ?, sort_order = ? WHERE id = ?')
                    ->execute([$form['name'], $form['role'], $form['origin'], $form['bio'], $form['image'], $form['featured'], $form['sort_order'], (int) $artist['id']]);
                adm_flash('success', 'Artist “' . $form['name'] . '” was updated.');
            } else {
                $slug = admin_unique_slug($pdo, 'artists', 'slug', $form['name'], 140);
                $pdo->prepare('INSERT INTO artists (name, slug, role, origin, bio, image, featured, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$form['name'], $slug, $form['role'], $form['origin'], $form['bio'], $form['image'], $form['featured'], $form['sort_order']]);
                adm_flash('success', 'Artist “' . $form['name'] . '” was added to the roster.');
            }
            adm_redirect('artists/');
        } catch (PDOException $exception) {
            error_log('[SOUND Admin] Artist save failed: ' . $exception->getMessage());
            $errors[] = 'The artist could not be saved. Please try again.';
        }
    }
}

$isEdit = $artist !== null;
$adminTitle = $isEdit ? 'Edit Artist' : 'Add Artist';
$adminPage = 'artists';
$adminEyebrow = 'Catalogue';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-form-head">
    <a class="adm-back" href="<?= admin_url('artists/') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to artists</a>
    <h2><?= $isEdit ? e($artist['name']) : 'New artist' ?></h2>
</div>

<?php if ($errors): ?>
    <div class="adm-errors" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><div><strong>Please fix the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div>
<?php endif; ?>

<form class="adm-form" method="post" action="<?= admin_url('artists/form.php') ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($artist['id'] ?? 0) ?>">
    <div class="adm-form__layout">
        <div class="adm-form__main">
            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Artist profile</h2><p class="adm-card__sub">Used on the roster, featured artist grid and artist detail page.</p></div></header>
                <div class="adm-form__body">
                    <div class="adm-field">
                        <label for="name">Artist name <span class="adm-req">*</span></label>
                        <input id="name" type="text" name="name" value="<?= e($form['name']) ?>" maxlength="120" required>
                    </div>
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="role">Role / genre <span class="adm-req">*</span></label>
                            <input id="role" type="text" name="role" value="<?= e($form['role']) ?>" maxlength="80" placeholder="Alternative Pop" required>
                        </div>
                        <div class="adm-field">
                            <label for="origin">Origin <span class="adm-req">*</span></label>
                            <input id="origin" type="text" name="origin" value="<?= e($form['origin']) ?>" maxlength="80" placeholder="London, UK" required>
                        </div>
                    </div>
                    <div class="adm-field">
                        <label for="bio">Biography <span class="adm-req">*</span></label>
                        <textarea id="bio" name="bio" rows="7" maxlength="3000" required placeholder="Tell the artist's story…"><?= e($form['bio']) ?></textarea>
                        <small class="adm-hint">20–3,000 characters. Displayed on the artist page.</small>
                    </div>
                </div>
            </section>
            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Photograph</h2><p class="adm-card__sub">A portrait crops best at 4:5. JPG, PNG or WebP, up to 5 MB.</p></div></header>
                <div class="adm-form__body">
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="image">Artist photograph <?= $isEdit ? '' : '<span class="adm-req">*</span>' ?></label>
                            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-input>
                            <small class="adm-hint"><?= $isEdit ? 'Leave empty to keep the current photograph.' : 'Required for a new artist.' ?></small>
                        </div>
                        <div class="adm-field">
                            <label>Preview</label>
                            <div class="adm-preview adm-preview--portrait<?= $form['image'] !== '' ? '' : ' is-empty' ?>" data-image-preview-wrap>
                                <img src="<?= e($form['image'] !== '' ? img_url($form['image']) : asset('img/artist-elena-voss.jpg')) ?>" alt="Artist image preview" data-image-preview>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
        <aside class="adm-form__side">
            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Placement</h2></div></header>
                <div class="adm-form__body">
                    <label class="adm-check">
                        <input type="checkbox" name="featured" value="1"<?= $form['featured'] ? ' checked' : '' ?>>
                        <span><strong>Featured artist</strong><small>Shows the artist in the homepage “Featured Artists” grid.</small></span>
                    </label>
                    <div class="adm-field">
                        <label for="sort_order">Display order</label>
                        <input id="sort_order" type="number" name="sort_order" value="<?= $form['sort_order'] ?>" min="0" max="9999">
                        <small class="adm-hint">Lower numbers appear first.</small>
                    </div>
                </div>
                <div class="adm-form__actions">
                    <button class="adm-btn adm-btn--primary adm-btn--block" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> <?= $isEdit ? 'Save changes' : 'Create artist' ?></button>
                    <a class="adm-btn adm-btn--ghost adm-btn--block" href="<?= admin_url('artists/') ?>">Cancel</a>
                </div>
            </section>
        </aside>
    </div>
</form>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
