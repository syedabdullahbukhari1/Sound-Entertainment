<?php
/**
 * SOUND Admin — music library list.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('music');
$pdo = db();

$q = trim((string) ($_GET['q'] ?? ''));
$artistFilter = (int) ($_GET['artist'] ?? 0);
$statusFilter = (string) ($_GET['status'] ?? '');
$sort = (string) ($_GET['sort'] ?? 'added_desc');
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 8;

$sortMap = [
    'added_desc' => 's.date_added DESC, s.id DESC',
    'added_asc'  => 's.date_added ASC, s.id ASC',
    'title_asc'  => 's.title ASC',
    'title_desc' => 's.title DESC',
    'year_desc'  => 's.release_year DESC, s.id DESC',
    'year_asc'   => 's.release_year ASC, s.id ASC',
];
$sort = isset($sortMap[$sort]) ? $sort : 'added_desc';
if (!in_array($statusFilter, ['published', 'draft'], true)) {
    $statusFilter = '';
}

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(s.title LIKE ? OR ar.name LIKE ? OR al.title LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($artistFilter > 0) {
    $where[] = 's.artist_id = ?';
    $params[] = $artistFilter;
}
if ($statusFilter !== '') {
    $where[] = 's.status = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM songs s JOIN artists ar ON ar.id = s.artist_id JOIN albums al ON al.id = s.album_id ';

$countStmt = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT s.id, s.title, s.slug, s.genre, s.language, s.release_year, s.date_added, s.status, s.is_new,
               s.is_trending, ar.name AS artist_name, al.title AS album_title,
               COALESCE(NULLIF(s.cover, \'\'), al.cover) AS cover '
     . $fromSql . $whereSql . ' ORDER BY ' . $sortMap[$sort] . ' LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $value) {
    $stmt->bindValue($i++, $value);
}
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i, $offset, PDO::PARAM_INT);
$stmt->execute();
$songs = $stmt->fetchAll();

$artists = $pdo->query('SELECT id, name FROM artists ORDER BY name ASC')->fetchAll();
$listUrl = admin_url('music/');

$adminTitle = 'Music Library';
$adminPage = 'music';
$adminEyebrow = 'Catalogue';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-page-head">
    <div>
        <p class="adm-page-head__count"><strong><?= $total ?></strong> <?= $total === 1 ? 'track' : 'tracks' ?> <?= $where ? 'match your filters' : 'in the library' ?></p>
        <p class="adm-page-head__hint">Add, edit and publish songs. Drafts stay hidden from the public catalogue once the site queries are filtered by status.</p>
    </div>
    <a class="adm-btn adm-btn--primary" href="<?= admin_url('music/form.php') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add song</a>
</div>

<form class="adm-toolbar" method="get" action="<?= $listUrl ?>">
    <div class="adm-toolbar__search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search title, artist or album…" aria-label="Search music">
    </div>
    <select name="artist" class="adm-select" aria-label="Filter by artist">
        <option value="">All artists</option>
        <?php foreach ($artists as $artist): ?>
            <option value="<?= (int) $artist['id'] ?>"<?= $artistFilter === (int) $artist['id'] ? ' selected' : '' ?>><?= e($artist['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status" class="adm-select" aria-label="Filter by status">
        <option value="">All status</option>
        <option value="published"<?= $statusFilter === 'published' ? ' selected' : '' ?>>Published</option>
        <option value="draft"<?= $statusFilter === 'draft' ? ' selected' : '' ?>>Draft</option>
    </select>
    <select name="sort" class="adm-select" aria-label="Sort music">
        <?php foreach (['added_desc' => 'Newest added', 'added_asc' => 'Oldest added', 'title_asc' => 'Title A–Z', 'title_desc' => 'Title Z–A', 'year_desc' => 'Year, newest', 'year_asc' => 'Year, oldest'] as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="adm-btn adm-btn--primary adm-btn--sm" type="submit">Apply</button>
    <?php if ($q !== '' || $artistFilter > 0 || $statusFilter !== '' || $sort !== 'added_desc'): ?>
        <a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?= $listUrl ?>">Reset</a>
    <?php endif; ?>
</form>

<section class="adm-card">
    <?php if ($songs): ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr><th>Song</th><th>Artist</th><th>Genre / Year</th><th>Added</th><th>Status</th><th class="adm-td-actions">Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($songs as $song): ?>
                    <?php [$statusLabel, $statusTone] = admin_badge($song['status']); ?>
                    <tr>
                        <td>
                            <a class="adm-row-main" href="<?= admin_url('music/form.php?id=' . (int) $song['id']) ?>">
                                <img class="adm-thumb" src="<?= e(img_url($song['cover'])) ?>" alt="" width="46" height="46" loading="lazy">
                                <span><strong><?= e($song['title']) ?></strong><small><?= e($song['album_title']) ?></small></span>
                            </a>
                        </td>
                        <td><?= e($song['artist_name']) ?></td>
                        <td><span class="adm-muted"><?= e($song['genre']) ?></span><br><small><?= (int) $song['release_year'] ?> · <?= e($song['language']) ?></small></td>
                        <td class="adm-nowrap"><?= e(admin_date($song['date_added'])) ?></td>
                        <td class="adm-nowrap">
                            <span class="adm-badge adm-badge--<?= $statusTone ?>"><?= e($statusLabel) ?></span>
                            <?php if ($song['is_new']): ?><span class="adm-badge adm-badge--accent">New</span><?php endif; ?>
                            <?php if ($song['is_trending']): ?><span class="adm-badge adm-badge--muted">Trending</span><?php endif; ?>
                        </td>
                        <td class="adm-td-actions">
                            <a class="adm-icon-btn" href="<?= admin_url('music/form.php?id=' . (int) $song['id']) ?>" title="Edit song" aria-label="Edit <?= e($song['title']) ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                            <a class="adm-icon-btn" href="<?= url('song.php?id=' . (int) $song['id']) ?>" target="_blank" rel="noopener" title="View on site" aria-label="View <?= e($song['title']) ?> on site"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                            <form method="post" action="<?= admin_url('music/delete.php') ?>" class="adm-inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $song['id'] ?>">
                                <button class="adm-icon-btn adm-icon-btn--danger" type="submit" title="Delete song" aria-label="Delete <?= e($song['title']) ?>" data-confirm="Delete &quot;<?= e($song['title']) ?>&quot;? Its reviews and ratings will also be removed."><i class="bi bi-trash3" aria-hidden="true"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="adm-empty">
            <i class="bi bi-music-note-beamed" aria-hidden="true"></i>
            <h3>No songs found</h3>
            <p><?= $where ? 'Try a different search or reset the filters.' : 'Add the first track to the music library.' ?></p>
            <?php if ($where): ?><a class="adm-btn adm-btn--sm" href="<?= $listUrl ?>">Reset filters</a><?php else: ?><a class="adm-btn adm-btn--primary adm-btn--sm" href="<?= admin_url('music/form.php') ?>">Add song</a><?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="adm-card__foot">
        <span class="adm-muted">Page <?= $page ?> of <?= $pages ?> · <?= $total ?> total</span>
        <?php admin_pagination($page, $pages, $listUrl); ?>
    </div>
</section>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
