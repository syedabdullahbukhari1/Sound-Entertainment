<?php
/**
 * SOUND Admin — review moderation. Approve, reject or delete reviews.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('reviews');
$pdo = db();

if (admin_is_post()) {
    admin_verify_csrf('reviews/');
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, status FROM reviews WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $review = $stmt->fetch();

    if (!$review) {
        adm_flash('error', 'That review no longer exists.');
    } elseif (in_array($action, ['approve', 'reject'], true)) {
        $newStatus = $action === 'approve' ? 'approved' : 'rejected';
        $pdo->prepare('UPDATE reviews SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
        adm_flash('success', 'Review #' . $id . ' was ' . $newStatus . '.');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
        adm_flash('success', 'Review #' . $id . ' was deleted.');
    } else {
        adm_flash('error', 'Unknown review action.');
    }
    adm_redirect('reviews/');
}

$q = trim((string) ($_GET['q'] ?? ''));
$typeFilter = (string) ($_GET['type'] ?? '');
$statusFilter = (string) ($_GET['status'] ?? '');
$sort = (string) ($_GET['sort'] ?? 'newest');
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 8;

if (!in_array($typeFilter, ['song', 'video'], true)) { $typeFilter = ''; }
if (!in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) { $statusFilter = ''; }
$sortMap = ['newest' => 'r.created_at DESC, r.id DESC', 'oldest' => 'r.created_at ASC, r.id ASC'];
$sort = isset($sortMap[$sort]) ? $sort : 'newest';

$where = [];
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(u.username LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR r.body LIKE ? OR (r.content_type = \'song\' AND r.content_id IN (SELECT id FROM songs WHERE title LIKE ?)) OR (r.content_type = \'video\' AND r.content_id IN (SELECT id FROM videos WHERE title LIKE ?)))';
    array_push($params, $like, $like, $like, $like, $like, $like);
}
if ($typeFilter !== '') { $where[] = 'r.content_type = ?'; $params[] = $typeFilter; }
if ($statusFilter !== '') { $where[] = 'r.status = ?'; $params[] = $statusFilter; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM reviews r JOIN users u ON u.id = r.user_id' . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT r.*, u.name AS user_name, u.username, u.email,
        (SELECT s.title FROM songs s WHERE r.content_type = \'song\' AND s.id = r.content_id) AS song_title,
        (SELECT ar.name FROM songs s JOIN artists ar ON ar.id = s.artist_id WHERE r.content_type = \'song\' AND s.id = r.content_id) AS song_artist,
        (SELECT v.title FROM videos v WHERE r.content_type = \'video\' AND v.id = r.content_id) AS video_title,
        (SELECT v.slug FROM videos v WHERE r.content_type = \'video\' AND v.id = r.content_id) AS video_slug,
        (SELECT ar.name FROM videos v JOIN artists ar ON ar.id = v.artist_id WHERE r.content_type = \'video\' AND v.id = r.content_id) AS video_artist,
        (SELECT rt.rating FROM ratings rt WHERE rt.user_id = r.user_id AND rt.content_type = r.content_type AND rt.content_id = r.content_id LIMIT 1) AS user_rating
        FROM reviews r JOIN users u ON u.id = r.user_id' . $whereSql . ' ORDER BY ' . $sortMap[$sort] . ' LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $value) { $stmt->bindValue($i++, $value); }
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i, $offset, PDO::PARAM_INT);
$stmt->execute();
$reviews = $stmt->fetchAll();

$pendingTotal = (int) $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();
$listUrl = admin_url('reviews/');
$adminTitle = 'Reviews';
$adminPage = 'reviews';
$adminEyebrow = 'Management';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-page-head">
    <div>
        <p class="adm-page-head__count"><strong><?= $total ?></strong> <?= $total === 1 ? 'review' : 'reviews' ?> <?= $where ? 'match your filters' : 'in total' ?> · <strong><?= $pendingTotal ?></strong> pending</p>
        <p class="adm-page-head__hint">Approve reviews to show them on the public song and video pages, reject unsuitable ones, or delete them permanently.</p>
    </div>
    <?php if ($pendingTotal > 0): ?><a class="adm-btn adm-btn--primary" href="<?= admin_url('reviews/?status=pending') ?>"><i class="bi bi-clock-history" aria-hidden="true"></i> Review pending (<?= $pendingTotal ?>)</a><?php endif; ?>
</div>

<form class="adm-toolbar" method="get" action="<?= $listUrl ?>">
    <div class="adm-toolbar__search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search username, email, title or text…" aria-label="Search reviews">
    </div>
    <select name="type" class="adm-select" aria-label="Filter by content type">
        <option value="">Music &amp; videos</option>
        <option value="song"<?= $typeFilter === 'song' ? ' selected' : '' ?>>Music only</option>
        <option value="video"<?= $typeFilter === 'video' ? ' selected' : '' ?>>Videos only</option>
    </select>
    <select name="status" class="adm-select" aria-label="Filter by review status">
        <option value="">All status</option>
        <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $statusFilter === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sort" class="adm-select" aria-label="Sort reviews">
        <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Newest first</option>
        <option value="oldest"<?= $sort === 'oldest' ? ' selected' : '' ?>>Oldest first</option>
    </select>
    <button class="adm-btn adm-btn--primary adm-btn--sm" type="submit">Apply</button>
    <?php if ($where || $sort !== 'newest'): ?><a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?= $listUrl ?>">Reset</a><?php endif; ?>
</form>

<?php if ($reviews): ?>
    <div class="adm-review-list">
        <?php foreach ($reviews as $review): ?>
            <?php
            [$statusLabel, $statusTone] = admin_badge($review['status']);
            $isSong = $review['content_type'] === 'song';
            $itemTitle = $isSong ? ($review['song_title'] ?: 'Deleted song #' . (int) $review['content_id']) : ($review['video_title'] ?: 'Deleted video #' . (int) $review['content_id']);
            $itemArtist = $isSong ? $review['song_artist'] : $review['video_artist'];
            ?>
            <article class="adm-card adm-review">
                <header class="adm-review__head">
                    <div class="adm-user-cell">
                        <span class="adm-avatar adm-avatar--sm" aria-hidden="true"><?= e(initial($review['user_name'])) ?></span>
                        <span><strong><?= e($review['user_name']) ?></strong><small>@<?= e($review['username'] ?: 'user') ?> · <?= e($review['email']) ?></small></span>
                    </div>
                    <div class="adm-review__badges">
                        <span class="adm-badge adm-badge--muted"><i class="bi <?= $isSong ? 'bi-music-note-beamed' : 'bi-camera-video' ?>" aria-hidden="true"></i> <?= $isSong ? 'Music' : 'Video' ?></span>
                        <span class="adm-badge adm-badge--<?= $statusTone ?>"><?= e($statusLabel) ?></span>
                    </div>
                </header>
                <div class="adm-review__body">
                    <p class="adm-review__item"><a href="<?= $isSong ? url('song.php?id=' . (int) $review['content_id']) : url('video.php?slug=' . rawurlencode((string) $review['video_slug'])) ?>" target="_blank" rel="noopener"><?= e($itemTitle) ?></a> <span aria-hidden="true">·</span> <?= e($itemArtist ?: 'Unknown artist') ?></p>
                    <blockquote><?= nl2br(e($review['body'])) ?></blockquote>
                </div>
                <footer class="adm-review__foot">
                    <div class="adm-review__meta">
                        <span><i class="bi bi-calendar3" aria-hidden="true"></i> <?= e(admin_date($review['created_at'], true)) ?></span>
                        <?php if ($review['user_rating'] !== null): ?><span class="adm-stars"><?= (int) $review['user_rating'] ?> <i class="bi bi-star-fill" aria-hidden="true"></i></span><?php else: ?><span class="adm-muted">No rating given</span><?php endif; ?>
                    </div>
                    <div class="adm-review__actions">
                        <?php if ($review['status'] !== 'approved'): ?>
                            <form method="post" action="<?= $listUrl ?>" class="adm-inline-form">
                                <?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
                                <button class="adm-btn adm-btn--sm adm-btn--primary" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> Approve</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($review['status'] !== 'rejected'): ?>
                            <form method="post" action="<?= $listUrl ?>" class="adm-inline-form">
                                <?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
                                <button class="adm-btn adm-btn--sm" type="submit" data-confirm="Reject this review? It will be hidden from the public site."><i class="bi bi-x-circle" aria-hidden="true"></i> Reject</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= $listUrl ?>" class="adm-inline-form">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
                            <button class="adm-btn adm-btn--sm adm-btn--danger" type="submit" data-confirm="Delete this review permanently? This cannot be undone."><i class="bi bi-trash3" aria-hidden="true"></i> Delete</button>
                        </form>
                    </div>
                </footer>
            </article>
        <?php endforeach; ?>
    </div>
    <?php admin_pagination($page, $pages, $listUrl); ?>
<?php else: ?>
    <section class="adm-card">
        <div class="adm-empty">
            <i class="bi bi-chat-square-quote" aria-hidden="true"></i>
            <h3>No reviews found</h3>
            <p><?= $where ? 'Try another search, type or status.' : 'Reviews submitted by listeners will appear here for moderation.' ?></p>
            <?php if ($where): ?><a class="adm-btn adm-btn--sm" href="<?= $listUrl ?>">Reset filters</a><?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
