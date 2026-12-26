<?php
/**
 * SOUND — Albums catalogue with filters and sorting.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pdo = db();

$genre    = trim((string) ($_GET['genre'] ?? ''));
$language = trim((string) ($_GET['language'] ?? ''));
$year     = trim((string) ($_GET['year'] ?? ''));
$sort     = (string) ($_GET['sort'] ?? 'newest');

$sortOptions = [
    'newest' => ['label' => 'Newest first', 'sql' => 'al.release_year DESC, al.id ASC'],
    'title'  => ['label' => 'Title A–Z',    'sql' => 'al.title ASC'],
    'artist' => ['label' => 'Artist A–Z',   'sql' => 'ar.name ASC, al.release_year DESC'],
];
if (!isset($sortOptions[$sort])) {
    $sort = 'newest';
}

$genres    = $pdo->query('SELECT DISTINCT genre FROM albums ORDER BY genre ASC')->fetchAll(PDO::FETCH_COLUMN);
$languages = $pdo->query('SELECT DISTINCT language FROM albums ORDER BY language ASC')->fetchAll(PDO::FETCH_COLUMN);
$years     = $pdo->query('SELECT DISTINCT release_year FROM albums ORDER BY release_year DESC')->fetchAll(PDO::FETCH_COLUMN);

$where = [];
$params = [];
if ($genre !== '' && in_array($genre, $genres, true)) {
    $where[] = 'al.genre = ?';
    $params[] = $genre;
} else {
    $genre = '';
}
if ($language !== '' && in_array($language, $languages, true)) {
    $where[] = 'al.language = ?';
    $params[] = $language;
} else {
    $language = '';
}
if ($year !== '' && in_array($year, array_map('strval', $years), true)) {
    $where[] = 'al.release_year = ?';
    $params[] = (int) $year;
} else {
    $year = '';
}

$sql = 'SELECT al.*, ar.name AS artist_name, ar.slug AS artist_slug
        FROM albums al
        JOIN artists ar ON ar.id = al.artist_id '
     . ($where ? 'WHERE ' . implode(' AND ', $where) . ' ' : '')
     . 'ORDER BY ' . $sortOptions[$sort]['sql'];
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$albums = $stmt->fetchAll();

$totalAlbums = (int) $pdo->query('SELECT COUNT(*) FROM albums')->fetchColumn();
$hasFilters = $genre !== '' || $language !== '' || $year !== '' || $sort !== 'newest';

$pageTitle = 'Albums — SOUND';
$pageDescription = 'Explore the albums and releases in the SOUND catalogue. Filter by genre, language, release year or artist.';
$activePage = 'albums';
$headerSolid = true;

include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container sound-container">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumbs">
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <li aria-current="page">Albums</li>
            </ol>
        </nav>
        <div class="page-head__inner">
            <div class="page-head__main">
                <p class="eyebrow"><span class="eyebrow__num">03</span> The records</p>
                <h1 class="page-head__title">Albums</h1>
                <p class="page-head__lead">The records that built the catalogue. Each one is a complete world, pressed with care and ready to play from the first track.</p>
            </div>
            <div class="page-head__meta">
                <span class="page-head__stat"><?= $totalAlbums ?></span>
                <span class="page-head__stat-label">Releases in catalogue</span>
            </div>
        </div>
    </div>
</section>

<section class="page-section">
    <div class="container sound-container">
        <form class="filter-bar" method="get" action="<?= url('albums.php') ?>" aria-label="Filter albums">
            <div class="filter-field">
                <label for="album-genre">Genre</label>
                <select id="album-genre" name="genre" data-auto-submit>
                    <option value="">All genres</option>
                    <?php foreach ($genres as $option): ?>
                        <option value="<?= e($option) ?>"<?= $genre === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="album-language">Language</label>
                <select id="album-language" name="language" data-auto-submit>
                    <option value="">All languages</option>
                    <?php foreach ($languages as $option): ?>
                        <option value="<?= e($option) ?>"<?= $language === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="album-year">Release year</label>
                <select id="album-year" name="year" data-auto-submit>
                    <option value="">All years</option>
                    <?php foreach ($years as $option): ?>
                        <option value="<?= (int) $option ?>"<?= $year === (string) $option ? ' selected' : '' ?>><?= (int) $option ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="album-sort">Sort by</label>
                <select id="album-sort" name="sort" data-auto-submit>
                    <?php foreach ($sortOptions as $key => $option): ?>
                        <option value="<?= e($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($option['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-bar__actions">
                <span class="filter-count"><?= count($albums) ?> <?= count($albums) === 1 ? 'release' : 'releases' ?></span>
                <?php if ($hasFilters): ?>
                    <a class="filter-reset" href="<?= url('albums.php') ?>">Reset</a>
                <?php endif; ?>
                <button class="btn btn-sound-ghost btn-sm" type="submit">Apply</button>
            </div>
        </form>

        <?php if ($albums): ?>
            <div class="album-grid">
                <?php foreach ($albums as $album): ?>
                    <?php render_album_card($album); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state grid-empty">
                <i class="bi bi-vinyl" aria-hidden="true"></i>
                <h2>No releases match those filters.</h2>
                <p>Try a different genre, language or year, or return to the full discography.</p>
                <div class="empty-state__actions">
                    <a class="btn btn-sound-primary" href="<?= url('albums.php') ?>">Reset filters</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
