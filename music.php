<?php
/**
 * SOUND — Music catalogue with filters and sorting.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();

$genre    = trim((string) ($_GET['genre'] ?? ''));
$language = trim((string) ($_GET['language'] ?? ''));
$year     = trim((string) ($_GET['year'] ?? ''));
$sort     = (string) ($_GET['sort'] ?? 'newest');

$sortOptions = [
    'newest'   => ['label' => 'Newest first',  'sql' => 's.date_added DESC, s.id DESC'],
    'trending' => ['label' => 'Trending first', 'sql' => 's.is_trending DESC, s.trending_rank ASC, s.date_added DESC'],
    'title'    => ['label' => 'Title A–Z',     'sql' => 's.title ASC'],
    'year'     => ['label' => 'Release year',  'sql' => 's.release_year DESC, s.date_added DESC'],
];
if (!isset($sortOptions[$sort])) {
    $sort = 'newest';
}

$genres    = $pdo->query('SELECT DISTINCT genre FROM songs ORDER BY genre ASC')->fetchAll(PDO::FETCH_COLUMN);
$languages = $pdo->query('SELECT DISTINCT language FROM songs ORDER BY language ASC')->fetchAll(PDO::FETCH_COLUMN);
$years     = $pdo->query('SELECT DISTINCT release_year FROM songs ORDER BY release_year DESC')->fetchAll(PDO::FETCH_COLUMN);

$where = ["s.status = 'published'"];
$params = [];
if ($genre !== '' && in_array($genre, $genres, true)) {
    $where[] = 's.genre = ?';
    $params[] = $genre;
} else {
    $genre = '';
}
if ($language !== '' && in_array($language, $languages, true)) {
    $where[] = 's.language = ?';
    $params[] = $language;
} else {
    $language = '';
}
if ($year !== '' && in_array($year, array_map('strval', $years), true)) {
    $where[] = 's.release_year = ?';
    $params[] = (int) $year;
} else {
    $year = '';
}

$sql = song_select_sql() . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ' . $sortOptions[$sort]['sql'];
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$songs = $stmt->fetchAll();

$totalSongs = (int) $pdo->query("SELECT COUNT(*) FROM songs WHERE status = 'published'")->fetchColumn();
$hasFilters = $genre !== '' || $language !== '' || $year !== '' || $sort !== 'newest';

$pageTitle = 'Music — SOUND';
$pageDescription = 'Browse every track on SOUND. Filter new releases, trending songs and deep cuts by genre, language and release year.';
$activePage = 'music';
$headerSolid = true;

include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li aria-current="page">Music</li>
            </ol>
        </nav>
        <div class="page-head__inner">
            <div class="page-head__main">
                <p class="eyebrow"><span class="eyebrow__num">02</span> The catalogue</p>
                <h1 class="page-head__title">Music</h1>
                <p class="page-head__lead">Every song in the SOUND catalogue, from late-night pop to patient electronics. Filter by sound, language or year and find your next repeat.</p>
            </div>
            <div class="page-head__meta">
                <span class="page-head__stat"><?= $totalSongs ?></span>
                <span class="page-head__stat-label">Tracks in catalogue</span>
            </div>
        </div>
    </div>
</section>

<section class="page-section">
    <div class="container sound-container">
        <form class="filter-bar" method="get" action="<?= url('music.php') ?>" aria-label="Filter music">
            <div class="filter-field">
                <label for="filter-genre">Genre</label>
                <select id="filter-genre" name="genre" data-auto-submit>
                    <option value="">All genres</option>
                    <?php foreach ($genres as $option): ?>
                        <option value="<?= e($option) ?>"<?= $genre === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="filter-language">Language</label>
                <select id="filter-language" name="language" data-auto-submit>
                    <option value="">All languages</option>
                    <?php foreach ($languages as $option): ?>
                        <option value="<?= e($option) ?>"<?= $language === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="filter-year">Release year</label>
                <select id="filter-year" name="year" data-auto-submit>
                    <option value="">All years</option>
                    <?php foreach ($years as $option): ?>
                        <option value="<?= (int) $option ?>"<?= $year === (string) $option ? ' selected' : '' ?>><?= (int) $option ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="filter-sort">Sort by</label>
                <select id="filter-sort" name="sort" data-auto-submit>
                    <?php foreach ($sortOptions as $key => $option): ?>
                        <option value="<?= e($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($option['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-bar__actions">
                <span class="filter-count"><?= count($songs) ?> <?= count($songs) === 1 ? 'track' : 'tracks' ?></span>
                <?php if ($hasFilters): ?>
                    <a class="filter-reset" href="<?= url('music.php') ?>">Reset</a>
                <?php endif; ?>
                <button class="btn btn-sound-ghost btn-sm" type="submit">Apply</button>
            </div>
        </form>

        <?php if ($songs): ?>
            <div class="song-grid">
                <?php foreach ($songs as $song): ?>
                    <?php render_song_card($song, null, true); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state grid-empty">
                <i class="bi bi-vinyl" aria-hidden="true"></i>
                <h2>No tracks match those filters.</h2>
                <p>Try a different genre, language or year. The whole catalogue is one click away.</p>
                <div class="empty-state__actions">
                    <a class="btn btn-sound-primary" href="<?= url('music.php') ?>">Reset filters</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
