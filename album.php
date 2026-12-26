<?php
/**
 * SOUND — Album detail and tracklist.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();
$slug = trim((string) ($_GET['slug'] ?? ''));

$album = null;
if ($slug !== '') {
    $stmt = $pdo->prepare(
        'SELECT al.*, ar.name AS artist_name, ar.slug AS artist_slug
         FROM albums al
         JOIN artists ar ON ar.id = al.artist_id
         WHERE al.slug = ? LIMIT 1'
    );
    $stmt->execute([$slug]);
    $album = $stmt->fetch();
}

if (!$album) {
    http_response_code(404);
    render_not_found('We could not find that release.', 'The album or record you were looking for is not in the SOUND catalogue. Browse all albums to keep exploring.');
}

$stmt = $pdo->prepare(song_select_sql() . ' WHERE s.album_id = ? AND s.status = \'published\' ORDER BY s.track_number ASC, s.id ASC');
$stmt->execute([(int) $album['id']]);
$songs = $stmt->fetchAll();

$totalSeconds = 0;
foreach ($songs as $song) {
    $totalSeconds += (int) $song['duration'];
}
$firstSong = $songs[0] ?? null;

$stmt = $pdo->prepare(
    'SELECT al.*, ar.name AS artist_name, ar.slug AS artist_slug
     FROM albums al
     JOIN artists ar ON ar.id = al.artist_id
     WHERE al.id <> ?
     ORDER BY (al.genre = ?) DESC, al.featured DESC, al.release_year DESC, al.id ASC
     LIMIT 4'
);
$stmt->execute([(int) $album['id'], $album['genre']]);
$moreAlbums = $stmt->fetchAll();

$genreUrl = url('browse.php?type=genres&value=' . rawurlencode($album['genre']));
$languageUrl = url('browse.php?type=languages&value=' . rawurlencode($album['language']));
$artistUrl = url('artist.php?slug=' . rawurlencode($album['artist_slug']));

$pageTitle = $album['title'] . ' by ' . $album['artist_name'] . ' — SOUND';
$pageDescription = excerpt($album['description'], 155);
$activePage = 'albums';
$headerSolid = true;

include __DIR__ . '/includes/header.php';
?>
<section class="detail-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li><a href="<?= url('albums.php') ?>">Albums</a></li>
                <li aria-current="page"><?= e($album['title']) ?></li>
            </ol>
        </nav>

        <div class="release-detail">
            <div class="release-detail__cover reveal">
                <img src="<?= e(img_url($album['cover'])) ?>" alt="Album artwork for <?= e($album['title']) ?> by <?= e($album['artist_name']) ?>" width="900" height="900">
            </div>

            <div class="release-detail__content reveal">
                <p class="eyebrow">Album <span aria-hidden="true">·</span> <?= (int) $album['release_year'] ?></p>
                <h1 class="release-detail__title"><?= e($album['title']) ?></h1>
                <p class="release-detail__artist"><a href="<?= $artistUrl ?>"><?= e($album['artist_name']) ?></a></p>
                <p class="release-detail__desc"><?= e($album['description']) ?></p>

                <dl class="meta-grid">
                    <div><dt>Released</dt><dd><?= (int) $album['release_year'] ?></dd></div>
                    <div><dt>Artist</dt><dd><a href="<?= $artistUrl ?>"><?= e($album['artist_name']) ?></a></dd></div>
                    <div><dt>Genre</dt><dd><a href="<?= e($genreUrl) ?>"><?= e($album['genre']) ?></a></dd></div>
                    <div><dt>Language</dt><dd><a href="<?= e($languageUrl) ?>"><?= e($album['language']) ?></a></dd></div>
                    <div><dt>Tracks</dt><dd><?= count($songs) ?></dd></div>
                    <div><dt>Duration</dt><dd><?= e(format_duration($totalSeconds)) ?></dd></div>
                </dl>

                <div class="release-detail__actions">
                    <?php if ($firstSong): ?>
                        <button class="btn btn-sound-primary js-play-song" type="button" data-song="<?= e(song_payload($firstSong)) ?>">
                            <i class="bi bi-play-fill" aria-hidden="true"></i> Play release
                        </button>
                    <?php endif; ?>
                    <a class="btn btn-sound-ghost" href="<?= $artistUrl ?>">About the artist <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="page-section page-section--release">
    <div class="container sound-container">
        <?php if ($songs): ?>
            <div class="subsection-head">
                <h2 class="subsection-title">Tracklist</h2>
                <p><?= count($songs) ?> <?= count($songs) === 1 ? 'track' : 'tracks' ?> · <?= e(format_duration($totalSeconds)) ?></p>
            </div>
            <ol class="track-list">
                <?php foreach ($songs as $i => $song): ?>
                    <?php render_track_row($song, $i + 1, false); ?>
                <?php endforeach; ?>
            </ol>
            <p class="album-footnote"><i class="bi bi-info-circle" aria-hidden="true"></i> Play buttons start a short preview. Queue the whole release from any track.</p>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-vinyl" aria-hidden="true"></i>
                <h2>Tracklist coming soon.</h2>
                <p>This release is being finalised. Explore the artist profile or the wider catalogue in the meantime.</p>
                <div class="empty-state__actions">
                    <a class="btn btn-sound-primary" href="<?= $artistUrl ?>">View artist</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($moreAlbums): ?>
            <div class="more-block">
                <div class="subsection-head">
                    <h2 class="subsection-title">More releases</h2>
                    <p>From the wider SOUND catalogue</p>
                </div>
                <div class="album-grid">
                    <?php foreach ($moreAlbums as $more): ?>
                        <?php render_album_card($more); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
