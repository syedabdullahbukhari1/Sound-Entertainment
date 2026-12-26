<?php
/**
 * SOUND Admin — artists list.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('artists');
$pdo = db();

$q = trim((string) ($_GET['q'] ?? ''));
$sort = (string) ($_GET['sort'] ?? 'order_asc');
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 8;

$sortMap = [
    'order_asc'  => 'ar.sort_order ASC, ar.id ASC',
    'name_asc'   => 'ar.name ASC',
    'name_desc'  => 'ar.name DESC',
    'newest'     => 'ar.created_at DESC, ar.id DESC',
];
$sort = isset($sortMap[$sort]) ? $sort : 'order_asc';

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(ar.name LIKE ? OR ar.role LIKE ? OR ar.origin LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM artists ar' . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT ar.*,
        (SELECT COUNT(*) FROM albums al WHERE al.artist_id = ar.id) AS albums_count,
        (SELECT COUNT(*) FROM songs s WHERE s.artist_id = ar.id) AS songs_count,
        (SELECT COUNT(*) FROM videos v WHERE v.artist_id = ar.id) AS videos_count
        FROM artists ar' . $whereSql . ' ORDER BY ' . $sortMap[$sort] . ' LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $value) { $stmt->bindValue($i++, $value); }
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i, $offset, PDO::PARAM_INT);
$stmt->execute();
$artists = $stmt->fetchAll();

$listUrl = admin_url('artists/');
$adminTitle = 'Artists';
$adminPage = 'artists';
$adminEyebrow = 'Catalogue';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-page-head">
    <div>
        <p class="adm-page-head__count"><strong><?= $total ?></strong> <?= $total === 1 ? 'artist' : 'artists' ?> <?= $where ? 'match your search' : 'on the roster' ?></p>
        <p class="adm-page-head__hint">Artist profiles power the homepage artist grid, artist pages and every release credit.</p>
    </div>
    <a class="adm-btn adm-btn--primary" href="<?= admin_url('artists/form.php') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add artist</a>
</div>

<form class="adm-toolbar" method="get" action="<?= $listUrl ?>">
    <div class="adm-toolbar__search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, role or origin…" aria-label="Search artists">
    </div>
    <select name="sort" class="adm-select" aria-label="Sort artists">
        <?php foreach (['order_asc' => 'Display order', 'name_asc' => 'Name A–Z', 'name_desc' => 'Name Z–A', 'newest' => 'Newest added'] as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="adm-btn adm-btn--primary adm-btn--sm" type="submit">Apply</button>
    <?php if ($where || $sort !== 'order_asc'): ?><a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?= $listUrl ?>">Reset</a><?php endif; ?>
</form>

<section class="adm-card">
    <?php if ($artists): ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Artist</th><th>Role / Origin</th><th>Releases</th><th>Order</th><th>Featured</th><th class="adm-td-actions">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($artists as $artist): ?>
                    <tr>
                        <td>
                            <a class="adm-row-main" href="<?= admin_url('artists/form.php?id=' . (int) $artist['id']) ?>">
                                <img class="adm-thumb adm-thumb--portrait" src="<?= e(img_url($artist['image'])) ?>" alt="" width="40" height="50" loading="lazy">
                                <span><strong><?= e($artist['name']) ?></strong><small>/<?= e($artist['slug']) ?></small></span>
                            </a>
                        </td>
                        <td><span><?= e($artist['role']) ?></span><br><small class="adm-muted"><?= e($artist['origin']) ?></small></td>
                        <td><small><?= (int) $artist['albums_count'] ?> albums · <?= (int) $artist['songs_count'] ?> songs · <?= (int) $artist['videos_count'] ?> videos</small></td>
                        <td class="adm-nowrap"><?= (int) $artist['sort_order'] ?></td>
                        <td><span class="adm-badge adm-badge--<?= $artist['featured'] ? 'ok' : 'muted' ?>"><?= $artist['featured'] ? 'Featured' : 'Standard' ?></span></td>
                        <td class="adm-td-actions">
                            <a class="adm-icon-btn" href="<?= admin_url('artists/form.php?id=' . (int) $artist['id']) ?>" title="Edit artist" aria-label="Edit <?= e($artist['name']) ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                            <a class="adm-icon-btn" href="<?= url('artist.php?slug=' . rawurlencode($artist['slug'])) ?>" target="_blank" rel="noopener" title="View on site" aria-label="View <?= e($artist['name']) ?> on site"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                            <form method="post" action="<?= admin_url('artists/delete.php') ?>" class="adm-inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $artist['id'] ?>">
                                <button class="adm-icon-btn adm-icon-btn--danger" type="submit" title="Delete artist" aria-label="Delete <?= e($artist['name']) ?>" data-confirm="Delete &quot;<?= e($artist['name']) ?>&quot;? Their albums, songs and videos will be deleted too. This cannot be undone."><i class="bi bi-trash3" aria-hidden="true"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="adm-empty">
            <i class="bi bi-people" aria-hidden="true"></i>
            <h3>No artists found</h3>
            <p><?= $where ? 'Try a different name or role.' : 'Add the first artist to the roster.' ?></p>
            <?php if ($where): ?><a class="adm-btn adm-btn--sm" href="<?= $listUrl ?>">Reset search</a><?php else: ?><a class="adm-btn adm-btn--primary adm-btn--sm" href="<?= admin_url('artists/form.php') ?>">Add artist</a><?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="adm-card__foot">
        <span class="adm-muted">Page <?= $page ?> of <?= $pages ?> · <?= $total ?> total</span>
        <?php admin_pagination($page, $pages, $listUrl); ?>
    </div>
</section>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
