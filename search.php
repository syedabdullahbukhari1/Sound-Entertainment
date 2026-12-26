<?php
/**
 * SOUND — Full search results across artists, albums, songs and videos.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();
$query = trim((string) ($_GET['q'] ?? ''));
$query = mb_substr(preg_replace('/\s+/', ' ', $query) ?? '', 0, 80);

$artists = [];
$albums = [];
$songs = [];
$videos = [];
$totalResults = 0;
$trending = [];

if ($query !== '') {
    $like = '%' . $query . '%';

    $stmt = $pdo->prepare('SELECT * FROM artists WHERE name LIKE ? OR role LIKE ? OR origin LIKE ? ORDER BY featured DESC, sort_order ASC, name ASC LIMIT 12');
    $stmt->execute([$like, $like, $like]);
    $artists = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        'SELECT al.*, ar.name AS artist_name, ar.slug AS artist_slug
         FROM albums al
         JOIN artists ar ON ar.id = al.artist_id
         WHERE al.title LIKE ? OR al.genre LIKE ? OR al.language LIKE ? OR ar.name LIKE ?
         ORDER BY al.release_year DESC, al.id ASC LIMIT 12'
    );
    $stmt->execute([$like, $like, $like, $like]);
    $albums = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        song_select_sql() . ' WHERE s.status = \'published\' AND (s.title LIKE ? OR s.genre LIKE ? OR s.language LIKE ? OR ar.name LIKE ? OR al.title LIKE ?)
         ORDER BY s.is_trending DESC, s.trending_rank ASC, s.date_added DESC, s.id ASC LIMIT 20'
    );
    $stmt->execute([$like, $like, $like, $like, $like]);
    $songs = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        video_select_sql() . ' WHERE v.status = \'published\' AND (v.title LIKE ? OR v.genre LIKE ? OR v.director LIKE ? OR ar.name LIKE ?)
         ORDER BY v.date_added DESC, v.id DESC LIMIT 10'
    );
    $stmt->execute([$like, $like, $like, $like]);
    $videos = $stmt->fetchAll();

    $totalResults = count($artists) + count($albums) + count($songs) + count($videos);
} else {
    $trending = $pdo->query(song_select_sql() . ' WHERE s.is_trending = 1 AND s.status = \'published\' ORDER BY s.trending_rank ASC, s.id ASC LIMIT 4')->fetchAll();
}

$popular = ['After Hours', 'Elena Voss', 'Static Bloom', 'Low Tide', 'Dream Pop'];
$groups = [
    ['key' => 'artists', 'label' => 'Artists', 'items' => $artists],
    ['key' => 'albums',  'label' => 'Albums',  'items' => $albums],
    ['key' => 'songs',   'label' => 'Songs',   'items' => $songs],
    ['key' => 'videos',  'label' => 'Videos',  'items' => $videos],
];

$pageTitle = $query !== '' ? 'Search: ' . $query . ' — SOUND' : 'Search — SOUND';
$pageDescription = 'Search SOUND for artists, albums, songs and music videos.';
$activePage = '';
$headerSolid = true;

include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li aria-current="page">Search</li>
            </ol>
        </nav>
        <div class="page-head__main">
            <p class="eyebrow"><span class="eyebrow__num">Search</span> The whole catalogue</p>
            <h1 class="page-head__title">Find your <em>next favourite.</em></h1>
            <p class="page-head__lead">One search across artists, albums, songs and films. Type a name, a title, a genre or a mood.</p>
            <form class="search-page-form" action="<?= url('search.php') ?>" method="get" role="search">
                <input type="search" name="q" value="<?= e($query) ?>" placeholder="Try “Elena Voss”, “After Hours” or “Dream Pop”" aria-label="Search SOUND">
                <button class="btn btn-sound-primary" type="submit">Search <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>
        </div>
    </div>
</section>

<section class="page-section">
    <div class="container sound-container">
        <?php if ($query === ''): ?>
            <div class="browse-block">
                <div class="subsection-head">
                    <h2 class="subsection-title">Popular searches</h2>
                    <p>Start here</p>
                </div>
                <div class="browse-chips" style="margin-bottom: 0;">
                    <?php foreach ($popular as $term): ?>
                        <a class="browse-chip" href="<?= url('search.php?q=' . rawurlencode($term)) ?>"><?= e($term) ?> <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($trending): ?>
                <div class="browse-block" style="margin-top: 54px;">
                    <div class="subsection-head">
                        <h2 class="subsection-title">Trending right now</h2>
                        <a class="text-link" href="<?= url('music.php') ?>">All music <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </div>
                    <div class="song-grid">
                        <?php foreach ($trending as $song): ?>
                            <?php render_song_card($song, null, true); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        <?php elseif ($totalResults === 0): ?>
            <div class="empty-state">
                <i class="bi bi-search" aria-hidden="true"></i>
                <h2>No results for “<?= e($query) ?>”.</h2>
                <p>Check the spelling, try a shorter phrase, or start with one of these searches.</p>
                <div class="browse-chips" style="justify-content: center; margin-bottom: 0;">
                    <?php foreach ($popular as $term): ?>
                        <a class="browse-chip" href="<?= url('search.php?q=' . rawurlencode($term)) ?>"><?= e($term) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>

        <?php else: ?>
            <p class="search-summary">
                <strong><?= $totalResults ?></strong> <?= $totalResults === 1 ? 'result' : 'results' ?> for <strong>“<?= e($query) ?>”</strong>
            </p>

            <?php foreach ($groups as $group): ?>
                <?php if (!$group['items']) { continue; } ?>
                <div class="result-group">
                    <div class="result-group__head">
                        <h2><?= e($group['label']) ?></h2>
                        <span><?= count($group['items']) ?> <?= count($group['items']) === 1 ? 'match' : 'matches' ?></span>
                    </div>

                    <?php if ($group['key'] === 'artists'): ?>
                        <div class="artist-grid artist-grid--4">
                            <?php foreach ($group['items'] as $artist): ?>
                                <?php render_artist_card($artist); ?>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($group['key'] === 'albums'): ?>
                        <div class="album-grid">
                            <?php foreach ($group['items'] as $album): ?>
                                <?php render_album_card($album); ?>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($group['key'] === 'songs'): ?>
                        <ol class="track-list">
                            <?php foreach ($group['items'] as $i => $song): ?>
                                <?php render_track_row($song, $i + 1, true); ?>
                            <?php endforeach; ?>
                        </ol>
                    <?php else: ?>
                        <div class="video-grid">
                            <?php foreach ($group['items'] as $video): ?>
                                <?php render_video_card($video, 'h3'); ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
