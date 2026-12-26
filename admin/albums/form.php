<?php
/**
 * SOUND ADMIN — add / edit an album and review its linked songs.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('albums');
$pdo = db();
$admin = current_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$album = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM albums WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $album = $stmt->fetch();
    if (!$album) {
        adm_flash('error', 'That album could not be found.');
        adm_redirect('albums/');
    }
}

$errors = [];
$form = [
    'title'        => (string) ($album['title'] ?? ''),
    'artist_id'    => (int) ($album['artist_id'] ?? 0),
    'genre'        => (string) ($album['genre'] ?? ''),
    'language'     => (string) ($album['language'] ?? ''),
    'release_year' => (int) ($album['release_year'] ?? (int) date('Y')),
    'description'  => (string) ($album['description'] ?? ''),
    'cover'        => (string) ($album['cover'] ?? ''),
    'featured'     => (int) ($album['featured'] ?? 0),
];

$artists = $pdo->query('SELECT id, name FROM artists ORDER BY name ASC')->fetchAll();
$genres = $pdo->query('SELECT id, name FROM genres ORDER BY name ASC')->fetchAll();
$languages = $pdo->query('SELECT id, name FROM languages ORDER BY name ASC')->fetchAll();
$years = $pdo->query('SELECT year FROM release_years ORDER BY year DESC')->fetchAll();

$linkedSongs = [];
if ($album) {
    $stmt = $pdo->prepare('SELECT id, title, track_number, duration, status, is_new FROM songs WHERE album_id = ? ORDER BY track_number ASC, id ASC');
    $stmt->execute([(int) $album['id']]);
    $linkedSongs = $stmt->fetchAll();
}

if (admin_is_post()) {
    $form = [
        'title'        => trim((string) ($_POST['title'] ?? '')),
        'artist_id'    => (int) ($_POST['artist_id'] ?? 0),
        'genre'        => trim((string) ($_POST['genre'] ?? '')),
        'language'     => trim((string) ($_POST['language'] ?? '')),
        'release_year' => (int) ($_POST['release_year'] ?? 0),
        'description'  => trim((string) ($_POST['description'] ?? '')),
        'cover'        => $form['cover'],
        'featured'     => !empty($_POST['featured']) ? 1 : 0,
    ];

    if (!verify_csrf()) { $errors[] = 'Your session expired before the form was sent. Please try again.'; }
    if (mb_strlen($form['title']) < 1 || mb_strlen($form['title']) > 150) { $errors[] = 'Enter an album title (up to 150 characters).'; }
    if (!in_array($form['artist_id'], array_map('intval', array_column($artists, 'id')), true)) { $errors[] = 'Choose an artist from the list.'; }
    if (!in_array($form['genre'], array_column($genres, 'name'), true)) { $errors[] = 'Choose a genre from the list.'; }
    if (!in_array($form['language'], array_column($languages, 'name'), true)) { $errors[] = 'Choose a language from the list.'; }
    if (!in_array($form['release_year'], array_map('intval', array_column($years, 'year')), true)) { $errors[] = 'Choose a release year from the list.'; }
    if (mb_strlen($form['description']) < 10 || mb_strlen($form['description']) > 2000) { $errors[] = 'Write an album description between 10 and 2,000 characters.'; }

    $upload = admin_optional_upload('cover', 'image', 'albums', (int) $admin['id'], $errors);
    if ($upload !== null) { $form['cover'] = $upload['path']; }
    if ($form['cover'] === '') { $errors[] = 'Upload album artwork (JPG, PNG or WebP).'; }

    // Keep songs and their artist aligned when an album's artist changes.
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($album) {
                $pdo->prepare('UPDATE albums SET artist_id = ?, title = ?, cover = ?, release_year = ?, genre = ?, language = ?, description = ?, featured = ? WHERE id = ?')
                    ->execute([$form['artist_id'], $form['title'], $form['cover'], $form['release_year'], $form['genre'], $form['language'], $form['description'], $form['featured'], (int) $album['id']]);
                // Songs inherit the album's artist, genre, language and year so public pages stay consistent.
                $pdo->prepare('UPDATE songs SET artist_id = ?, genre = ?, language = ?, release_year = ? WHERE album_id = ?')
                    ->execute([$form['artist_id'], $form['genre'], $form['language'], $form['release_year'], (int) $album['id']]);
                $pdo->prepare('UPDATE videos SET artist_id = ? WHERE album_id = ?')->execute([$form['artist_id'], (int) $album['id']]);
                $pdo->commit();
                adm_flash('success', 'Album “' . $form['title'] . '” was updated. Linked songs and videos now match its artist and metadata.');
            } else {
                $slug = admin_unique_slug($pdo, 'albums', 'slug', $form['title'], 160);
                $pdo->prepare('INSERT INTO albums (artist_id, title, slug, cover, release_year, genre, language, description, featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$form['artist_id'], $form['title'], $slug, $form['cover'], $form['release_year'], $form['genre'], $form['language'], $form['description'], $form['featured']]);
                $pdo->commit();
                adm_flash('success', 'Album “' . $form['title'] . '” was created. Add songs to it from the Music Library.');
            }
            adm_redirect('albums/');
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('[SOUND Admin] Album save failed: ' . $exception->getMessage());
            $errors[] = 'The album could not be saved. Please try again.';
        }
    }
}

$isEdit = $album !== null;
$adminTitle = $isEdit ? 'Edit Album' : 'Create Album';
$adminPage = 'albums';
$adminEyebrow = 'Catalogue';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-form-head">
    <a class="adm-back" href="<?= admin_url('albums/') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to albums</a>
    <h2><?= $isEdit ? e($album['title']) : 'New album' ?></h2>
</div>

<?php if ($errors): ?>
    <div class="adm-errors" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><div><strong>Please fix the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div>
<?php endif; ?>

<form class="adm-form" method="post" action="<?= admin_url('albums/form.php') ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($album['id'] ?? 0) ?>">
    <div class="adm-form__layout">
        <div class="adm-form__main">
            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Album details</h2><p class="adm-card__sub">Appears on the album page, browse pages and every song that belongs to it.</p></div></header>
                <div class="adm-form__body">
                    <div class="adm-field">
                        <label for="title">Album title <span class="adm-req">*</span></label>
                        <input id="title" type="text" name="title" value="<?= e($form['title']) ?>" maxlength="150" required>
                    </div>
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="artist_id">Artist <span class="adm-req">*</span></label>
                            <select id="artist_id" name="artist_id" required>
                                <option value="">Choose an artist</option>
                                <?php foreach ($artists as $artist): ?>
                                    <option value="<?= (int) $artist['id'] ?>"<?= $form['artist_id'] === (int) $artist['id'] ? ' selected' : '' ?>><?= e($artist['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="adm-field">
                            <label for="release_year">Release year <span class="adm-req">*</span></label>
                            <select id="release_year" name="release_year" required>
                                <?php foreach ($years as $year): ?>
                                    <option value="<?= (int) $year['year'] ?>"<?= $form['release_year'] === (int) $year['year'] ? ' selected' : '' ?>><?= (int) $year['year'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="genre">Genre <span class="adm-req">*</span></label>
                            <select id="genre" name="genre" required>
                                <option value="">Choose a genre</option>
                                <?php foreach ($genres as $genre): ?>
                                    <option value="<?= e($genre['name']) ?>"<?= $form['genre'] === $genre['name'] ? ' selected' : '' ?>><?= e($genre['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="adm-field">
                            <label for="language">Language <span class="adm-req">*</span></label>
                            <select id="language" name="language" required>
                                <option value="">Choose a language</option>
                                <?php foreach ($languages as $language): ?>
                                    <option value="<?= e($language['name']) ?>"<?= $form['language'] === $language['name'] ? ' selected' : '' ?>><?= e($language['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="adm-field">
                        <label for="description">Description <span class="adm-req">*</span></label>
                        <textarea id="description" name="description" rows="5" maxlength="2000" required placeholder="What is this record about?"><?= e($form['description']) ?></textarea>
                    </div>
                </div>
            </section>

            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Album artwork</h2><p class="adm-card__sub">Square artwork, at least 800 × 800 px. JPG, PNG or WebP, up to 5 MB.</p></div></header>
                <div class="adm-form__body">
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="cover">Cover image <?= $isEdit ? '' : '<span class="adm-req">*</span>' ?></label>
                            <input id="cover" type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-image-input>
                            <small class="adm-hint"><?= $isEdit ? 'Leave empty to keep the current artwork.' : 'Required for a new album.' ?></small>
                        </div>
                        <div class="adm-field">
                            <label>Preview</label>
                            <div class="adm-preview<?= $form['cover'] !== '' ? '' : ' is-empty' ?>" data-image-preview-wrap>
                                <img src="<?= e($form['cover'] !== '' ? img_url($form['cover']) : asset('img/cover-after-hours.jpg')) ?>" alt="Album cover preview" data-image-preview>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <?php if ($isEdit): ?>
                <section class="adm-card">
                    <header class="adm-card__head">
                        <div><h2>Songs on this album</h2><p class="adm-card__sub">Songs are assigned to albums from the song form.</p></div>
                        <a class="adm-btn adm-btn--sm adm-btn--primary" href="<?= admin_url('music/form.php?album_id=' . (int) $album['id'] . '&artist_id=' . (int) $album['artist_id']) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add song to album</a>
                    </header>
                    <?php if ($linkedSongs): ?>
                        <div class="adm-table-wrap">
                            <table class="adm-table">
                                <thead><tr><th>#</th><th>Song</th><th>Length</th><th>Status</th><th class="adm-td-actions">Action</th></tr></thead>
                                <tbody>
                                <?php foreach ($linkedSongs as $song): ?>
                                    <?php [$statusLabel, $statusTone] = admin_badge($song['status']); ?>
                                    <tr>
                                        <td class="adm-muted"><?= str_pad((string) $song['track_number'], 2, '0', STR_PAD_LEFT) ?></td>
                                        <td><strong><?= e($song['title']) ?></strong><?php if ($song['is_new']): ?> <span class="adm-badge adm-badge--accent">New</span><?php endif; ?></td>
                                        <td class="adm-nowrap"><?= e(format_duration((int) $song['duration'])) ?></td>
                                        <td><span class="adm-badge adm-badge--<?= $statusTone ?>"><?= e($statusLabel) ?></span></td>
                                        <td class="adm-td-actions"><a class="adm-icon-btn" href="<?= admin_url('music/form.php?id=' . (int) $song['id']) ?>" title="Edit song" aria-label="Edit <?= e($song['title']) ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="adm-empty adm-empty--compact"><i class="bi bi-music-note" aria-hidden="true"></i><p>No songs are linked to this album yet.</p><a class="adm-btn adm-btn--sm adm-btn--primary" href="<?= admin_url('music/form.php?album_id=' . (int) $album['id'] . '&artist_id=' . (int) $album['artist_id']) ?>">Add the first song</a></div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>

        <aside class="adm-form__side">
            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Visibility</h2></div></header>
                <div class="adm-form__body">
                    <label class="adm-check">
                        <input type="checkbox" name="featured" value="1"<?= $form['featured'] ? ' checked' : '' ?>>
                        <span><strong>Featured release</strong><small>Powers the homepage hero when no featured song is chosen in settings.</small></span>
                    </label>
                    <?php if ($isEdit): ?>
                        <p class="adm-hint adm-hint--block">Changing artist, genre, language or year updates every song linked to this album, so public pages stay consistent.</p>
                    <?php endif; ?>
                </div>
                <div class="adm-form__actions">
                    <button class="adm-btn adm-btn--primary adm-btn--block" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> <?= $isEdit ? 'Save changes' : 'Create album' ?></button>
                    <a class="adm-btn adm-btn--ghost adm-btn--block" href="<?= admin_url('albums/') ?>">Cancel</a>
                </div>
            </section>
        </aside>
    </div>
</form>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
