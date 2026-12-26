<?php
/**
 * SOUND Admin — secure login.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

admin_require_guest();

$errors = [];
$identifier = '';
$flashes = adm_get_flashes();

if (admin_is_post()) {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $attempts = array_values(array_filter((array) ($_SESSION['admin_login_attempts'] ?? []), static fn($t): bool => is_int($t) && $t > time() - 600));
    $_SESSION['admin_login_attempts'] = $attempts;

    if (!verify_csrf()) {
        $errors[] = 'Your session expired before the form was sent. Please try again.';
    } elseif (count($attempts) >= 5) {
        $errors[] = 'Too many failed attempts. Wait a few minutes before trying again.';
    } elseif ($identifier === '' || $password === '') {
        $errors[] = 'Enter your admin email or username and your password.';
    } else {
        $stmt = db()->prepare('SELECT id, name, username, email, password_hash, role, status FROM admins WHERE email = ? OR username = ? LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $admin = $stmt->fetch();

        if ($admin && $admin['status'] === 'active' && password_verify($password, $admin['password_hash'])) {
            if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                $rehash = db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
                $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int) $admin['id']]);
            }
            db()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')->execute([(int) $admin['id']]);
            admin_login_session($admin);
            adm_flash('success', 'Welcome back, ' . trim($admin['name']) . '.');
            adm_redirect('dashboard.php');
        }

        if ($admin && $admin['status'] !== 'active') {
            $errors[] = 'This admin account is inactive. Contact a super admin.';
        } else {
            $attempts[] = time();
            $_SESSION['admin_login_attempts'] = $attempts;
            $errors[] = 'Those login details do not match an active admin account.';
        }
    }
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login — SOUND</title>
    <link rel="icon" type="image/svg+xml" href="<?= admin_asset('images/favicon.svg') ?>">
    <link rel="preload" href="<?= asset('vendor/fonts/Manrope-Variable.ttf') ?>" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="<?= asset('vendor/fonts/InstrumentSerif-Regular.ttf') ?>" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= admin_asset('css/admin.css') ?>">
</head>
<body class="admin-login-body">
<main class="adm-login">
    <section class="adm-login__visual" aria-hidden="true">
        <img src="<?= asset('img/editorial-hero-wide.jpg') ?>" alt="" width="1600" height="900">
        <span class="adm-login__shade"></span>
        <div class="adm-login__visual-copy">
            <p class="adm-login__kicker">SOUND Entertainment</p>
            <p class="adm-login__quote">The room behind <em>the sound.</em></p>
            <p class="adm-login__sub">Manage releases, artists and the people listening. One careful desk for the whole catalogue.</p>
        </div>
    </section>

    <section class="adm-login__panel">
        <div class="adm-login__box">
            <a class="adm-brand adm-brand--login" href="<?= url('index.php') ?>" aria-label="SOUND home">
                <span class="adm-brand__mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                <span class="adm-brand__word">SOUND</span>
                <span class="adm-brand__tag">Admin</span>
            </a>

            <p class="adm-login__eyebrow">Secure area</p>
            <h1>Welcome back.</h1>
            <p class="adm-login__lead">Sign in with your administrator account to open the dashboard.</p>

            <?php foreach ($flashes as $flash): ?>
                <div class="adm-flash adm-flash--<?= h($flash['type']) ?>" role="status">
                    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>" aria-hidden="true"></i>
                    <span><?= h($flash['message']) ?></span>
                </div>
            <?php endforeach; ?>

            <?php if ($errors): ?>
                <div class="adm-login__errors" role="alert">
                    <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                    <ul>
                        <?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="adm-login__form" method="post" action="<?= admin_url('login.php') ?>" novalidate>
                <?= csrf_field() ?>
                <div class="adm-field">
                    <label for="admin-identifier">Email or username</label>
                    <input id="admin-identifier" type="text" name="identifier" value="<?= h($identifier) ?>" placeholder="admin@sound.test" autocomplete="username" maxlength="190" required autofocus>
                </div>
                <div class="adm-field">
                    <label for="admin-password">Password</label>
                    <div class="adm-password">
                        <input id="admin-password" type="password" name="password" placeholder="Your password" autocomplete="current-password" maxlength="200" required>
                        <button type="button" data-toggle-password="admin-password" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <button class="adm-btn adm-btn--primary adm-btn--block" type="submit">Sign in to admin <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>

            <div class="adm-login__foot">
                <span><i class="bi bi-shield-lock" aria-hidden="true"></i> Protected by role-based access and session security.</span>
                <a href="<?= url('index.php') ?>">Back to SOUND <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </section>
</main>
<script src="<?= admin_asset('js/admin.js') ?>"></script>
</body>
</html>
