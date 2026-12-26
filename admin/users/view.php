<?php
/**
 * SOUND Admin — view and edit a registered user.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('users');
$pdo = db();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    adm_flash('error', 'That user could not be found.');
    adm_redirect('users/');
}

$errors = [];
$form = [
    'name'     => (string) $user['name'],
    'username' => (string) ($user['username'] ?? ''),
    'email'    => (string) $user['email'],
    'phone'    => (string) ($user['phone'] ?? ''),
    'address'  => (string) ($user['address'] ?? ''),
    'status'   => (string) $user['status'],
];

if (admin_is_post()) {
    $form = [
        'name'     => trim(preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')) ?? ''),
        'username' => strtolower(trim((string) ($_POST['username'] ?? ''))),
        'email'    => strtolower(trim((string) ($_POST['email'] ?? ''))),
        'phone'    => trim((string) ($_POST['phone'] ?? '')),
        'address'  => trim((string) ($_POST['address'] ?? '')),
        'status'   => (string) ($_POST['status'] ?? 'active'),
    ];
    $newPassword = (string) ($_POST['new_password'] ?? '');

    if (!verify_csrf()) { $errors[] = 'Your session expired before the form was sent. Please try again.'; }
    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 80) { $errors[] = 'Full name must be between 2 and 80 characters.'; }
    if (!preg_match('/^[a-z0-9._-]{3,60}$/', $form['username'])) { $errors[] = 'Username must be 3–60 characters using letters, numbers, dots, dashes or underscores.'; }
    if ($form['email'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 190) { $errors[] = 'Enter a valid email address.'; }
    if ($form['phone'] !== '' && mb_strlen($form['phone']) > 30) { $errors[] = 'Phone number must be 30 characters or fewer.'; }
    if ($form['address'] !== '' && mb_strlen($form['address']) > 255) { $errors[] = 'Address must be 255 characters or fewer.'; }
    if (!in_array($form['status'], ['active', 'inactive'], true)) { $errors[] = 'Choose a valid account status.'; }
    if ($newPassword !== '' && (strlen($newPassword) < 8 || strlen($newPassword) > 72)) { $errors[] = 'A new password must be between 8 and 72 characters. Leave it empty to keep the current password.'; }

    if (!$errors) {
        $dup = $pdo->prepare('SELECT id FROM users WHERE (LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?)) AND id <> ? LIMIT 1');
        $dup->execute([$form['email'], $form['username'], $id]);
        if ($dup->fetch()) {
            $errors[] = 'Another account already uses that email or username.';
        }
    }

    if (!$errors) {
        try {
            $hashSql = '';
            $params = [$form['name'], $form['username'], $form['email'], $form['phone'] !== '' ? $form['phone'] : null, $form['address'] !== '' ? $form['address'] : null, $form['status']];
            if ($newPassword !== '') {
                $hashSql = ', password_hash = ?';
                $params[] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
            $params[] = $id;
            $pdo->prepare('UPDATE users SET name = ?, username = ?, email = ?, phone = ?, address = ?, status = ?' . $hashSql . ' WHERE id = ?')->execute($params);
            adm_flash('success', 'Profile for “' . $form['name'] . '” was updated' . ($newPassword !== '' ? ' and the password was reset.' : '.'));
            adm_redirect('users/view.php?id=' . $id);
        } catch (PDOException $exception) {
            error_log('[SOUND Admin] User update failed: ' . $exception->getMessage());
            $errors[] = 'The user could not be saved. Please try again.';
        }
    }
}

$stmt = $pdo->prepare('SELECT content_type, content_id, rating, created_at FROM ratings WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$stmt->execute([$id]);
$ratings = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT id, content_type, content_id, status, created_at FROM reviews WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$stmt->execute([$id]);
$reviews = $stmt->fetchAll();
[$currentStatusLabel, $currentStatusTone] = admin_badge($user['status']);

$adminTitle = 'User Profile';
$adminPage = 'users';
$adminEyebrow = 'Management';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="adm-form-head">
    <a class="adm-back" href="<?= admin_url('users/') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to users</a>
    <h2><?= e($user['name']) ?></h2>
</div>

<?php if ($errors): ?>
    <div class="adm-errors" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><div><strong>Please fix the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div>
<?php endif; ?>

<div class="adm-form__layout">
    <div class="adm-form__main">
        <form class="adm-form" method="post" action="<?= admin_url('users/view.php?id=' . $id) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Account details</h2><p class="adm-card__sub">Update the listener profile used on the public site.</p></div></header>
                <div class="adm-form__body">
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="name">Full name <span class="adm-req">*</span></label>
                            <input id="name" type="text" name="name" value="<?= e($form['name']) ?>" maxlength="80" required>
                        </div>
                        <div class="adm-field">
                            <label for="username">Username <span class="adm-req">*</span></label>
                            <input id="username" type="text" name="username" value="<?= e($form['username']) ?>" maxlength="60" pattern="[a-zA-Z0-9._\-]{3,60}" required>
                            <small class="adm-hint">Letters, numbers, dots, dashes or underscores.</small>
                        </div>
                    </div>
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="email">Email address <span class="adm-req">*</span></label>
                            <input id="email" type="email" name="email" value="<?= e($form['email']) ?>" maxlength="190" required>
                        </div>
                        <div class="adm-field">
                            <label for="phone">Phone number</label>
                            <input id="phone" type="text" name="phone" value="<?= e($form['phone']) ?>" maxlength="30" placeholder="+44 7700 900000">
                        </div>
                    </div>
                    <div class="adm-field">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="2" maxlength="255" placeholder="Street, city, country"><?= e($form['address']) ?></textarea>
                    </div>
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="status">Account status</label>
                            <select id="status" name="status">
                                <option value="active"<?= $form['status'] === 'active' ? ' selected' : '' ?>>Active</option>
                                <option value="inactive"<?= $form['status'] === 'inactive' ? ' selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="adm-field">
                            <label for="new_password">Reset password</label>
                            <input id="new_password" type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Leave empty to keep current">
                            <small class="adm-hint">8–72 characters. Stored as a one-way hash.</small>
                        </div>
                    </div>
                </div>
                <div class="adm-form__actions adm-form__actions--row">
                    <button class="adm-btn adm-btn--primary" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> Save changes</button>
                    <a class="adm-btn adm-btn--ghost" href="<?= admin_url('users/') ?>">Cancel</a>
                </div>
            </section>
        </form>

        <section class="adm-card">
            <header class="adm-card__head"><div><h2>Recent reviews</h2><p class="adm-card__sub">Last 5 reviews written by this listener.</p></div><?php if (admin_can('reviews')): ?><a class="adm-card__link" href="<?= admin_url('reviews/?q=' . rawurlencode($user['username'] ?: $user['name'])) ?>">Moderate <i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php endif; ?></header>
            <?php if ($reviews): ?>
                <div class="adm-table-wrap"><table class="adm-table"><thead><tr><th>Item</th><th>Status</th><th>Date</th></tr></thead><tbody>
                <?php foreach ($reviews as $review): ?><?php [$l, $t] = admin_badge($review['status']); ?>
                    <tr><td><?= e(admin_content_label($review['content_type'], (int) $review['content_id'], $pdo)) ?></td><td><span class="adm-badge adm-badge--<?= $t ?>"><?= e($l) ?></span></td><td class="adm-nowrap"><?= e(admin_date($review['created_at'], true)) ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
            <?php else: ?><div class="adm-empty adm-empty--compact"><p>No reviews yet.</p></div><?php endif; ?>
        </section>
    </div>

    <aside class="adm-form__side">
        <section class="adm-card">
            <header class="adm-card__head"><div><h2>Summary</h2></div></header>
            <div class="adm-form__body">
                <div class="adm-profile-card">
                    <span class="adm-avatar adm-avatar--lg" aria-hidden="true"><?= e(initial($user['name'])) ?></span>
                    <div><strong><?= e($user['name']) ?></strong><small>@<?= e($user['username'] ?: 'user') ?></small><span class="adm-badge adm-badge--<?= $currentStatusTone ?>"><?= e($currentStatusLabel) ?></span></div>
                </div>
                <dl class="adm-meta">
                    <div><dt>User ID</dt><dd>#<?= $id ?></dd></div>
                    <div><dt>Registered</dt><dd><?= e(admin_date($user['created_at'], true)) ?></dd></div>
                    <div><dt>Email</dt><dd class="adm-break"><?= e($user['email']) ?></dd></div>
                    <div><dt>Phone</dt><dd><?= e($user['phone'] ?: '—') ?></dd></div>
                    <div><dt>Address</dt><dd><?= e($user['address'] ?: '—') ?></dd></div>
                </dl>
                <?php if ($ratings): ?>
                    <p class="adm-eyebrow adm-eyebrow--tight">Latest ratings</p>
                    <ul class="adm-mini-list">
                        <?php foreach ($ratings as $rating): ?>
                            <li><span><?= e(admin_content_label($rating['content_type'], (int) $rating['content_id'], $pdo)) ?></span><strong><?= (int) $rating['rating'] ?> <i class="bi bi-star-fill" aria-hidden="true"></i></strong></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
        <?php if (admin_can('users')): ?>
            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Account actions</h2></div></header>
                <div class="adm-form__body adm-form__stack">
                    <form method="post" action="<?= admin_url('users/') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <button class="adm-btn adm-btn--block" type="submit"><i class="bi <?= $user['status'] === 'active' ? 'bi-pause-circle' : 'bi-play-circle' ?>" aria-hidden="true"></i> <?= $user['status'] === 'active' ? 'Deactivate account' : 'Activate account' ?></button>
                    </form>
                    <form method="post" action="<?= admin_url('users/') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <button class="adm-btn adm-btn--danger adm-btn--block" type="submit" data-confirm="Delete &quot;<?= e($user['name']) ?>&quot; and all their reviews and ratings? This cannot be undone."><i class="bi bi-trash3" aria-hidden="true"></i> Delete account</button>
                    </form>
                </div>
            </section>
        <?php endif; ?>
    </aside>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
