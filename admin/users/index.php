<?php
/**
 * SOUND Admin — registered users list with search, status filter and actions.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('users');
$pdo = db();

if (admin_is_post()) {
    admin_verify_csrf('users/');
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, name, status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $target = $stmt->fetch();

    if (!$target) {
        adm_flash('error', 'That user no longer exists.');
    } elseif ($action === 'toggle') {
        $newStatus = $target['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
        adm_flash('success', $target['name'] . ' is now ' . $newStatus . '.');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        adm_flash('success', 'User “' . $target['name'] . '” was deleted along with their reviews and ratings.');
    } else {
        adm_flash('error', 'Unknown user action.');
    }
    adm_redirect('users/');
}

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? '');
$sort = (string) ($_GET['sort'] ?? 'newest');
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 8;

if (!in_array($statusFilter, ['active', 'inactive'], true)) { $statusFilter = ''; }
$sortMap = [
    'newest' => 'u.created_at DESC, u.id DESC',
    'oldest' => 'u.created_at ASC, u.id ASC',
    'name'   => 'u.name ASC',
];
$sort = isset($sortMap[$sort]) ? $sort : 'newest';

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($statusFilter !== '') { $where[] = 'u.status = ?'; $params[] = $statusFilter; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM users u' . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT u.*,(SELECT COUNT(*) FROM reviews r WHERE r.user_id = u.id) AS reviews_count,
        (SELECT COUNT(*) FROM ratings rt WHERE rt.user_id = u.id) AS ratings_count
        FROM users u' . $whereSql . ' ORDER BY ' . $sortMap[$sort] . ' LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$i = 1;
foreach ($params as $value) { $stmt->bindValue($i++, $value); }
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i, $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll();

$listUrl = admin_url('users/');
$adminTitle = 'Users';
$adminPage = 'users';
$adminEyebrow = 'Management';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-page-head">
    <div>
        <p class="adm-page-head__count"><strong><?= $total ?></strong> registered <?= $total === 1 ? 'user' : 'users' ?> <?= $where ? 'match your filters' : 'in total' ?></p>
        <p class="adm-page-head__hint">Search listener accounts, open a profile to edit details, or activate and deactivate access.</p>
    </div>
</div>

<form class="adm-toolbar" method="get" action="<?= $listUrl ?>">
    <div class="adm-toolbar__search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, username, email or phone…" aria-label="Search users">
    </div>
    <select name="status" class="adm-select" aria-label="Filter by status">
        <option value="">All status</option>
        <option value="active"<?= $statusFilter === 'active' ? ' selected' : '' ?>>Active</option>
        <option value="inactive"<?= $statusFilter === 'inactive' ? ' selected' : '' ?>>Inactive</option>
    </select>
    <select name="sort" class="adm-select" aria-label="Sort users">
        <?php foreach (['newest' => 'Newest first', 'oldest' => 'Oldest first', 'name' => 'Name A–Z'] as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="adm-btn adm-btn--primary adm-btn--sm" type="submit">Apply</button>
    <?php if ($where || $sort !== 'newest'): ?><a class="adm-btn adm-btn--ghost adm-btn--sm" href="<?= $listUrl ?>">Reset</a><?php endif; ?>
</form>

<section class="adm-card">
    <?php if ($users): ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>User</th><th>Email</th><th>Phone</th><th>Joined</th><th>Activity</th><th>Status</th><th class="adm-td-actions">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <?php [$statusLabel, $statusTone] = admin_badge($user['status']); ?>
                    <tr>
                        <td>
                            <a class="adm-row-main" href="<?= admin_url('users/view.php?id=' . (int) $user['id']) ?>">
                                <span class="adm-avatar adm-avatar--sm" aria-hidden="true"><?= e(initial($user['name'])) ?></span>
                                <span><strong><?= e($user['name']) ?></strong><small><?= e($user['username'] ? '@' . $user['username'] : 'No username') ?></small></span>
                            </a>
                        </td>
                        <td class="adm-muted adm-break"><?= e($user['email']) ?></td>
                        <td class="adm-nowrap"><?= e($user['phone'] ?: '—') ?></td>
                        <td class="adm-nowrap"><?= e(admin_date($user['created_at'])) ?></td>
                        <td><small><?= (int) $user['reviews_count'] ?> reviews · <?= (int) $user['ratings_count'] ?> ratings</small></td>
                        <td><span class="adm-badge adm-badge--<?= $statusTone ?>"><?= e($statusLabel) ?></span></td>
                        <td class="adm-td-actions">
                            <a class="adm-icon-btn" href="<?= admin_url('users/view.php?id=' . (int) $user['id']) ?>" title="View / edit user" aria-label="View <?= e($user['name']) ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                            <form method="post" action="<?= $listUrl ?>" class="adm-inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                <button class="adm-icon-btn" type="submit" title="<?= $user['status'] === 'active' ? 'Deactivate account' : 'Activate account' ?>" aria-label="<?= $user['status'] === 'active' ? 'Deactivate' : 'Activate' ?> <?= e($user['name']) ?>"><i class="bi <?= $user['status'] === 'active' ? 'bi-pause-circle' : 'bi-play-circle' ?>" aria-hidden="true"></i></button>
                            </form>
                            <form method="post" action="<?= $listUrl ?>" class="adm-inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                <button class="adm-icon-btn adm-icon-btn--danger" type="submit" title="Delete user" aria-label="Delete <?= e($user['name']) ?>" data-confirm="Delete &quot;<?= e($user['name']) ?>&quot;? Their reviews and ratings will also be removed. This cannot be undone."><i class="bi bi-trash3" aria-hidden="true"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="adm-empty">
            <i class="bi bi-person-badge" aria-hidden="true"></i>
            <h3>No users found</h3>
            <p><?= $where ? 'Try a different search or status filter.' : 'Registered listeners will appear here.' ?></p>
            <?php if ($where): ?><a class="adm-btn adm-btn--sm" href="<?= $listUrl ?>">Reset filters</a><?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="adm-card__foot">
        <span class="adm-muted">Page <?= $page ?> of <?= $pages ?> · <?= $total ?> total</span>
        <?php admin_pagination($page, $pages, $listUrl); ?>
    </div>
</section>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
