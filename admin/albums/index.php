<?php
/**
 * SOUND Admin — albums list.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('albums');
$pdo = db();

$q = trim((string) ($_GET['q'] ?? ''));
$artistFilter = (int) ($_GET['artist'] ?? 0);
$sort = (string) ($_GET['sort'] ?? 'year_desc');
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 8;

$sortMap = [
    'year_desc'  => 'al.release_year DESC, al.id ASC',
    'year_asc'   => 'al.release_year ASC, al.id ASC',
    'title_asc'  => 'al.title ASC',
    'title_desc' => 'al.title DESC',
    'newest'     => 'al.created_at DESC, al.id DESC',
];
$sort = isset($sortMap[$sort]) ? $sort : 'year_desc';

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(al.title LIKE ? OR ar.name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like);
}
if ($artistFilter > 0) { $where[] = 'al.artist_id = ?'; $params[] = $artistFilter; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM albums al JOIN artists ar ON ar.id = al.artist_id ';

$countStmt = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT al.*, ar.name AS artist_name, (SELECT COUNT(*) FROM songs s WHERE s.album_id = al.id) AS songs_count '
     . $fromSql . $whereSql . ' ORDER BY ' . $sortMap[$sort] . ' LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $value) { $stmt->bindValue($i++, $value); }
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i, $offset, PDO::PARAM_INT);
$stmt->execute();
$albums = $stmt->fetchAll();

$artists = $pdo->query('SELECT id, name FROM artists ORDER BY name ASC')->fetchAll();
$listUrl = admin_url('albums/');
$adminTitle = 'Albums';
$adminPage = 'albums';
$adminEyebrow = 'Catalogue';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-page-head">
    <div>
        <p class="adm-page-head__count"><strong><?= $total ?></strong> <?= $total === 1 ? 'album' : 'albums' ?> <?= $where ? 'match your filters' : 'in the catalogue' ?></p>
        <p class="adm-page-head__hint">Albums group songs and carry the artwork used across the public catalogue.</p>
    </div>
    <a class="adm-btn adm-btn--primary" href="<?= admin_url('albums/form.php') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Create album</a>
</div>

<form class="adm-toolbar" method="get" action="<?= $listUrl ?>">
    <div class="adm-toolbar__search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search album or artist…" aria-label="Search albums">
    </div>
    <select name="artist" class="adm-select" aria-label="Filter by artist">
        <option value="">All artists</option>
        <?php foreach ($artists as $artist): ?>
            <option value="<?= (int) $artist['id'] ?>"<?= $artistFilter === (int) $artist['id'] ? ' selected' : '' ?>><?= e($artist['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sort" class="adm-select" aria-label="Sort albums">
        <?php foreach (['year_desc' => 'Year, newest', 'year_asc' => 'Year, oldest', 'title_asc' => 'Title A–Z', 'title_desc' => 'Title Z–A', 'newest' => 'Recently added'] as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="adm-btn adm-btn--primary adm-btn--sm" type="submit">Apply</button>
    <?php if ($where || $sort !== 'year_desc'): ?><a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?= $listUrl ?>">Reset</a><?php endif; ?>
</form>

<section class="adm-card">
    <?php if ($albums): ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Album</th><th>Artist</th><th>Genre / Language</th><th>Songs</th><th>Featured</th><th class="adm-td-actions">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($albums as $album): ?>
                    <tr>
                        <td>
                            <a class="adm-row-main" href="<?= admin_url('albums/form.php?id=' . (int) $album['id']) ?>">
                                <img class="adm-thumb" src="<?= e(img_url($album['cover'])) ?>" alt="" width="46" height="46" loading="lazy">
                                <span><strong><?= e($album['title']) ?></strong><small><?= (int) $album['release_year'] ?></small></span>
                            </a>
                        </td>
                        <td><?= e($album['artist_name']) ?></td>
                        <td><span><?= e($album['genre']) ?></span><br><small class="adm-muted"><?= e($album['language']) ?></small></td>
                        <td><span class="adm-count-pill"><?= (int) $album['songs_count'] ?></span></td>
                        <td><span class="adm-badge adm-badge--<?= $album['featured'] ? 'ok' : 'muted' ?>"><?= $album['featured'] ? 'Featured' : 'Standard' ?></span></td>
                        <td class="adm-td-actions">
                            <a class="adm-icon-btn" href="<?= admin_url('albums/form.php?id=' . (int) $album['id']) ?>" title="Edit album" aria-label="Edit <?= e($album['title']) ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                            <a class="adm-icon-btn" href="<?= url('album.php?slug=' . rawurlencode($album['slug'])) ?>" target="_blank" rel="noopener" title="View on site" aria-label="View <?= e($album['title']) ?> on site"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                            <form method="post" action="<?= admin_url('albums/delete.php') ?>" class="adm-inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $album['id'] ?>">
                                <button class="adm-icon-btn adm-icon-btn--danger" type="submit" title="Delete album" aria-label="Delete <?= e($album['title']) ?>" data-confirm="Delete &quot;<?= e($album['title']) ?>&quot;? Its <?= (int) $album['songs_count'] ?> song(s), reviews and ratings will also be removed."><i class="bi bi-trash3" aria-hidden="true"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="adm-empty">
            <i class="bi bi-vinyl" aria-hidden="true"></i>
            <h3>No albums found</h3>
            <p><?= $where ? 'Try another album or artist.' : 'Create the first album for the catalogue.' ?></p>
            <?php if ($where): ?><a class="adm-btn adm-btn--sm" href="<?= $listUrl ?>">Reset filters</a><?php else: ?><a class="adm-btn adm-btn--primary adm-btn--sm" href="<?= admin_url('albums/form.php') ?>">Create album</a><?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="adm-card__foot">
        <span class="adm-muted">Page <?= $page ?> of <?= $pages ?> · <?= $total ?> total</span>
        <?php admin_pagination($page, $pages, $listUrl); ?>
    </div>
</section>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
