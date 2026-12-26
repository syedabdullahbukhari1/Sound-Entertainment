<?php
/**
 * SOUND — Song detail page.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);

$song = null;
if ($id > 0) {
    $stmt = $pdo->prepare(song_select_sql() . ' WHERE s.id = ? AND s.status = \'published\' LIMIT 1');
    $stmt->execute([$id]);
    $song = $stmt->fetch();
}

if (!$song) {
    http_response_code(404);
    render_not_found('We could not find that track.', 'The song you were looking for is not in the SOUND catalogue. Browse all music to find something new.');
}

$stmt = $pdo->prepare(
    song_select_sql() . ' WHERE s.id <> ? AND s.status = \'published\'
     ORDER BY (s.genre = ?) DESC, (s.language = ?) DESC, s.is_trending DESC, s.date_added DESC, s.id ASC
     LIMIT 4'
);
$stmt->execute([(int) $song['id'], $song['genre'], $song['language']]);
$moreSongs = $stmt->fetchAll();

require_once __DIR__ . '/includes/content-feedback.php';
$feedback = content_feedback($pdo, 'song', (int) $song['id'], 'song.php?id=' . (int) $song['id']);

$artistUrl = url('artist.php?slug=' . rawurlencode($song['artist_slug']));
$albumUrl = url('album.php?slug=' . rawurlencode($song['album_slug']));
$genreUrl = url('browse.php?type=genres&value=' . rawurlencode($song['genre']));
$languageUrl = url('browse.php?type=languages&value=' . rawurlencode($song['language']));
$yearUrl = url('browse.php?type=years&value=' . rawurlencode((string) $song['release_year']));

$pageTitle = $song['title'] . ' — ' . $song['artist_name'] . ' — SOUND';
$pageDescription = excerpt($song['album_description'] ?? '', 155);
$activePage = 'music';
$headerSolid = true;

include __DIR__ . '/includes/header.php';
?>
<section class="detail-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li><a href="<?= url('music.php') ?>">Music</a></li>
                <li aria-current="page"><?= e($song['title']) ?></li>
            </ol>
        </nav>

        <div class="release-detail">
            <div class="release-detail__cover reveal">
                <img src="<?= e(img_url($song['cover'])) ?>" alt="Cover art for <?= e($song['title']) ?> by <?= e($song['artist_name']) ?>" width="900" height="900">
            </div>

            <div class="release-detail__content reveal">
                <p class="eyebrow">Track <span aria-hidden="true">·</span> <?= e($song['album_title']) ?></p>
                <h1 class="release-detail__title"><?= e($song['title']) ?></h1>
                <p class="release-detail__artist">
                    <a href="<?= $artistUrl ?>"><?= e($song['artist_name']) ?></a>
                    <span aria-hidden="true">·</span> <?= (int) $song['release_year'] ?>
                </p>
                <p class="release-detail__desc"><?= e($song['album_description'] ?? '') ?></p>

                <div class="release-detail__actions">
                    <button class="btn btn-sound-primary js-play-song" type="button" data-song="<?= e(song_payload($song)) ?>">
                        <i class="bi bi-play-fill" aria-hidden="true"></i> Play preview
                    </button>
                    <a class="btn btn-sound-ghost" href="<?= $albumUrl ?>">View album <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>

                <dl class="meta-grid">
                    <div><dt>Album</dt><dd><a href="<?= $albumUrl ?>"><?= e($song['album_title']) ?></a></dd></div>
                    <div><dt>Released</dt><dd><a href="<?= e($yearUrl) ?>"><?= (int) $song['release_year'] ?></a></dd></div>
                    <div><dt>Genre</dt><dd><a href="<?= e($genreUrl) ?>"><?= e($song['genre']) ?></a></dd></div>
                    <div><dt>Language</dt><dd><a href="<?= e($languageUrl) ?>"><?= e($song['language']) ?></a></dd></div>
                    <div><dt>Duration</dt><dd><?= e(format_duration((int) $song['duration'])) ?></dd></div>
                    <div><dt>Track</dt><dd>No. <?= (int) $song['track_number'] ?></dd></div>
                </dl>
            </div>
        </div>
    </div>
</section>

<section class="page-section page-section--feedback">
    <div class="container sound-container">
        <?php render_content_feedback($feedback, 'track'); ?>
    </div>
</section>

<section class="page-section">
    <div class="container sound-container">
        <?php if ($moreSongs): ?>
            <div class="subsection-head">
                <h2 class="subsection-title">More to hear</h2>
                <p>Selected for you</p>
            </div>
            <div class="song-grid">
                <?php foreach ($moreSongs as $more): ?>
                    <?php render_song_card($more, null, true); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="subsection-head">
                <h2 class="subsection-title">Keep exploring</h2>
                <p>From the SOUND catalogue</p>
            </div>
            <div class="empty-state">
                <i class="bi bi-vinyl" aria-hidden="true"></i>
                <h2>This track stands on its own.</h2>
                <p>Browse the full catalogue for more songs, artists and films.</p>
                <div class="empty-state__actions">
                    <a class="btn btn-sound-primary" href="<?= url('music.php') ?>">All music</a>
                    <a class="btn btn-sound-ghost" href="<?= $albumUrl ?>">View album</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
