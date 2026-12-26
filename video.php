<?php
/**
 * SOUND — Video detail page.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();
$slug = trim((string) ($_GET['slug'] ?? ''));

$video = null;
if ($slug !== '') {
    $stmt = $pdo->prepare(video_select_sql() . ' WHERE v.slug = ? AND v.status = \'published\' LIMIT 1');
    $stmt->execute([$slug]);
    $video = $stmt->fetch();
}

if (!$video) {
    http_response_code(404);
    render_not_found('We could not find that film.', 'The video you were looking for is not in the SOUND catalogue. Browse all videos to keep watching.');
}

$stmt = $pdo->prepare(video_select_sql() . ' WHERE v.id <> ? AND v.status = \'published\' ORDER BY v.date_added DESC, v.id DESC LIMIT 4');
$stmt->execute([(int) $video['id']]);
$moreVideos = $stmt->fetchAll();

require_once __DIR__ . '/includes/content-feedback.php';
$feedback = content_feedback($pdo, 'video', (int) $video['id'], 'video.php?slug=' . rawurlencode((string) $video['slug']));

$artistUrl = url('artist.php?slug=' . rawurlencode($video['artist_slug']));
$videoUrl = url('video.php?slug=' . rawurlencode($video['slug']));

$pageTitle = $video['title'] . ' — ' . $video['artist_name'] . ' — SOUND';
$pageDescription = excerpt($video['description'], 155);
$activePage = 'videos';
$headerSolid = true;

include __DIR__ . '/includes/header.php';
?>
<section class="video-detail-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li><a href="<?= url('videos.php') ?>">Videos</a></li>
                <li aria-current="page"><?= e($video['title']) ?></li>
            </ol>
        </nav>

        <div class="video-detail__title-row">
            <div>
                <p class="eyebrow"><?= e($video['genre']) ?> <span aria-hidden="true">·</span> <?= (int) $video['release_year'] ?></p>
                <h1 class="video-detail__title"><?= e($video['title']) ?></h1>
                <p class="video-detail__artist"><a href="<?= $artistUrl ?>"><?= e($video['artist_name']) ?></a></p>
            </div>
            <div class="video-detail__meta">
                <strong><?= e(format_duration((int) $video['duration'])) ?></strong>
                Full video <span aria-hidden="true">·</span> <?= (int) $video['release_year'] ?><br>
                Directed by <?= e($video['director']) ?>
            </div>
        </div>

        <div class="video-detail__stage reveal">
            <img src="<?= e(img_url($video['thumbnail'])) ?>" alt="Film still from <?= e($video['title']) ?> by <?= e($video['artist_name']) ?>" width="1600" height="900">
            <span class="video-detail__shade" aria-hidden="true"></span>
            <button class="video-feature__play js-play-video" type="button" data-video="<?= e(video_payload($video)) ?>" aria-label="Play preview of <?= e($video['title']) ?> by <?= e($video['artist_name']) ?>">
                <i class="bi bi-play-fill" aria-hidden="true"></i>
                <span>Play preview</span>
            </button>
            <div class="video-detail__caption" aria-hidden="true">
                <span><?= e($video['title']) ?> — <?= e($video['artist_name']) ?></span>
                <span>Short preview</span>
            </div>
        </div>

        <div class="video-detail__info">
            <p class="video-detail__desc"><?= e($video['description']) ?></p>
            <dl class="meta-grid meta-grid--inline">
                <div><dt>Artist</dt><dd><a href="<?= $artistUrl ?>"><?= e($video['artist_name']) ?></a></dd></div>
                <div><dt>Director</dt><dd><?= e($video['director']) ?></dd></div>
                <div><dt>Release year</dt><dd><?= (int) $video['release_year'] ?></dd></div>
                <div><dt>Duration</dt><dd><?= e(format_duration((int) $video['duration'])) ?></dd></div>
                <div><dt>Genre</dt><dd><?= e($video['genre']) ?></dd></div>
                <div><dt>Added to SOUND</dt><dd><?= e(format_date($video['date_added'])) ?></dd></div>
            </dl>
        </div>
    </div>
</section>

<section class="page-section page-section--feedback">
    <div class="container sound-container">
        <?php render_content_feedback($feedback, 'video'); ?>
    </div>
</section>

<?php if ($moreVideos): ?>
    <section class="page-section">
        <div class="container sound-container">
            <div class="subsection-head">
                <h2 class="subsection-title">More videos</h2>
                <p><?= count($moreVideos) ?> more from the SOUND roster</p>
                <a class="text-link" href="<?= url('videos.php') ?>">All videos <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="video-grid">
                <?php foreach ($moreVideos as $more): ?>
                    <?php render_video_card($more, 'h3'); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
