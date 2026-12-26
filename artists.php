<?php
/**
 * SOUND — Artist roster.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();
$artists = $pdo->query(
    'SELECT ar.*,
        (SELECT COUNT(*) FROM albums al WHERE al.artist_id = ar.id) AS album_count,
        (SELECT COUNT(*) FROM songs s WHERE s.artist_id = ar.id) AS song_count
     FROM artists ar
     ORDER BY ar.featured DESC, ar.sort_order ASC, ar.name ASC'
)->fetchAll();

$totalArtists = count($artists);
$totalReleases = (int) $pdo->query('SELECT COUNT(*) FROM albums')->fetchColumn();

$pageTitle = 'Artists — SOUND';
$pageDescription = 'Meet the artists on SOUND: the songwriters, producers and bands behind the catalogue.';
$activePage = 'artists';
$headerSolid = true;

include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li aria-current="page">Artists</li>
            </ol>
        </nav>
        <div class="page-head__inner">
            <div class="page-head__main">
                <p class="eyebrow"><span class="eyebrow__num">01</span> The roster</p>
                <h1 class="page-head__title">Artists</h1>
                <p class="page-head__lead">The people behind the sound. Songwriters, producers and bands who make records worth sitting with, from London to Melbourne and everywhere in between.</p>
            </div>
            <div class="page-head__meta">
                <span class="page-head__stat"><?= $totalArtists ?></span>
                <span class="page-head__stat-label">Artists · <?= $totalReleases ?> releases</span>
            </div>
        </div>
    </div>
</section>

<section class="page-section">
    <div class="container sound-container">
        <?php if ($artists): ?>
            <div class="artist-grid artist-grid--4">
                <?php foreach ($artists as $artist): ?>
                    <?php render_artist_card($artist); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-people" aria-hidden="true"></i>
                <h2>The roster is being assembled.</h2>
                <p>New artists are added to SOUND every week. Check the music catalogue in the meantime.</p>
                <div class="empty-state__actions">
                    <a class="btn btn-sound-primary" href="<?= url('music.php') ?>">Browse music</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
