<?php
/**
 * SOUND Admin — add / edit a song.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('music');
$pdo = db();
$admin = current_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$song = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM songs WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $song = $stmt->fetch();
    if (!$song) {
        adm_flash('error', 'That song could not be found.');
        adm_redirect('music/');
    }
}

$errors = [];
$form = [
    'title'         => (string) ($song['title'] ?? ''),
    'artist_id'     => (int) ($song['artist_id'] ?? $_GET['artist_id'] ?? 0),
    'album_id'      => (int) ($song['album_id'] ?? $_GET['album_id'] ?? 0),
    'genre'         => (string) ($song['genre'] ?? ''),
    'language'      => (string) ($song['language'] ?? ''),
    'description'   => (string) ($song['description'] ?? ''),
    'cover'         => (string) ($song['cover'] ?? ''),
    'audio'         => (string) ($song['audio'] ?? ''),
    'release_year'  => (int) ($song['release_year'] ?? (int) date('Y')),
    'duration'      => (int) ($song['duration'] ?? 0),
    'track_number'  => (int) ($song['track_number'] ?? 1),
    'date_added'    => (string) ($song['date_added'] ?? date('Y-m-d')),
    'status'        => (string) ($song['status'] ?? 'published'),
    'is_new'        => (int) ($song['is_new'] ?? 1),
    'is_trending'   => (int) ($song['is_trending'] ?? 0),
    'trending_rank' => ($song !== null && $song['trending_rank'] !== null) ? (string) $song['trending_rank'] : '',
    'category_id'   => (int) ($song['category_id'] ?? 0),
];

$artists = $pdo->query('SELECT id, name FROM artists ORDER BY name ASC')->fetchAll();
$albums = $pdo->query('SELECT id, artist_id, title, release_year FROM albums ORDER BY title ASC')->fetchAll();
$genres = $pdo->query('SELECT id, name FROM genres ORDER BY name ASC')->fetchAll();
$languages = $pdo->query('SELECT id, name FROM languages ORDER BY name ASC')->fetchAll();
$years = $pdo->query('SELECT year FROM release_years ORDER BY year DESC')->fetchAll();
$categories = $pdo->query("SELECT id, name FROM categories WHERE type = 'music' ORDER BY name ASC")->fetchAll();

if (admin_is_post()) {
    $form = [
        'title'         => trim((string) ($_POST['title'] ?? '')),
        'artist_id'     => (int) ($_POST['artist_id'] ?? 0),
        'album_id'      => (int) ($_POST['album_id'] ?? 0),
        'genre'         => trim((string) ($_POST['genre'] ?? '')),
        'language'      => trim((string) ($_POST['language'] ?? '')),
        'description'   => trim((string) ($_POST['description'] ?? '')),
        'cover'         => $form['cover'],
        'audio'         => $form['audio'],
        'release_year'  => (int) ($_POST['release_year'] ?? 0),
        'duration'      => (int) ($_POST['duration'] ?? 0),
        'track_number'  => (int) ($_POST['track_number'] ?? 1),
        'date_added'    => trim((string) ($_POST['date_added'] ?? '')),
        'status'        => (string) ($_POST['status'] ?? 'published'),
        'is_new'        => !empty($_POST['is_new']) ? 1 : 0,
        'is_trending'   => !empty($_POST['is_trending']) ? 1 : 0,
        'trending_rank' => trim((string) ($_POST['trending_rank'] ?? '')),
        'category_id'   => (int) ($_POST['category_id'] ?? 0),
    ];

    if (!verify_csrf()) {
        $errors[] = 'Your session expired before the form was sent. Please try again.';
    }

    if (mb_strlen($form['title']) < 1 || mb_strlen($form['title']) > 150) {
        $errors[] = 'Enter a song title (up to 150 characters).';
    }
    $artistIds = array_map('intval', array_column($artists, 'id'));
    $albumRows = [];
    foreach ($albums as $a) { $albumRows[(int) $a['id']] = (int) $a['artist_id']; }
    if (!in_array($form['artist_id'], $artistIds, true)) {
        $errors[] = 'Choose an artist from the list.';
    }
    if (!isset($albumRows[$form['album_id']])) {
        $errors[] = 'Choose an album from the list.';
    } elseif (isset($albumRows[$form['album_id']]) && in_array($form['artist_id'], $artistIds, true) && $albumRows[$form['album_id']] !== $form['artist_id']) {
        $errors[] = 'The selected album belongs to a different artist. Pick a matching album.';
    }
    if (!in_array($form['genre'], array_column($genres, 'name'), true)) {
        $errors[] = 'Choose a genre from the list.';
    }
    if (!in_array($form['language'], array_column($languages, 'name'), true)) {
        $errors[] = 'Choose a language from the list.';
    }
    $allowedYears = array_map('intval', array_column($years, 'year'));
    if (!in_array($form['release_year'], $allowedYears, true)) {
        $errors[] = 'Choose a release year from the list.';
    }
    if ($form['duration'] < 1 || $form['duration'] > 36000) {
        $errors[] = 'Enter the track duration in seconds (1–36,000).';
    }
    if ($form['track_number'] < 1 || $form['track_number'] > 999) {
        $errors[] = 'Track number must be between 1 and 999.';
    }
    $dateCheck = DateTime::createFromFormat('Y-m-d', $form['date_added']);
    if (!$dateCheck || $dateCheck->format('Y-m-d') !== $form['date_added']) {
        $errors[] = 'Enter a valid release date.';
    }
    if (!in_array($form['status'], ['published', 'draft'], true)) {
        $errors[] = 'Choose a valid publishing status.';
    }
    if (mb_strlen($form['description']) > 4000) {
        $errors[] = 'Keep the description under 4,000 characters.';
    }
    if ($form['trending_rank'] !== '') {
        if (!ctype_digit($form['trending_rank']) || (int) $form['trending_rank'] < 1 || (int) $form['trending_rank'] > 999) {
            $errors[] = 'Trending rank must be a number from 1 to 999, or left empty.';
        }
    }
    if ($form['category_id'] > 0 && !in_array($form['category_id'], array_map('intval', array_column($categories, 'id')), true)) {
        $errors[] = 'Choose a valid music category.';
    }

    $audioUpload = admin_optional_upload('audio', 'audio', 'library', (int) $admin['id'], $errors);
    $coverUpload = admin_optional_upload('cover', 'image', 'covers', (int) $admin['id'], $errors);
    if ($audioUpload !== null) {
        $form['audio'] = $audioUpload['file_name'];
    }
    if ($coverUpload !== null) {
        $form['cover'] = $coverUpload['path'];
    }
    if ($form['audio'] === '') {
        $errors[] = 'Upload an audio file (MP3, WAV, OGG or M4A).';
    }

    if (!$errors) {
        $trendingRank = $form['trending_rank'] === '' ? null : (int) $form['trending_rank'];
        $categoryId = $form['category_id'] > 0 ? $form['category_id'] : null;
        $coverValue = $form['cover'] !== '' ? $form['cover'] : null;
        try {
            if ($song) {
                $sql = 'UPDATE songs SET album_id = ?, artist_id = ?, title = ?, duration = ?, release_year = ?, genre = ?, language = ?, description = ?, cover = ?, category_id = ?, is_trending = ?, is_new = ?, trending_rank = ?, track_number = ?, date_added = ?, audio = ?, status = ? WHERE id = ?';
                $pdo->prepare($sql)->execute([
                    $form['album_id'], $form['artist_id'], $form['title'], $form['duration'], $form['release_year'],
                    $form['genre'], $form['language'], $form['description'] !== '' ? $form['description'] : null, $coverValue,
                    $categoryId, $form['is_trending'], $form['is_new'], $trendingRank, $form['track_number'],
                    $form['date_added'], $form['audio'], $form['status'], (int) $song['id'],
                ]);
                adm_flash('success', 'Song “' . $form['title'] . '” was updated.');
            } else {
                $slug = admin_unique_slug($pdo, 'songs', 'slug', $form['title'], 170);
                $sql = 'INSERT INTO songs (album_id, artist_id, title, slug, duration, release_year, genre, language, description, cover, category_id, is_trending, is_new, trending_rank, track_number, date_added, audio, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                $pdo->prepare($sql)->execute([
                    $form['album_id'], $form['artist_id'], $form['title'], $slug, $form['duration'], $form['release_year'],
                    $form['genre'], $form['language'], $form['description'] !== '' ? $form['description'] : null, $coverValue,
                    $categoryId, $form['is_trending'], $form['is_new'], $trendingRank, $form['track_number'],
                    $form['date_added'], $form['audio'], $form['status'],
                ]);
                adm_flash('success', 'Song “' . $form['title'] . '” was added to the library.');
            }
            adm_redirect('music/');
        } catch (PDOException $exception) {
            error_log('[SOUND Admin] Song save failed: ' . $exception->getMessage());
            $errors[] = 'The song could not be saved. Please check the values and try again.';
        }
    }
}

$isEdit = $song !== null;
$adminTitle = $isEdit ? 'Edit Song' : 'Add Song';
$adminPage = 'music';
$adminEyebrow = 'Music Library';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-form-head">
    <a class="adm-back" href="<?= admin_url('music/') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to music library</a>
    <h2><?= $isEdit ? e($song['title']) : 'New song' ?></h2>
</div>

<?php if ($errors): ?>
    <div class="adm-errors" role="alert">
        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
        <div><strong>Please fix the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    </div>
<?php endif; ?>

<form class="adm-form" method="post" action="<?= admin_url('music/form.php') ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($song['id'] ?? 0) ?>">

    <div class="adm-form__layout">
        <div class="adm-form__main">
            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Track details</h2><p class="adm-card__sub">Core information shown on the public song and album pages.</p></div></header>
                <div class="adm-form__body">
                    <div class="adm-field">
                        <label for="title">Song title <span class="adm-req">*</span></label>
                        <input id="title" type="text" name="title" value="<?= e($form['title']) ?>" maxlength="150" required>
                    </div>
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="artist_id">Artist <span class="adm-req">*</span></label>
                            <select id="artist_id" name="artist_id" data-artist-select required>
                                <option value="">Choose an artist</option>
                                <?php foreach ($artists as $artist): ?>
                                    <option value="<?= (int) $artist['id'] ?>" data-artist-id="<?= (int) $artist['id'] ?>"<?= $form['artist_id'] === (int) $artist['id'] ? ' selected' : '' ?>><?= e($artist['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="adm-field">
                            <label for="album_id">Album <span class="adm-req">*</span></label>
                            <select id="album_id" name="album_id" data-album-select required>
                                <option value="">Choose an album</option>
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
                            <label for="duration">Duration (seconds) <span class="adm-req">*</span></label>
                            <input id="duration" type="number" name="duration" value="<?= $form['duration'] > 0 ? $form['duration'] : '' ?>" min="1" max="36000" placeholder="228" required data-duration-input>
                            <small class="adm-hint" data-duration-hint>Shown as <?= e($form['duration'] > 0 ? format_duration($form['duration']) : '0:00') ?></small>
                        </div>
                        <div class="adm-field">
                            <label for="track_number">Track number</label>
                            <input id="track_number" type="number" name="track_number" value="<?= $form['track_number'] ?>" min="1" max="999">
                        </div>
                    </div>
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="date_added">Release date <span class="adm-req">*</span></label>
                            <input id="date_added" type="date" name="date_added" value="<?= e($form['date_added']) ?>" required>
                            <small class="adm-hint">Drives the “Latest Music” order on the homepage.</small>
                        </div>
                        <div class="adm-field">
                            <label for="category_id">Music category</label>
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
                        <textarea id="description" name="description" rows="4" maxlength="4000" placeholder="A short note about this track…"><?= e($form['description']) ?></textarea>
                    </div>
                </div>
            </section>

            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Media</h2><p class="adm-card__sub">Audio plays in the public preview player. Cover art overrides the album cover for this song.</p></div></header>
                <div class="adm-form__body">
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="audio">Audio file <?= $isEdit ? '' : '<span class="adm-req">*</span>' ?></label>
                            <input id="audio" type="file" name="audio" accept=".mp3,.wav,.ogg,.m4a,audio/*" data-audio-input>
                            <small class="adm-hint">MP3, WAV, OGG or M4A · max 40 MB. <?= $isEdit ? 'Leave empty to keep the current file.' : 'Required for a new song.' ?></small>
                            <?php if ($isEdit && $form['audio'] !== ''): ?>
                                <div class="adm-file-current"><i class="bi bi-soundwave" aria-hidden="true"></i><span><?= e($form['audio']) ?></span><a href="<?= e(asset('media/audio/' . rawurlencode($form['audio']))) ?>" target="_blank" rel="noopener">Listen</a></div>
                            <?php endif; ?>
                        </div>
                        <div class="adm-field">
                            <label for="cover">Cover image</label>
                            <input id="cover" type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-image-input>
                            <small class="adm-hint">JPG, PNG or WebP · max 5 MB. <?= $isEdit ? 'Leave empty to keep the current artwork.' : 'Optional. Falls back to the album cover.' ?></small>
                            <div class="adm-preview<?= $form['cover'] !== '' ? '' : ' is-empty' ?>" data-image-preview-wrap>
                                <img src="<?= e($form['cover'] !== '' ? img_url($form['cover']) : asset('img/cover-after-hours.jpg')) ?>" alt="Cover preview" data-image-preview>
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
                        <span><strong>Show NEW badge</strong><small>Marks the song as a fresh release.</small></span>
                    </label>
                    <label class="adm-check">
                        <input type="checkbox" name="is_trending" value="1"<?= $form['is_trending'] ? ' checked' : '' ?> data-trending-toggle>
                        <span><strong>Include in Trending Music</strong><small>Shows the song in the homepage rail.</small></span>
                    </label>
                    <div class="adm-field">
                        <label for="trending_rank">Trending rank</label>
                        <input id="trending_rank" type="number" name="trending_rank" value="<?= e($form['trending_rank']) ?>" min="1" max="999" placeholder="1 = first">
                        <small class="adm-hint">Lower numbers appear first. Only used when trending is on.</small>
                    </div>
                </div>
                <div class="adm-form__actions">
                    <button class="adm-btn adm-btn--primary adm-btn--block" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> <?= $isEdit ? 'Save changes' : 'Create song' ?></button>
                    <a class="adm-btn adm-btn--ghost adm-btn--block" href="<?= admin_url('music/') ?>">Cancel</a>
                </div>
            </section>
        </aside>
    </div>
</form>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
