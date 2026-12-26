<?php
/**
 * SOUND — Video catalogue.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();
$videos = $pdo->query(
    video_select_sql() . ' WHERE v.status = \'published\' ORDER BY v.date_added DESC, v.id DESC'
)->fetchAll();

$leadVideo = $videos ? array_shift($videos) : null;
$totalVideos = $leadVideo ? 1 + count($videos) : 0;

$pageTitle = 'Videos — SOUND';
$pageDescription = 'Watch cinematic music videos and short films from the SOUND roster.';
$activePage = 'videos';
$headerSolid = true;

include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li aria-current="page">Videos</li>
            </ol>
        </nav>
        <div class="page-head__inner">
            <div class="page-head__main">
                <p class="eyebrow"><span class="eyebrow__num">04</span> In motion</p>
                <h1 class="page-head__title">Videos</h1>
                <p class="page-head__lead">Music videos and short films from the SOUND roster. Shot on film, cut to the beat and made to be watched with the lights down.</p>
            </div>
            <div class="page-head__meta">
                <span class="page-head__stat"><?= $totalVideos ?></span>
                <span class="page-head__stat-label">Films &amp; videos</span>
            </div>
        </div>
    </div>
</section>

<section class="page-section">
    <div class="container sound-container">
        <?php if ($leadVideo): ?>
            <?php $leadPayload = e(video_payload($leadVideo)); ?>
            <article class="video-feature reveal">
                <div class="video-feature__media">
                    <a class="video-feature__poster" href="<?= url('video.php?slug=' . rawurlencode($leadVideo['slug'])) ?>" tabindex="-1" aria-hidden="true">
                        <img src="<?= e(img_url($leadVideo['thumbnail'])) ?>" alt="" width="1600" height="900" fetchpriority="high">
                    </a>
                    <span class="video-feature__shade" aria-hidden="true"></span>
                    <button class="video-feature__play js-play-video" type="button" data-video="<?= $leadPayload ?>" aria-label="Play preview of <?= e($leadVideo['title']) ?> by <?= e($leadVideo['artist_name']) ?>">
                        <i class="bi bi-play-fill" aria-hidden="true"></i>
                        <span>Play preview</span>
                    </button>
                    <div class="video-feature__content">
                        <p class="video-feature__kicker"><span class="tag-solid">Latest video</span> <?= e($leadVideo['artist_name']) ?></p>
                        <h2><a href="<?= url('video.php?slug=' . rawurlencode($leadVideo['slug'])) ?>"><?= e($leadVideo['title']) ?></a></h2>
                        <p class="video-feature__meta">
                            <?= (int) $leadVideo['release_year'] ?> <span aria-hidden="true">·</span>
                            <?= e(format_duration((int) $leadVideo['duration'])) ?> <span aria-hidden="true">·</span>
                            <?= e($leadVideo['genre']) ?> <span aria-hidden="true">·</span>
                            Directed by <?= e($leadVideo['director']) ?>
                        </p>
                    </div>
                </div>
            </article>
        <?php endif; ?>

        <?php if ($videos): ?>
            <div class="video-grid">
                <?php foreach ($videos as $video): ?>
                    <?php render_video_card($video, 'h3'); ?>
                <?php endforeach; ?>
            </div>
        <?php elseif (!$leadVideo): ?>
            <div class="empty-state">
                <i class="bi bi-camera-video" aria-hidden="true"></i>
                <h2>No videos online yet.</h2>
                <p>New visual releases are added every month. Explore the music catalogue in the meantime.</p>
                <div class="empty-state__actions">
                    <a class="btn btn-sound-primary" href="<?= url('music.php') ?>">Browse music</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
