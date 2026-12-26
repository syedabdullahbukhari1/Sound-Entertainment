<?php
/**
 * SOUND — About Us.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();
$stats = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM artists) AS artists,
        (SELECT COUNT(*) FROM albums) AS albums,
        (SELECT COUNT(*) FROM songs) AS songs,
        (SELECT COUNT(*) FROM videos) AS videos'
)->fetch();

$pageTitle = 'About Us — SOUND';
$pageDescription = 'SOUND is a carefully curated home for music and film. Read the story behind the catalogue and the people who shape it.';
$activePage = '';
$headerSolid = true;

include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li aria-current="page">About Us</li>
            </ol>
        </nav>
        <div class="page-head__inner">
            <div class="page-head__main">
                <p class="eyebrow"><span class="eyebrow__num">Our story</span></p>
                <h1 class="page-head__title">Sound, without <em>the noise.</em></h1>
                <p class="page-head__lead">SOUND is a home for music and film that deserve your attention. One catalogue, curated by people, updated every Friday.</p>
            </div>
        </div>
    </div>
</section>

<div class="about-feature">
    <div class="container sound-container">
        <figure class="about-feature__media reveal">
            <img src="<?= asset('img/editorial-hero-wide.jpg') ?>" alt="Elena Voss recording in a low-lit studio" width="1600" height="900">
        </figure>
    </div>
</div>

<section class="page-section">
    <div class="container sound-container">
        <div class="about-grid">
            <div class="about-story reveal">
                <p class="eyebrow">Why SOUND exists</p>
                <h2>One careful place for the things <em>worth hearing.</em></h2>
                <p>SOUND began with a simple frustration: the best music and film rarely arrive in the same place. A song you love lives on one service, the video on another, and the story behind both somewhere else entirely.</p>
                <p>We built SOUND to be the opposite of endless scrolling. One considered catalogue, with room for a late-night debut and a record you have loved for years. No clutter, no autoplay tricks, no noise.</p>
                <p>Every release is chosen by people who listen all the way through. Every film is picked because it stays with you after the last frame. And every artist has space to tell their story properly.</p>
                <div class="about-story__actions">
                    <a class="btn btn-sound-primary" href="<?= url('music.php') ?>">Explore the catalogue <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    <a class="btn btn-sound-ghost" href="<?= url('contact.php') ?>">Get in touch</a>
                </div>
            </div>

            <aside class="about-values reveal" aria-label="What we value">
                <div class="about-value">
                    <span class="about-value__num">01</span>
                    <div>
                        <h3>Curated by people.</h3>
                        <p>No algorithm decides what matters here. Our editors and a small circle of trusted listeners choose every release on the homepage.</p>
                    </div>
                </div>
                <div class="about-value">
                    <span class="about-value__num">02</span>
                    <div>
                        <h3>Artists come first.</h3>
                        <p>Credits are complete, artwork is treated with care and the artist's name sits beside the work. Always.</p>
                    </div>
                </div>
                <div class="about-value">
                    <span class="about-value__num">03</span>
                    <div>
                        <h3>Quiet by design.</h3>
                        <p>The interface steps back so the music and film can step forward. Dark, calm and built to be read as much as watched.</p>
                    </div>
                </div>
            </aside>
        </div>

        <div class="about-stats reveal" aria-label="SOUND in numbers">
            <div class="about-stat"><strong><?= (int) $stats['artists'] ?></strong><span>Artists on the roster</span></div>
            <div class="about-stat"><strong><?= (int) $stats['albums'] ?></strong><span>Releases in the catalogue</span></div>
            <div class="about-stat"><strong><?= (int) $stats['songs'] ?></strong><span>Tracks to press play on</span></div>
            <div class="about-stat"><strong><?= (int) $stats['videos'] ?></strong><span>Films and music videos</span></div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
