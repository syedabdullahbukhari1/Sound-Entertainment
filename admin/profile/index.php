<?php
/**
 * SOUND Admin — edit your own administrator profile and password.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

admin_require('profile');
$pdo = db();
$admin = current_admin();

$stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
$stmt->execute([(int) $admin['id']]);
$row = $stmt->fetch();
if (!$row) {
    admin_logout_session();
    adm_redirect('login.php');
}

$errors = [];
$form = ['name' => (string) $row['name'], 'username' => (string) $row['username'], 'email' => (string) $row['email']];

if (admin_is_post()) {
    $form = [
        'name'     => trim(preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')) ?? ''),
        'username' => strtolower(trim((string) ($_POST['username'] ?? ''))),
        'email'    => strtolower(trim((string) ($_POST['email'] ?? ''))),
    ];
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!verify_csrf()) { $errors[] = 'Your session expired before the form was sent. Please try again.'; }
    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 100) { $errors[] = 'Full name must be between 2 and 100 characters.'; }
    if (!preg_match('/^[a-z0-9._-]{3,60}$/', $form['username'])) { $errors[] = 'Username must be 3–60 characters using letters, numbers, dots, dashes or underscores.'; }
    if ($form['email'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 190) { $errors[] = 'Enter a valid email address.'; }

    if (!$errors) {
        $dup = $pdo->prepare('SELECT id FROM admins WHERE (LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?)) AND id <> ? LIMIT 1');
        $dup->execute([$form['email'], $form['username'], (int) $row['id']]);
        if ($dup->fetch()) { $errors[] = 'Another admin account already uses that email or username.'; }
    }

    $changePassword = ($newPassword !== '' || $confirmPassword !== '' || $currentPassword !== '');
    if ($changePassword) {
        if (!password_verify($currentPassword, $row['password_hash'])) {
            $errors[] = 'Your current password is not correct.';
        }
        if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            $errors[] = 'The new password must be between 8 and 72 characters.';
        }
        if (!hash_equals($newPassword, $confirmPassword)) {
            $errors[] = 'The new password and its confirmation do not match.';
        }
    }

    if (!$errors) {
        try {
            if ($changePassword) {
                $pdo->prepare('UPDATE admins SET name = ?, username = ?, email = ?, password_hash = ? WHERE id = ?')
                    ->execute([$form['name'], $form['username'], $form['email'], password_hash($newPassword, PASSWORD_DEFAULT), (int) $row['id']]);
            } else {
                $pdo->prepare('UPDATE admins SET name = ?, username = ?, email = ? WHERE id = ?')
                    ->execute([$form['name'], $form['username'], $form['email'], (int) $row['id']]);
            }
            $_SESSION['admin']['name'] = $form['name'];
            $_SESSION['admin']['username'] = $form['username'];
            $_SESSION['admin']['email'] = $form['email'];
            adm_flash('success', 'Your admin profile was updated' . ($changePassword ? ' and your password was changed.' : '.'));
            adm_redirect('profile/');
        } catch (PDOException $exception) {
            error_log('[SOUND Admin] Profile update failed: ' . $exception->getMessage());
            $errors[] = 'Your profile could not be saved. Please try again.';
        }
    }
}

$adminTitle = 'Admin Profile';
$adminPage = 'profile';
$adminEyebrow = 'System';
include dirname(__DIR__) . '/includes/header.php';
?>

<?php if ($errors): ?>
    <div class="adm-errors" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><div><strong>Please fix the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div>
<?php endif; ?>

<div class="adm-form__layout">
    <div class="adm-form__main">
        <form class="adm-form" method="post" action="<?= admin_url('profile/') ?>" novalidate>
            <?= csrf_field() ?>
            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Profile details</h2><p class="adm-card__sub">Your name and sign-in email inside the admin panel.</p></div></header>
                <div class="adm-form__body">
                    <div class="adm-field">
                        <label for="name">Full name <span class="adm-req">*</span></label>
                        <input id="name" type="text" name="name" value="<?= e($form['name']) ?>" maxlength="100" required>
                    </div>
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="username">Username <span class="adm-req">*</span></label>
                            <input id="username" type="text" name="username" value="<?= e($form['username']) ?>" maxlength="60" pattern="[a-zA-Z0-9._\-]{3,60}" required>
                        </div>
                        <div class="adm-field">
                            <label for="email">Email address <span class="adm-req">*</span></label>
                            <input id="email" type="email" name="email" value="<?= e($form['email']) ?>" maxlength="190" required>
                        </div>
                    </div>
                </div>
            </section>

            <section class="adm-card">
                <header class="adm-card__head"><div><h2>Change password</h2><p class="adm-card__sub">Leave all three fields empty to keep your current password.</p></div></header>
                <div class="adm-form__body">
                    <div class="adm-field">
                        <label for="current_password">Current password</label>
                        <input id="current_password" type="password" name="current_password" autocomplete="current-password" maxlength="200">
                    </div>
                    <div class="adm-grid-2 adm-grid-2--form">
                        <div class="adm-field">
                            <label for="new_password">New password</label>
                            <input id="new_password" type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="At least 8 characters">
                        </div>
                        <div class="adm-field">
                            <label for="confirm_password">Confirm new password</label>
                            <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="Repeat new password">
                        </div>
                    </div>
                    <p class="adm-hint adm-hint--block"><i class="bi bi-shield-lock" aria-hidden="true"></i> Passwords are stored only as secure hashes created by PHP’s password_hash().</p>
                </div>
                <div class="adm-form__actions adm-form__actions--row">
                    <button class="adm-btn adm-btn--primary" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> Save profile</button>
                    <a class="adm-btn adm-btn--ghost" href="<?= admin_url('dashboard.php') ?>">Cancel</a>
                </div>
            </section>
        </form>
    </div>

    <aside class="adm-form__side">
        <section class="adm-card">
            <header class="adm-card__head"><div><h2>Account</h2></div></header>
            <div class="adm-form__body">
                <div class="adm-profile-card">
                    <span class="adm-avatar adm-avatar--lg" aria-hidden="true"><?= e(initial($row['name'])) ?></span>
                    <div><strong><?= e($row['name']) ?></strong><small>@<?= e($row['username']) ?></small><span class="adm-badge adm-badge--ok"><?= e(admin_role_label($row['role'])) ?></span></div>
                </div>
                <dl class="adm-meta">
                    <div><dt>Admin ID</dt><dd>#<?= (int) $row['id'] ?></dd></div>
                    <div><dt>Role</dt><dd><?= e(admin_role_label($row['role'])) ?></dd></div>
                    <div><dt>Email</dt><dd class="adm-break"><?= e($row['email']) ?></dd></div>
                    <div><dt>Last login</dt><dd><?= e(admin_date($row['last_login_at'], true)) ?></dd></div>
                    <div><dt>Account created</dt><dd><?= e(admin_date($row['created_at'], true)) ?></dd></div>
                </dl>
                <p class="adm-hint adm-hint--block">Your role controls which sections of the admin panel you can open. Contact a super admin if your role needs to change.</p>
            </div>
        </section>
    </aside>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
