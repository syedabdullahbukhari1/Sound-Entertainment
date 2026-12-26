<?php
/**
 * SOUND — Artist profile.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();
$slug = trim((string) ($_GET['slug'] ?? ''));

$artist = null;
if ($slug !== '') {
    $stmt = $pdo->prepare('SELECT * FROM artists WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $artist = $stmt->fetch();
}

if (!$artist) {
    http_response_code(404);
    render_not_found('We could not find that artist.', 'The artist profile you were looking for is not in the SOUND roster. Browse all artists to find someone new.');
}

$stmt = $pdo->prepare(
    'SELECT al.*, ar.name AS artist_name, ar.slug AS artist_slug
     FROM albums al
     JOIN artists ar ON ar.id = al.artist_id
     WHERE al.artist_id = ?
     ORDER BY al.release_year DESC, al.id ASC'
);
$stmt->execute([(int) $artist['id']]);
$albums = $stmt->fetchAll();

$stmt = $pdo->prepare(
    song_select_sql() . ' WHERE s.artist_id = ? AND s.status = \'published\' ORDER BY s.is_trending DESC, s.trending_rank ASC, s.release_year DESC, s.track_number ASC, s.id ASC'
);
$stmt->execute([(int) $artist['id']]);
$songs = $stmt->fetchAll();

$stmt = $pdo->prepare(video_select_sql() . ' WHERE v.artist_id = ? AND v.status = \'published\' ORDER BY v.date_added DESC, v.id DESC');
$stmt->execute([(int) $artist['id']]);
$videos = $stmt->fetchAll();

$topSong = $songs[0] ?? null;

$pageTitle = $artist['name'] . ' — SOUND';
$pageDescription = excerpt($artist['bio'], 155);
$activePage = 'artists';
$headerSolid = true;

include __DIR__ . '/includes/header.php';
?>
<section class="profile-hero">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li><a href="<?= url('artists.php') ?>">Artists</a></li>
                <li aria-current="page"><?= e($artist['name']) ?></li>
            </ol>
        </nav>

        <div class="profile-hero__grid">
            <div class="profile-hero__portrait reveal">
                <img src="<?= e(img_url($artist['image'])) ?>" alt="Portrait of <?= e($artist['name']) ?>" width="720" height="900">
            </div>

            <div class="profile-hero__content reveal">
                <p class="eyebrow">Artist <span aria-hidden="true">·</span> <?= e($artist['role']) ?></p>
                <h1 class="profile-hero__name"><?= e($artist['name']) ?></h1>
                <p class="profile-hero__origin"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= e($artist['origin']) ?></p>
                <p class="profile-hero__bio"><?= e($artist['bio']) ?></p>

                <dl class="profile-stats">
                    <div><dt>Releases</dt><dd><?= count($albums) ?></dd></div>
                    <div><dt>Tracks</dt><dd><?= count($songs) ?></dd></div>
                    <div><dt>Videos</dt><dd><?= count($videos) ?></dd></div>
                </dl>

                <div class="profile-hero__actions">
                    <?php if ($topSong): ?>
                        <button class="btn btn-sound-primary js-play-song" type="button" data-song="<?= e(song_payload($topSong)) ?>">
                            <i class="bi bi-play-fill" aria-hidden="true"></i> Play top track
                        </button>
                    <?php endif; ?>
                    <a class="btn btn-sound-ghost" href="#discography">Explore releases <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="page-section" id="discography">
    <div class="container sound-container">
        <?php if ($albums): ?>
            <div class="discography-block">
                <div class="subsection-head">
                    <h2 class="subsection-title">Releases</h2>
                    <p><?= count($albums) ?> <?= count($albums) === 1 ? 'album' : 'albums' ?> by <?= e($artist['name']) ?></p>
                </div>
                <div class="album-grid">
                    <?php foreach ($albums as $album): ?>
                        <?php render_album_card($album); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($songs): ?>
            <div class="discography-block">
                <div class="subsection-head">
                    <h2 class="subsection-title">Tracks</h2>
                    <p><?= count($songs) ?> <?= count($songs) === 1 ? 'track' : 'tracks' ?> on SOUND</p>
                </div>
                <ol class="track-list">
                    <?php foreach ($songs as $i => $song): ?>
                        <?php render_track_row($song, $i + 1, true); ?>
                    <?php endforeach; ?>
                </ol>
            </div>
        <?php endif; ?>

        <?php if ($videos): ?>
            <div class="discography-block">
                <div class="subsection-head">
                    <h2 class="subsection-title">Videos</h2>
                    <p><?= count($videos) ?> <?= count($videos) === 1 ? 'film' : 'films' ?> featuring <?= e($artist['name']) ?></p>
                </div>
                <div class="video-grid artist-video-grid">
                    <?php foreach ($videos as $video): ?>
                        <?php render_video_card($video, 'h3'); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!$albums && !$songs && !$videos): ?>
            <div class="empty-state">
                <i class="bi bi-vinyl" aria-hidden="true"></i>
                <h2>No releases from <?= e($artist['name']) ?> yet.</h2>
                <p>This artist is working on something new. Explore the rest of the SOUND roster in the meantime.</p>
                <div class="empty-state__actions">
                    <a class="btn btn-sound-primary" href="<?= url('artists.php') ?>">All artists</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
