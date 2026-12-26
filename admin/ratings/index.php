<?php
/**
 * SOUND Admin — view, filter and delete listener ratings.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('ratings');
$pdo = db();

if (admin_is_post()) {
    admin_verify_csrf('ratings/');
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        $stmt = $pdo->prepare('SELECT id, rating FROM ratings WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $rating = $stmt->fetch();
        if ($rating) {
            $pdo->prepare('DELETE FROM ratings WHERE id = ?')->execute([$id]);
            adm_flash('success', 'Rating #' . $id . ' was deleted. That user can rate the item again.');
        } else {
            adm_flash('error', 'That rating no longer exists.');
        }
    }
    adm_redirect('ratings/');
}

$q = trim((string) ($_GET['q'] ?? ''));
$typeFilter = (string) ($_GET['type'] ?? '');
$ratingFilter = (int) ($_GET['rating'] ?? 0);
$sort = (string) ($_GET['sort'] ?? 'newest');
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 10;

if (!in_array($typeFilter, ['song', 'video'], true)) { $typeFilter = ''; }
if ($ratingFilter < 1 || $ratingFilter > 5) { $ratingFilter = 0; }
$sortMap = [
    'newest'      => 'rt.created_at DESC, rt.id DESC',
    'oldest'      => 'rt.created_at ASC, rt.id ASC',
    'rating_high' => 'rt.rating DESC, rt.created_at DESC',
    'rating_low'  => 'rt.rating ASC, rt.created_at DESC',
];
$sort = isset($sortMap[$sort]) ? $sortMap[$sort] : $sortMap['newest'];

$where = [];
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(u.username LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR (rt.content_type = \'song\' AND rt.content_id IN (SELECT id FROM songs WHERE title LIKE ?)) OR (rt.content_type = \'video\' AND rt.content_id IN (SELECT id FROM videos WHERE title LIKE ?)))';
    array_push($params, $like, $like, $like, $like, $like);
}
if ($typeFilter !== '') { $where[] = 'rt.content_type = ?'; $params[] = $typeFilter; }
if ($ratingFilter > 0) { $where[] = 'rt.rating = ?'; $params[] = $ratingFilter; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM ratings rt JOIN users u ON u.id = rt.user_id' . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT rt.*, u.name AS user_name, u.username, u.email,
        (SELECT s.title FROM songs s WHERE rt.content_type = \'song\' AND s.id = rt.content_id) AS song_title,
        (SELECT ar.name FROM songs s JOIN artists ar ON ar.id = s.artist_id WHERE rt.content_type = \'song\' AND s.id = rt.content_id) AS song_artist,
        (SELECT v.title FROM videos v WHERE rt.content_type = \'video\' AND v.id = rt.content_id) AS video_title,
        (SELECT ar.name FROM videos v JOIN artists ar ON ar.id = v.artist_id WHERE rt.content_type = \'video\' AND v.id = rt.content_id) AS video_artist
        FROM ratings rt JOIN users u ON u.id = rt.user_id' . $whereSql . ' ORDER BY ' . $sort . ' LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $value) { $stmt->bindValue($i++, $value); }
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i, $offset, PDO::PARAM_INT);
$stmt->execute();
$ratings = $stmt->fetchAll();

$overall = $pdo->query('SELECT COUNT(*) AS total, COALESCE(AVG(rating), 0) AS average FROM ratings')->fetch();
$listUrl = admin_url('ratings/');
$adminTitle = 'Ratings';
$adminPage = 'ratings';
$adminEyebrow = 'Management';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-page-head">
    <div>
        <p class="adm-page-head__count"><strong><?= $total ?></strong> <?= $total === 1 ? 'rating' : 'ratings' ?> <?= $where ? 'match your filters' : 'in total' ?> · Average <strong><?= number_format((float) $overall['average'], 2) ?> / 5</strong> across <?= (int) $overall['total'] ?> ratings</p>
        <p class="adm-page-head__hint">Users can rate each song or video once. The unique database index blocks duplicate ratings at the source.</p>
    </div>
</div>

<form class="adm-toolbar" method="get" action="<?= $listUrl ?>">
    <div class="adm-toolbar__search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search username, email or title…" aria-label="Search ratings">
    </div>
    <select name="type" class="adm-select" aria-label="Filter by content type">
        <option value="">Music &amp; videos</option>
        <option value="song"<?= $typeFilter === 'song' ? ' selected' : '' ?>>Music only</option>
        <option value="video"<?= $typeFilter === 'video' ? ' selected' : '' ?>>Videos only</option>
    </select>
    <select name="rating" class="adm-select" aria-label="Filter by stars">
        <option value="0">All ratings</option>
        <?php for ($n = 5; $n >= 1; $n--): ?>
            <option value="<?= $n ?>"<?= $ratingFilter === $n ? ' selected' : '' ?>><?= $n ?> star<?= $n === 1 ? '' : 's' ?></option>
        <?php endfor; ?>
    </select>
    <select name="sort" class="adm-select" aria-label="Sort ratings">
        <?php foreach (['newest' => 'Newest first', 'oldest' => 'Oldest first', 'rating_high' => 'Highest rating', 'rating_low' => 'Lowest rating'] as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= ($_GET['sort'] ?? 'newest') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="adm-btn adm-btn--primary adm-btn--sm" type="submit">Apply</button>
    <?php if ($where || ($_GET['sort'] ?? 'newest') !== 'newest'): ?><a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?= $listUrl ?>">Reset</a><?php endif; ?>
</form>

<section class="adm-card">
    <?php if ($ratings): ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>User</th><th>Music / Video</th><th>Rating</th><th>Date</th><th class="adm-td-actions">Action</th></tr></thead>
                <tbody>
                <?php foreach ($ratings as $rating): ?>
                    <?php
                    $isSong = $rating['content_type'] === 'song';
                    $itemTitle = $isSong ? ($rating['song_title'] ?: 'Deleted song #' . (int) $rating['content_id']) : ($rating['video_title'] ?: 'Deleted video #' . (int) $rating['content_id']);
                    $itemArtist = $isSong ? $rating['song_artist'] : $rating['video_artist'];
                    ?>
                    <tr>
                        <td>
                            <a class="adm-row-main adm-row-main--plain" href="<?= admin_url('users/view.php?id=' . (int) $rating['user_id']) ?>">
                                <span><strong><?= e($rating['user_name']) ?></strong><small>@<?= e($rating['username'] ?: 'user') ?> · <?= e($rating['email']) ?></small></span>
                            </a>
                        </td>
                        <td>
                            <span class="adm-type-cell"><i class="bi <?= $isSong ? 'bi-music-note-beamed' : 'bi-camera-video' ?>" aria-hidden="true"></i><?= e($itemTitle) ?></span>
                            <small class="adm-muted"><?= e($isSong ? 'Music' : 'Video') ?><?= $itemArtist ? ' · ' . e($itemArtist) : '' ?></small>
                        </td>
                        <td>
                            <span class="adm-stars adm-stars--lg" aria-label="<?= (int) $rating['rating'] ?> out of 5 stars"><?= (int) $rating['rating'] ?> <i class="bi bi-star-fill" aria-hidden="true"></i><span>/ 5</span></span>
                        </td>
                        <td class="adm-nowrap"><?= e(admin_date($rating['created_at'], true)) ?></td>
                        <td class="adm-td-actions">
                            <form method="post" action="<?= $listUrl ?>" class="adm-inline-form">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $rating['id'] ?>">
                                <button class="adm-icon-btn adm-icon-btn--danger" type="submit" title="Delete rating" aria-label="Delete rating" data-confirm="Delete this <?= (int) $rating['rating'] ?>-star rating by <?= e($rating['user_name']) ?>? The user will be able to rate the item again."><i class="bi bi-trash3" aria-hidden="true"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="adm-empty">
            <i class="bi bi-star" aria-hidden="true"></i>
            <h3>No ratings found</h3>
            <p><?= $where ? 'Try another search or filter.' : 'Ratings left by listeners will appear here.' ?></p>
            <?php if ($where): ?><a class="adm-btn adm-btn--sm" href="<?= $listUrl ?>">Reset filters</a><?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="adm-card__foot">
        <span class="adm-muted">Page <?= $page ?> of <?= $pages ?> · <?= $total ?> total</span>
        <?php admin_pagination($page, $pages, $listUrl); ?>
    </div>
</section>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
