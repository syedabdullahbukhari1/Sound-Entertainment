<?php
/**
 * SOUND — Homepage.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();

/* Featured release for the hero. The admin-selected title track wins;
   otherwise the featured/newest album supplies the first song. */
$featuredSong = false;
$featuredAlbum = false;
$featuredSongId = (int) setting('homepage_featured_song_id', '0');

if ($featuredSongId > 0) {
    $stmt = $pdo->prepare(song_select_sql() . ' WHERE s.id = ? AND s.status = \'published\' LIMIT 1');
    $stmt->execute([$featuredSongId]);
    $featuredSong = $stmt->fetch();
    if ($featuredSong) {
        $stmt = $pdo->prepare(
            'SELECT al.*, ar.name AS artist_name, ar.slug AS artist_slug
             FROM albums al JOIN artists ar ON ar.id = al.artist_id
             WHERE al.id = ? LIMIT 1'
        );
        $stmt->execute([(int) $featuredSong['album_id']]);
        $featuredAlbum = $stmt->fetch();
    }
}

if (!$featuredAlbum) {
    $featuredAlbum = $pdo->query(
        'SELECT al.*, ar.name AS artist_name, ar.slug AS artist_slug
         FROM albums al
         JOIN artists ar ON ar.id = al.artist_id
         WHERE al.featured = 1
         ORDER BY al.release_year DESC, al.id ASC
         LIMIT 1'
    )->fetch();
}

if (!$featuredAlbum) {
    $featuredAlbum = $pdo->query(
        'SELECT al.*, ar.name AS artist_name, ar.slug AS artist_slug
         FROM albums al
         JOIN artists ar ON ar.id = al.artist_id
         ORDER BY al.release_year DESC, al.id ASC
         LIMIT 1'
    )->fetch();
}

if (!$featuredSong && $featuredAlbum) {
    $stmt = $pdo->prepare(song_select_sql() . ' WHERE s.album_id = ? AND s.status = \'published\' ORDER BY s.track_number ASC, s.id ASC LIMIT 1');
    $stmt->execute([(int) $featuredAlbum['id']]);
    $featuredSong = $stmt->fetch();
}

$trending = $pdo->query(
    song_select_sql() . ' WHERE s.is_trending = 1 AND s.status = \'published\' ORDER BY s.trending_rank ASC, s.id ASC LIMIT 8'
)->fetchAll();

$latest = $pdo->query(
    song_select_sql() . ' WHERE s.status = \'published\' ORDER BY s.date_added DESC, s.id DESC LIMIT 5'
)->fetchAll();

$videos = $pdo->query(
    video_select_sql() . ' WHERE v.status = \'published\' ORDER BY v.date_added DESC, v.id DESC LIMIT 5'
)->fetchAll();

/* Pull the admin-selected hero video to the front, even if it is older. */
$featuredVideoId = (int) setting('homepage_featured_video_id', '0');
if ($featuredVideoId > 0) {
    $chosen = null;
    foreach ($videos as $index => $video) {
        if ((int) $video['id'] === $featuredVideoId) {
            $chosen = $video;
            array_splice($videos, $index, 1);
            break;
        }
    }
    if (!$chosen) {
        $stmt = $pdo->prepare(video_select_sql() . ' WHERE v.id = ? AND v.status = \'published\' LIMIT 1');
        $stmt->execute([$featuredVideoId]);
        $chosen = $stmt->fetch() ?: null;
    }
    if ($chosen) {
        array_unshift($videos, $chosen);
        $videos = array_slice($videos, 0, 5);
    }
}

$featuredArtists = $pdo->query(
    'SELECT * FROM artists WHERE featured = 1 ORDER BY sort_order ASC, id ASC LIMIT 6'
)->fetchAll();

$counts = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM artists) AS artists,
        (SELECT COUNT(*) FROM albums) AS albums,
        (SELECT COUNT(DISTINCT genre) FROM albums) AS genres,
        (SELECT COUNT(DISTINCT language) FROM albums) AS languages,
        (SELECT COUNT(DISTINCT release_year) FROM albums) AS years,
        (SELECT COUNT(*) FROM songs) AS songs'
)->fetch();

$leadVideo = $videos ? array_shift($videos) : null;

$categories = [
    ['num' => '01', 'name' => 'Artists',       'meta' => $counts['artists'] . ' profiles',  'href' => url('artists.php'),                 'icon' => 'bi-people'],
    ['num' => '02', 'name' => 'Albums',        'meta' => $counts['albums'] . ' releases',   'href' => url('albums.php'),                  'icon' => 'bi-vinyl'],
    ['num' => '03', 'name' => 'Genres',        'meta' => $counts['genres'] . ' sounds',     'href' => url('browse.php?type=genres'),      'icon' => 'bi-soundwave'],
    ['num' => '04', 'name' => 'Languages',     'meta' => $counts['languages'] . ' languages', 'href' => url('browse.php?type=languages'), 'icon' => 'bi-translate'],
    ['num' => '05', 'name' => 'Release Years', 'meta' => $counts['years'] . ' years',       'href' => url('browse.php?type=years'),       'icon' => 'bi-calendar3'],
];

$pageTitle = setting('site_name', 'SOUND') . ' — Your world. Your sound.';
$pageDescription = setting('homepage_description', 'SOUND is a curated home for music and film. Explore new releases, trending songs, cinematic videos and the artists behind them.');
$activePage = 'home';
$headerSolid = false;
$bodyClass = 'home';

include __DIR__ . '/includes/header.php';
?>

<!-- ============================================================
     HERO
============================================================ -->
<section class="hero" aria-labelledby="hero-title">
    <div class="hero__bg" aria-hidden="true">
        <img src="<?= asset('img/hero-bg.jpg') ?>" alt="" width="1392" height="752" fetchpriority="high" decoding="async">
    </div>
    <div class="hero__scrim" aria-hidden="true"></div>

    <div class="container sound-container hero__inner">
        <div class="hero__copy">
            <p class="hero__kicker" data-hero-anim style="--d:.05s">
                <span class="hero__kicker-main"><span class="live-dot" aria-hidden="true"></span> New Releases</span>
                <span class="hero__kicker-rule" aria-hidden="true"></span>
                <span class="hero__kicker-issue">Issue 04 / 2026</span>
            </p>

            <h1 class="hero__title" id="hero-title">
                <span class="hero__line" data-hero-anim style="--d:.14s">YOUR WORLD.</span>
                <span class="hero__line hero__line--italic" data-hero-anim style="--d:.24s">YOUR SOUND.</span>
            </h1>

            <p class="hero__tagline" data-hero-anim style="--d:.36s"><?= e(setting('site_tagline', 'Discover Music. Experience Movies.')) ?></p>

            <p class="hero__desc" data-hero-anim style="--d:.44s">
                <?= e(setting('homepage_description', 'Explore the latest songs, iconic artists and unforgettable music videos. Everything you love, all in one place.')) ?>
            </p>

            <div class="hero__actions" data-hero-anim style="--d:.54s">
                <a class="btn btn-sound-primary btn-lg-sound" href="<?= url('music.php') ?>">
                    Explore Music <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
                <a class="btn btn-sound-outline btn-lg-sound" href="<?= url('videos.php') ?>">
                    <span class="btn-play-dot" aria-hidden="true"><i class="bi bi-play-fill"></i></span>
                    Watch Videos
                </a>
            </div>

            <p class="hero__note" data-hero-anim style="--d:.62s">
                <span><?= (int) $counts['artists'] ?> artists</span>
                <span aria-hidden="true">/</span>
                <span><?= (int) $counts['albums'] ?> releases</span>
                <span aria-hidden="true">/</span>
                <span><?= (int) $counts['songs'] ?> tracks</span>
            </p>
        </div>

        <?php if ($featuredAlbum && $featuredSong): ?>
            <aside class="hero-feature" aria-label="Featured release" data-hero-anim style="--d:.46s">
                <div class="hero-feature__head">
                    <span>Featured Release</span>
                    <span>01 / <?= (int) $featuredAlbum['release_year'] ?></span>
                </div>

                <a class="hero-feature__cover" href="<?= url('album.php?slug=' . rawurlencode($featuredAlbum['slug'])) ?>">
                    <img src="<?= e(img_url($featuredAlbum['cover'])) ?>" alt="Album artwork for <?= e($featuredAlbum['title']) ?> by <?= e($featuredAlbum['artist_name']) ?>" width="600" height="600">
                </a>

                <div class="hero-feature__body">
                    <div class="hero-feature__text">
                        <p class="hero-feature__kicker">New album <span aria-hidden="true">·</span> Out now</p>
                        <h2><a href="<?= url('album.php?slug=' . rawurlencode($featuredAlbum['slug'])) ?>"><?= e($featuredAlbum['title']) ?></a></h2>
                        <p class="hero-feature__artist"><a href="<?= url('artist.php?slug=' . rawurlencode($featuredAlbum['artist_slug'])) ?>"><?= e($featuredAlbum['artist_name']) ?></a></p>
                    </div>
                    <button class="hero-feature__play js-play-song" type="button" data-song="<?= e(song_payload($featuredSong)) ?>" aria-label="Play <?= e($featuredSong['title']) ?> by <?= e($featuredSong['artist_name']) ?>">
                        <i class="bi bi-play-fill" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="hero-feature__foot">
                    <button class="hero-feature__listen js-play-song" type="button" data-song="<?= e(song_payload($featuredSong)) ?>">
                        <i class="bi bi-play-fill" aria-hidden="true"></i>
                        <span>Play title track</span>
                    </button>
                    <a class="hero-feature__link" href="<?= url('album.php?slug=' . rawurlencode($featuredAlbum['slug'])) ?>">
                        View album <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>
                </div>
            </aside>
        <?php endif; ?>
    </div>
</section>

<!-- ============================================================
     01 — TRENDING MUSIC
============================================================ -->
<section class="section section--trending" id="trending" aria-labelledby="trending-title">
    <div class="container sound-container">
        <header class="section-head reveal">
            <div class="section-head__lead">
                <p class="eyebrow"><span class="eyebrow__num">01</span> Trending now</p>
                <h2 class="section-title" id="trending-title">Trending <em>Music</em></h2>
            </div>
            <div class="section-head__aside">
                <p class="section-head__copy">The songs getting the most repeats this week, picked by our editors and listeners.</p>
                <div class="section-head__tools">
                    <a class="text-link" href="<?= url('music.php') ?>">All music <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    <div class="rail-controls" aria-label="Trending music controls">
                        <button class="rail-btn" type="button" data-rail-prev="trendingRail" aria-label="Scroll trending music left"><i class="bi bi-arrow-left" aria-hidden="true"></i></button>
                        <button class="rail-btn" type="button" data-rail-next="trendingRail" aria-label="Scroll trending music right"><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                    </div>
                </div>
            </div>
        </header>

        <div class="h-rail reveal" id="trendingRail" data-rail tabindex="0" role="region" aria-label="Trending music carousel">
            <div class="h-rail__track">
                <?php foreach ($trending as $song): ?>
                    <?php render_song_card($song); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     02 — LATEST MUSIC
============================================================ -->
<section class="section section--latest" aria-labelledby="latest-title">
    <div class="container sound-container">
        <header class="section-head reveal">
            <div class="section-head__lead">
                <p class="eyebrow"><span class="eyebrow__num">02</span> Fresh this week</p>
                <h2 class="section-title" id="latest-title">Latest <em>Music</em></h2>
            </div>
            <div class="section-head__aside">
                <p class="section-head__copy">Five recent additions to the catalogue. Press play and let the week soundtrack itself.</p>
                <div class="section-head__tools">
                    <a class="text-link" href="<?= url('music.php') ?>">Full catalogue <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>
        </header>

        <div class="latest-layout">
            <aside class="latest-note reveal" aria-label="About this list">
                <span class="latest-note__count" aria-hidden="true">05</span>
                <p class="eyebrow">Recently added</p>
                <h3 class="latest-note__title">The latest five,<br><em>ready when you are.</em></h3>
                <p class="latest-note__copy">New singles, slow burners and quiet discoveries. We add fresh tracks every Friday.</p>
                <a class="text-link" href="<?= url('browse.php?type=years') ?>">Browse by year <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </aside>

            <ol class="track-list reveal">
                <?php foreach ($latest as $i => $song): ?>
                    <?php render_track_row($song, $i + 1, true); ?>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>
</section>

<!-- ============================================================
     03 — FEATURED VIDEOS
============================================================ -->
<section class="section section--videos" aria-labelledby="videos-title">
    <div class="container sound-container">
        <header class="section-head reveal">
            <div class="section-head__lead">
                <p class="eyebrow"><span class="eyebrow__num">03</span> In motion</p>
                <h2 class="section-title" id="videos-title">Featured <em>Videos</em></h2>
            </div>
            <div class="section-head__aside">
                <p class="section-head__copy">The latest visual releases from the SOUND roster. Shot on film, cut to the beat.</p>
                <div class="section-head__tools">
                    <a class="text-link" href="<?= url('videos.php') ?>">All videos <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>
        </header>

        <?php if ($leadVideo): ?>
            <?php $leadPayload = e(video_payload($leadVideo)); ?>
            <article class="video-feature reveal">
                <div class="video-feature__media">
                    <a class="video-feature__poster" href="<?= url('video.php?slug=' . rawurlencode($leadVideo['slug'])) ?>" tabindex="-1" aria-hidden="true">
                        <img src="<?= e(img_url($leadVideo['thumbnail'])) ?>" alt="" width="1600" height="900" loading="lazy">
                    </a>
                    <span class="video-feature__shade" aria-hidden="true"></span>

                    <button class="video-feature__play js-play-video" type="button" data-video="<?= $leadPayload ?>" aria-label="Play preview of <?= e($leadVideo['title']) ?> by <?= e($leadVideo['artist_name']) ?>">
                        <i class="bi bi-play-fill" aria-hidden="true"></i>
                        <span>Play preview</span>
                    </button>

                    <div class="video-feature__content">
                        <p class="video-feature__kicker"><span class="tag-solid">Latest video</span> <?= e($leadVideo['artist_name']) ?></p>
                        <h3><a href="<?= url('video.php?slug=' . rawurlencode($leadVideo['slug'])) ?>"><?= e($leadVideo['title']) ?></a></h3>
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
            <div class="video-grid reveal">
                <?php foreach ($videos as $video): ?>
                    <?php render_video_card($video, 'h3'); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ============================================================
     04 — BROWSE BY CATEGORY
============================================================ -->
<section class="section section--browse" aria-labelledby="browse-title">
    <div class="container sound-container">
        <header class="section-head reveal">
            <div class="section-head__lead">
                <p class="eyebrow"><span class="eyebrow__num">04</span> Find your way in</p>
                <h2 class="section-title" id="browse-title">Browse by <em>Category</em></h2>
            </div>
            <div class="section-head__aside">
                <p class="section-head__copy">Follow a name, a sound, a language or a year. Every route leads somewhere worth hearing.</p>
            </div>
        </header>

        <div class="category-grid reveal">
            <?php foreach ($categories as $category): ?>
                <a class="category-tile" href="<?= e($category['href']) ?>">
                    <span class="category-tile__num"><?= e($category['num']) ?></span>
                    <span class="category-tile__icon" aria-hidden="true"><i class="bi <?= e($category['icon']) ?>"></i></span>
                    <span class="category-tile__body">
                        <span class="category-tile__name"><?= e($category['name']) ?></span>
                        <span class="category-tile__meta"><?= e($category['meta']) ?></span>
                    </span>
                    <span class="category-tile__arrow" aria-hidden="true"><i class="bi bi-arrow-up-right"></i></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============================================================
     05 — FEATURED ARTISTS
============================================================ -->
<section class="section section--artists" aria-labelledby="artists-title">
    <div class="container sound-container">
        <header class="section-head reveal">
            <div class="section-head__lead">
                <p class="eyebrow"><span class="eyebrow__num">05</span> Behind the sound</p>
                <h2 class="section-title" id="artists-title">Featured <em>Artists</em></h2>
            </div>
            <div class="section-head__aside">
                <p class="section-head__copy">Six artists shaping the sound of now, from late-night pop to patient electronics.</p>
                <div class="section-head__tools">
                    <a class="text-link" href="<?= url('artists.php') ?>">All artists <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>
        </header>

        <div class="artist-grid reveal">
            <?php foreach ($featuredArtists as $artist): ?>
                <?php render_artist_card($artist); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
