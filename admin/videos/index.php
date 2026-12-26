<?php
/**
 * SOUND Admin — video library list.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('videos');
$pdo = db();

$q = trim((string) ($_GET['q'] ?? ''));
$artistFilter = (int) ($_GET['artist'] ?? 0);
$statusFilter = (string) ($_GET['status'] ?? '');
$sort = (string) ($_GET['sort'] ?? 'added_desc');
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 8;

$sortMap = [
    'added_desc' => 'v.date_added DESC, v.id DESC',
    'added_asc'  => 'v.date_added ASC, v.id ASC',
    'title_asc'  => 'v.title ASC',
    'title_desc' => 'v.title DESC',
    'year_desc'  => 'v.release_year DESC, v.id DESC',
];
$sort = isset($sortMap[$sort]) ? $sort : 'added_desc';
if (!in_array($statusFilter, ['published', 'draft'], true)) { $statusFilter = ''; }

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(v.title LIKE ? OR ar.name LIKE ? OR v.director LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($artistFilter > 0) { $where[] = 'v.artist_id = ?'; $params[] = $artistFilter; }
if ($statusFilter !== '') { $where[] = 'v.status = ?'; $params[] = $statusFilter; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM videos v JOIN artists ar ON ar.id = v.artist_id ';

$countStmt = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT v.id, v.title, v.slug, v.thumbnail, v.genre, v.language, v.release_year, v.date_added, v.status, v.is_new, v.duration, ar.name AS artist_name, al.title AS album_title '
     . $fromSql . ' LEFT JOIN albums al ON al.id = v.album_id ' . $whereSql . ' ORDER BY ' . $sortMap[$sort] . ' LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $value) { $stmt->bindValue($i++, $value); }
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i, $offset, PDO::PARAM_INT);
$stmt->execute();
$videos = $stmt->fetchAll();

$artists = $pdo->query('SELECT id, name FROM artists ORDER BY name ASC')->fetchAll();
$listUrl = admin_url('videos/');

$adminTitle = 'Video Library';
$adminPage = 'videos';
$adminEyebrow = 'Catalogue';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-page-head">
    <div>
        <p class="adm-page-head__count"><strong><?= $total ?></strong> <?= $total === 1 ? 'video' : 'videos' ?> <?= $where ? 'match your filters' : 'in the library' ?></p>
        <p class="adm-page-head__hint">Upload preview films, thumbnails and metadata. Draft videos stay in the admin until you publish them.</p>
    </div>
    <a class="adm-btn adm-btn--primary" href="<?= admin_url('videos/form.php') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add video</a>
</div>

<form class="adm-toolbar" method="get" action="<?= $listUrl ?>">
    <div class="adm-toolbar__search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search title, artist or director…" aria-label="Search videos">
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
    <select name="sort" class="adm-select" aria-label="Sort videos">
        <?php foreach (['added_desc' => 'Newest added', 'added_asc' => 'Oldest added', 'title_asc' => 'Title A–Z', 'title_desc' => 'Title Z–A', 'year_desc' => 'Year, newest'] as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="adm-btn adm-btn--primary adm-btn--sm" type="submit">Apply</button>
    <?php if ($where): ?><a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?= $listUrl ?>">Reset</a><?php endif; ?>
</form>

<section class="adm-card">
    <?php if ($videos): ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Video</th><th>Artist</th><th>Genre / Year</th><th>Duration</th><th>Added</th><th>Status</th><th class="adm-td-actions">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($videos as $video): ?>
                    <?php [$statusLabel, $statusTone] = admin_badge($video['status']); ?>
                    <tr>
                        <td>
                            <a class="adm-row-main" href="<?= admin_url('videos/form.php?id=' . (int) $video['id']) ?>">
                                <img class="adm-thumb adm-thumb--wide" src="<?= e(img_url($video['thumbnail'])) ?>" alt="" width="68" height="42" loading="lazy">
                                <span><strong><?= e($video['title']) ?></strong><small><?= e($video['album_title'] ?: 'Standalone video') ?></small></span>
                            </a>
                        </td>
                        <td><?= e($video['artist_name']) ?></td>
                        <td><span class="adm-muted"><?= e($video['genre']) ?></span><br><small><?= (int) $video['release_year'] ?> · <?= e($video['language']) ?></small></td>
                        <td class="adm-nowrap"><?= e(format_duration((int) $video['duration'])) ?></td>
                        <td class="adm-nowrap"><?= e(admin_date($video['date_added'])) ?></td>
                        <td class="adm-nowrap">
                            <span class="adm-badge adm-badge--<?= $statusTone ?>"><?= e($statusLabel) ?></span>
                            <?php if ($video['is_new']): ?><span class="adm-badge adm-badge--accent">New</span><?php endif; ?>
                        </td>
                        <td class="adm-td-actions">
                            <a class="adm-icon-btn" href="<?= admin_url('videos/form.php?id=' . (int) $video['id']) ?>" title="Edit video" aria-label="Edit <?= e($video['title']) ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                            <a class="adm-icon-btn" href="<?= url('video.php?slug=' . rawurlencode($video['slug'] ?? '')) ?>" target="_blank" rel="noopener" title="View on site" aria-label="View on site"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                            <form method="post" action="<?= admin_url('videos/delete.php') ?>" class="adm-inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $video['id'] ?>">
                                <button class="adm-icon-btn adm-icon-btn--danger" type="submit" title="Delete video" aria-label="Delete <?= e($video['title']) ?>" data-confirm="Delete &quot;<?= e($video['title']) ?>&quot;? Its reviews and ratings will also be removed."><i class="bi bi-trash3" aria-hidden="true"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="adm-empty">
            <i class="bi bi-camera-video" aria-hidden="true"></i>
            <h3>No videos found</h3>
            <p><?= $where ? 'Try a different search or reset the filters.' : 'Add the first film to the video library.' ?></p>
            <?php if ($where): ?><a class="adm-btn adm-btn--sm" href="<?= $listUrl ?>">Reset filters</a><?php else: ?><a class="adm-btn adm-btn--primary adm-btn--sm" href="<?= admin_url('videos/form.php') ?>">Add video</a><?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="adm-card__foot">
        <span class="adm-muted">Page <?= $page ?> of <?= $pages ?> · <?= $total ?> total</span>
        <?php admin_pagination($page, $pages, $listUrl); ?>
    </div>
</section>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
