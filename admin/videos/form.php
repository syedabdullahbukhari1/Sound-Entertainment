<?php
/**
 * SOUND Admin — add / edit a video.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('videos');
$pdo = db();
$admin = current_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$video = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM videos WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $video = $stmt->fetch();
    if (!$video) {
        adm_flash('error', 'That video could not be found.');
        adm_redirect('videos/');
    }
}

$errors = [];
$form = [
    'title'        => (string) ($video['title'] ?? ''),
    'artist_id'    => (int) ($video['artist_id'] ?? 0),
    'album_id'     => (int) ($video['album_id'] ?? 0),
    'genre'        => (string) ($video['genre'] ?? 'Music Video'),
    'language'     => (string) ($video['language'] ?? 'English'),
    'category_id'  => (int) ($video['category_id'] ?? 0),
    'director'     => (string) ($video['director'] ?? ''),
    'description'  => (string) ($video['description'] ?? ''),
    'thumbnail'    => (string) ($video['thumbnail'] ?? ''),
    'video_file'   => (string) ($video['video_file'] ?? ''),
    'duration'     => (int) ($video['duration'] ?? 0),
    'release_year' => (int) ($video['release_year'] ?? (int) date('Y')),
    'date_added'   => (string) ($video['date_added'] ?? date('Y-m-d')),
    'status'       => (string) ($video['status'] ?? 'published'),
    'is_new'       => (int) ($video['is_new'] ?? 1),
];

$artists = $pdo->query('SELECT id, name FROM artists ORDER BY name ASC')->fetchAll();
$albums = $pdo->query('SELECT id, artist_id, title, release_year FROM albums ORDER BY title ASC')->fetchAll();
$genres = $pdo->query('SELECT id, name FROM genres ORDER BY name ASC')->fetchAll();
$languages = $pdo->query('SELECT id, name FROM languages ORDER BY name ASC')->fetchAll();
$years = $pdo->query('SELECT year FROM release_years ORDER BY year DESC')->fetchAll();
$categories = $pdo->query("SELECT id, name FROM categories WHERE type = 'video' ORDER BY name ASC")->fetchAll();

if (admin_is_post()) {
    $form = [
        'title'        => trim((string) ($_POST['title'] ?? '')),
        'artist_id'    => (int) ($_POST['artist_id'] ?? 0),
        'album_id'     => (int) ($_POST['album_id'] ?? 0),
        'genre'        => trim((string) ($_POST['genre'] ?? '')),
        'language'     => trim((string) ($_POST['language'] ?? '')),
        'category_id'  => (int) ($_POST['category_id'] ?? 0),
        'director'     => trim((string) ($_POST['director'] ?? '')),
        'description'  => trim((string) ($_POST['description'] ?? '')),
        'thumbnail'    => $form['thumbnail'],
        'video_file'   => $form['video_file'],
        'duration'     => (int) ($_POST['duration'] ?? 0),
        'release_year' => (int) ($_POST['release_year'] ?? 0),
        'date_added'   => trim((string) ($_POST['date_added'] ?? '')),
        'status'       => (string) ($_POST['status'] ?? 'published'),
        'is_new'       => !empty($_POST['is_new']) ? 1 : 0,
    ];

    if (!verify_csrf()) { $errors[] = 'Your session expired before the form was sent. Please try again.'; }
    if (mb_strlen($form['title']) < 1 || mb_strlen($form['title']) > 150) { $errors[] = 'Enter a video title (up to 150 characters).'; }
    $artistIds = array_map('intval', array_column($artists, 'id'));
    $albumRows = [];
    foreach ($albums as $a) { $albumRows[(int) $a['id']] = (int) $a['artist_id']; }
    if (!in_array($form['artist_id'], $artistIds, true)) { $errors[] = 'Choose an artist from the list.'; }
    if ($form['album_id'] > 0) {
        if (!isset($albumRows[$form['album_id']])) {
            $errors[] = 'Choose a valid album, or leave album empty.';
        } elseif (in_array($form['artist_id'], $artistIds, true) && $albumRows[$form['album_id']] !== $form['artist_id']) {
            $errors[] = 'The selected album belongs to a different artist. Pick a matching album.';
        }
    }
    if (!in_array($form['genre'], array_column($genres, 'name'), true)) { $errors[] = 'Choose a genre from the list.'; }
    if (!in_array($form['language'], array_column($languages, 'name'), true)) { $errors[] = 'Choose a language from the list.'; }
    if (!in_array($form['release_year'], array_map('intval', array_column($years, 'year')), true)) { $errors[] = 'Choose a release year from the list.'; }
    if ($form['duration'] < 1 || $form['duration'] > 36000) { $errors[] = 'Enter the full video duration in seconds (1–36,000).'; }
    $dateCheck = DateTime::createFromFormat('Y-m-d', $form['date_added']);
    if (!$dateCheck || $dateCheck->format('Y-m-d') !== $form['date_added']) { $errors[] = 'Enter a valid release date.'; }
    if (!in_array($form['status'], ['published', 'draft'], true)) { $errors[] = 'Choose a valid publishing status.'; }
    if ($form['director'] === '' || mb_strlen($form['director']) > 120) { $errors[] = 'Enter the director’s name (up to 120 characters).'; }
    if (mb_strlen($form['description']) > 4000) { $errors[] = 'Keep the description under 4,000 characters.'; }
    if ($form['category_id'] > 0 && !in_array($form['category_id'], array_map('intval', array_column($categories, 'id')), true)) { $errors[] = 'Choose a valid video category.'; }

    $videoUpload = admin_optional_upload('video_file', 'video', 'library', (int) $admin['id'], $errors);
    $thumbUpload = admin_optional_upload('thumbnail', 'image', 'videos', (int) $admin['id'], $errors);
    if ($videoUpload !== null) { $form['video_file'] = $videoUpload['file_name']; }
    if ($thumbUpload !== null) { $form['thumbnail'] = $thumbUpload['path']; }
    if ($form['video_file'] === '') { $errors[] = 'Upload a video file (MP4 or WebM).'; }
    if ($form['thumbnail'] === '') { $errors[] = 'Upload a thumbnail image (JPG, PNG or WebP).'; }

    if (!$errors) {
        $categoryId = $form['category_id'] > 0 ? $form['category_id'] : null;
        $albumId = $form['album_id'] > 0 ? $form['album_id'] : null;
        try {
            if ($video) {
                $sql = 'UPDATE videos SET artist_id = ?, album_id = ?, title = ?, thumbnail = ?, video_file = ?, duration = ?, release_year = ?, genre = ?, language = ?, category_id = ?, director = ?, description = ?, date_added = ?, is_new = ?, status = ? WHERE id = ?';
                $pdo->prepare($sql)->execute([
                    $form['artist_id'], $albumId, $form['title'], $form['thumbnail'], $form['video_file'], $form['duration'],
                    $form['release_year'], $form['genre'], $form['language'], $categoryId, $form['director'], $form['description'],
                    $form['date_added'], $form['is_new'], $form['status'], (int) $video['id'],
                ]);
                adm_flash('success', 'Video “' . $form['title'] . '” was updated.');
            } else {
                $slug = admin_unique_slug($pdo, 'videos', 'slug', $form['title'], 160);
                $sql = 'INSERT INTO videos (artist_id, album_id, title, slug, thumbnail, video_file, duration, release_year, genre, language, category_id, director, description, date_added, is_new, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                $pdo->prepare($sql)->execute([
                    $form['artist_id'], $albumId, $form['title'], $slug, $form['thumbnail'], $form['video_file'], $form['duration'],
                    $form['release_year'], $form['genre'], $form['language'], $categoryId, $form['director'], $form['description'],
                    $form['date_added'], $form['is_new'], $form['status'],
                ]);
                adm_flash('success', 'Video “' . $form['title'] . '” was added to the library.');
            }
            adm_redirect('videos/');
        } catch (PDOException $exception) {
            error_log('[SOUND Admin] Video save failed: ' . $exception->getMessage());
            $errors[] = 'The video could not be saved. Please check the values and try again.';
        }
    }
}

$isEdit = $video !== null;
$adminTitle = $isEdit ? 'Edit Video' : 'Add Video';
$adminPage = 'videos';
$adminEyebrow = 'Video Library';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-form-head">
    <a class="adm-back" href="<?= admin_url('videos/') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to video library</a>
    <h2><?= $isEdit ? e($video['title']) : 'New video' ?></h2>
</div>

<?php if ($errors): ?>
    <div class="adm-errors" role="alert">
        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
        <div><strong>Please fix the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    </div>
<?php endif; ?>

<form class="adm-form" method="post" action="<?= admin_url('videos/form.php') ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($video['id'] ?? 0) ?>">

    <div class="adm-form__layout">
        <div class="adm-form__main">
            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Video details</h2><p class="adm-card__sub">Shown on the video library, film cards and detail page.</p></div></header>
                <div class="adm-form__body">
                    <div class="adm-field">
                        <label for="title">Video title <span class="adm-req">*</span></label>
                        <input id="title" type="text" name="title" value="<?= e($form['title']) ?>" maxlength="150" required>
                    </div>
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="artist_id">Artist <span class="adm-req">*</span></label>
                            <select id="artist_id" name="artist_id" data-artist-select required>
                                <option value="">Choose an artist</option>
                                <?php foreach ($artists as $artist): ?>
                                    <option value="<?= (int) $artist['id'] ?>"<?= $form['artist_id'] === (int) $artist['id'] ? ' selected' : '' ?>><?= e($artist['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="adm-field">
                            <label for="album_id">Album <span class="adm-opt">(optional)</span></label>
                            <select id="album_id" name="album_id" data-album-select>
                                <option value="0">No album / standalone</option>
                                <?php foreach ($albums as $album): ?>
                                    <option value="<?= (int) $album['id'] ?>" data-artist-id="<?= (int) $album['artist_id'] ?>"<?= $form['album_id'] === (int) $album['id'] ? ' selected' : '' ?>><?= e($album['title']) ?> (<?= (int) $album['release_year'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <small class="adm-hint">Albums are filtered by the selected artist.</small>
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
                    <div class="adm-grid-3 adm-grid-3--form">
                        <div class="adm-field">
                            <label for="release_year">Release year <span class="adm-req">*</span></label>
                            <select id="release_year" name="release_year" required>
                                <?php foreach ($years as $year): ?>
                                    <option value="<?= (int) $year['year'] ?>"<?= $form['release_year'] === (int) $year['year'] ? ' selected' : '' ?>><?= (int) $year['year'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="adm-field">
                            <label for="duration">Full duration (seconds) <span class="adm-req">*</span></label>
                            <input id="duration" type="number" name="duration" value="<?= $form['duration'] > 0 ? $form['duration'] : '' ?>" min="1" max="36000" placeholder="232" required data-duration-input>
                            <small class="adm-hint" data-duration-hint>Shown as <?= e($form['duration'] > 0 ? format_duration($form['duration']) : '0:00') ?></small>
                        </div>
                        <div class="adm-field">
                            <label for="date_added">Upload / release date <span class="adm-req">*</span></label>
                            <input id="date_added" type="date" name="date_added" value="<?= e($form['date_added']) ?>" required>
                        </div>
                    </div>
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="director">Director <span class="adm-req">*</span></label>
                            <input id="director" type="text" name="director" value="<?= e($form['director']) ?>" maxlength="120" placeholder="Mira Halden" required>
                        </div>
                        <div class="adm-field">
                            <label for="category_id">Video category</label>
                            <select id="category_id" name="category_id">
                                <option value="0">No category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>"<?= $form['category_id'] === (int) $category['id'] ? ' selected' : '' ?>><?= e($category['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="adm-field">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="4" maxlength="4000" placeholder="Describe the film…"><?= e($form['description']) ?></textarea>
                    </div>
                </div>
            </section>

            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Media</h2><p class="adm-card__sub">Upload the playable preview and its 16:9 poster. Files are validated and renamed on upload.</p></div></header>
                <div class="adm-form__body">
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="video_file">Video file <?= $isEdit ? '' : '<span class="adm-req">*</span>' ?></label>
                            <input id="video_file" type="file" name="video_file" accept=".mp4,.webm,video/mp4,video/webm" data-video-input>
                            <small class="adm-hint">MP4 or WebM · max 200 MB (limited by PHP upload settings). <?= $isEdit ? 'Leave empty to keep the current file.' : 'Required for a new video.' ?></small>
                            <?php if ($isEdit && $form['video_file'] !== ''): ?>
                                <div class="adm-file-current"><i class="bi bi-camera-video" aria-hidden="true"></i><span><?= e($form['video_file']) ?></span><a href="<?= e(asset('media/video/' . rawurlencode($form['video_file']))) ?>" target="_blank" rel="noopener">Open</a></div>
                            <?php endif; ?>
                        </div>
                        <div class="adm-field">
                            <label for="thumbnail">Thumbnail <?= $isEdit ? '' : '<span class="adm-req">*</span>' ?></label>
                            <input id="thumbnail" type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp" data-image-input>
                            <small class="adm-hint">JPG, PNG or WebP · 16:9 recommended · max 5 MB.</small>
                            <div class="adm-preview adm-preview--wide<?= $form['thumbnail'] !== '' ? '' : ' is-empty' ?>" data-image-preview-wrap>
                                <img src="<?= e($form['thumbnail'] !== '' ? img_url($form['thumbnail']) : asset('img/video-after-hours.jpg')) ?>" alt="Thumbnail preview" data-image-preview>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <aside class="adm-form__side">
            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Publishing</h2></div></header>
                <div class="adm-form__body">
                    <div class="adm-field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="published"<?= $form['status'] === 'published' ? ' selected' : '' ?>>Published</option>
                            <option value="draft"<?= $form['status'] === 'draft' ? ' selected' : '' ?>>Draft</option>
                        </select>
                    </div>
                    <label class="adm-check">
                        <input type="checkbox" name="is_new" value="1"<?= $form['is_new'] ? ' checked' : '' ?>>
                        <span><strong>Mark as NEW</strong><small>Highlights the video as a fresh release.</small></span>
                    </label>
                </div>
                <div class="adm-form__actions">
                    <button class="adm-btn adm-btn--primary adm-btn--block" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> <?= $isEdit ? 'Save changes' : 'Create video' ?></button>
                    <a class="adm-btn adm-btn--ghost adm-btn--block" href="<?= admin_url('videos/') ?>">Cancel</a>
                </div>
            </section>
        </aside>
    </div>
</form>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
