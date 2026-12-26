<?php
/**
 * SOUND — Browse by genre, language or release year.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();
$type = (string) ($_GET['type'] ?? '');
$value = trim((string) ($_GET['value'] ?? ''));

$typeMap = [
    'genres' => [
        'column'   => 'genre',
        'singular' => 'Genre',
        'plural'   => 'Genres',
        'sql'      => 'SELECT genre AS value, COUNT(*) AS total FROM albums GROUP BY genre ORDER BY genre ASC',
        'lead'     => 'Every release sorted by its sound. Pick a genre and follow it through the catalogue.',
        'unit'     => 'genres to explore',
    ],
    'languages' => [
        'column'   => 'language',
        'singular' => 'Language',
        'plural'   => 'Languages',
        'sql'      => 'SELECT language AS value, COUNT(*) AS total FROM albums GROUP BY language ORDER BY language ASC',
        'lead'     => 'Music travels. Browse releases by the language they were written and sung in.',
        'unit'     => 'languages to explore',
    ],
    'years' => [
        'column'   => 'release_year',
        'singular' => 'Release Year',
        'plural'   => 'Release Years',
        'sql'      => 'SELECT release_year AS value, COUNT(*) AS total FROM albums GROUP BY release_year ORDER BY release_year DESC',
        'lead'     => 'Trace the catalogue through time. Choose a year to see what arrived on SOUND.',
        'unit'     => 'years to explore',
    ],
];

if (!isset($typeMap[$type])) {
    http_response_code(404);
    render_not_found('That category does not exist.', 'Choose a genre, language or release year from the browse section on the homepage.');
}

$config = $typeMap[$type];
$options = $pdo->query($config['sql'])->fetchAll();
$optionValues = array_map(static fn(array $row): string => (string) $row['value'], $options);

if ($value !== '' && !in_array($value, $optionValues, true)) {
    $value = '';
}
$bindValue = $type === 'years' ? (int) $value : $value;

$column = $config['column']; // hard-coded allowlist above.

if ($value !== '') {
    $stmt = $pdo->prepare(
        'SELECT al.*, ar.name AS artist_name, ar.slug AS artist_slug
         FROM albums al
         JOIN artists ar ON ar.id = al.artist_id
         WHERE al.' . $column . ' = ?
         ORDER BY al.release_year DESC, al.id ASC'
    );
    $stmt->execute([$bindValue]);
    $albums = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        song_select_sql() . ' WHERE s.' . $column . ' = ? AND s.status = \'published\' ORDER BY s.is_trending DESC, s.trending_rank ASC, s.date_added DESC, s.id ASC'
    );
    $stmt->execute([$bindValue]);
    $songs = $stmt->fetchAll();

    $headingValue = $type === 'years' ? $value : $value;
} else {
    $albums = $pdo->query(
        'SELECT al.*, ar.name AS artist_name, ar.slug AS artist_slug
         FROM albums al
         JOIN artists ar ON ar.id = al.artist_id
         ORDER BY al.release_year DESC, al.id ASC'
    )->fetchAll();
    $songs = [];
    $headingValue = '';
}

$pageTitle = 'Browse by ' . $config['singular'] . ' — SOUND';
$pageDescription = $config['lead'];
$activePage = '';
$headerSolid = true;

$baseBrowseUrl = url('browse.php?type=' . rawurlencode($type));

include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li>Browse</li>
                <li aria-current="page"><?= e($config['plural']) ?></li>
            </ol>
        </nav>
        <div class="page-head__inner">
            <div class="page-head__main">
                <p class="eyebrow"><span class="eyebrow__num">04</span> Browse the catalogue</p>
                <h1 class="page-head__title">Browse by <em><?= e($config['singular']) ?></em></h1>
                <p class="page-head__lead"><?= e($config['lead']) ?></p>
            </div>
            <div class="page-head__meta">
                <span class="page-head__stat"><?= count($options) ?></span>
                <span class="page-head__stat-label"><?= e($config['unit']) ?></span>
            </div>
        </div>
    </div>
</section>

<section class="page-section">
    <div class="container sound-container">
        <nav class="browse-chips" aria-label="Browse options">
            <a class="browse-chip<?= $value === '' ? ' is-active' : '' ?>" href="<?= e($baseBrowseUrl) ?>">All <span><?= (int) $pdo->query('SELECT COUNT(*) FROM albums')->fetchColumn() ?></span></a>
            <?php foreach ($options as $option): ?>
                <a class="browse-chip<?= $value !== '' && $value === (string) $option['value'] ? ' is-active' : '' ?>" href="<?= e($baseBrowseUrl . '&value=' . rawurlencode((string) $option['value'])) ?>">
                    <?= e((string) $option['value']) ?> <span><?= (int) $option['total'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="browse-block">
            <div class="subsection-head">
                <h2 class="subsection-title"><?= $value !== '' ? e($config['singular']) . ': ' . e($headingValue) : 'All releases' ?></h2>
                <p><?= count($albums) ?> <?= count($albums) === 1 ? 'release' : 'releases' ?></p>
            </div>
            <?php if ($albums): ?>
                <div class="album-grid">
                    <?php foreach ($albums as $album): ?>
                        <?php render_album_card($album); ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-vinyl" aria-hidden="true"></i>
                    <h2>No releases here yet.</h2>
                    <p>Try another <?= e(strtolower($config['singular'])) ?> or return to the full catalogue.</p>
                    <div class="empty-state__actions">
                        <a class="btn btn-sound-primary" href="<?= e($baseBrowseUrl) ?>">See all releases</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($value !== '' && $songs): ?>
            <div class="browse-block">
                <div class="subsection-head">
                    <h2 class="subsection-title">Tracks</h2>
                    <p><?= count($songs) ?> <?= count($songs) === 1 ? 'track' : 'tracks' ?> matching <?= e($headingValue) ?></p>
                </div>
                <ol class="track-list">
                    <?php foreach ($songs as $i => $song): ?>
                        <?php render_track_row($song, $i + 1, true); ?>
                    <?php endforeach; ?>
                </ol>
            </div>
        <?php endif; ?>

        <div class="browse-block">
            <div class="subsection-head">
                <h2 class="subsection-title">Browse another way</h2>
                <p>Keep exploring</p>
            </div>
            <div class="browse-chips" style="margin-bottom: 0;">
                <?php foreach ($typeMap as $key => $item): ?>
                    <?php if ($key !== $type): ?>
                        <a class="browse-chip" href="<?= url('browse.php?type=' . rawurlencode($key)) ?>"><?= e($item['plural']) ?> <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                    <?php endif; ?>
                <?php endforeach; ?>
                <a class="browse-chip" href="<?= url('artists.php') ?>">Artists <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                <a class="browse-chip" href="<?= url('albums.php') ?>">Albums <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
