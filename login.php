<?php
/**
 * SOUND — Log in.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_guest();

$errors = [];
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf()) {
        $errors[] = 'Your session expired before the form was sent. Please try again.';
    } else {
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if ($password === '') {
            $errors[] = 'Enter your password.';
        }

        if (!$errors) {
            $stmt = db()->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'    => (int) $user['id'],
                    'name'  => $user['name'],
                    'email' => $user['email'],
                ];
                $firstName = explode(' ', trim($user['name']))[0] ?: $user['name'];
                flash('success', 'Welcome back, ' . $firstName . '. Your catalogue is ready.');
                redirect('index.php');
            }

            $errors[] = 'That email and password do not match. Check them and try again.';
        }
    }
}

$pageTitle = 'Log in — SOUND';
$pageDescription = 'Log in to your SOUND account.';
$bodyClass = 'auth-page';

include __DIR__ . '/includes/auth-header.php';
?>
<section class="auth-section">
    <div class="container sound-container">
        <div class="auth-layout">
            <aside class="auth-visual" aria-hidden="true">
                <img src="<?= asset('img/editorial-hero-wide.jpg') ?>" alt="" width="1600" height="900">
                <span class="auth-visual__shade"></span>
                <div class="auth-visual__content">
                    <p class="eyebrow">SOUND Membership</p>
                    <p class="auth-visual__quote">Every great night has a <em>soundtrack.</em></p>
                    <p class="auth-visual__copy">Log in to keep your place close to the music, the films and the artists making both worth staying up for.</p>
                </div>
            </aside>

            <div class="auth-panel">
                <a class="brand auth-brand" href="<?= url('index.php') ?>" aria-label="SOUND — Home">
                    <span class="brand__mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                    <span class="brand__word">SOUND</span>
                </a>
                <p class="eyebrow">Welcome back</p>
                <h1 class="auth-title">Log in to SOUND.</h1>
                <p class="auth-lead">Pick up where you left off. Enter the email and password linked to your account.</p>

                <?php if ($errors): ?>
                    <div class="form-errors" role="alert">
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                        <div>
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <form class="auth-form" method="post" action="<?= url('login.php') ?>" novalidate>
                    <?= csrf_field() ?>

                    <div class="form-field<?= $errors && $email === '' ? ' has-error' : '' ?>">
                        <label for="login-email">Email address</label>
                        <input id="login-email" type="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" autocomplete="email" inputmode="email" maxlength="190" required>
                    </div>

                    <div class="form-field<?= $errors && isset($_POST['password']) && $_POST['password'] === '' ? ' has-error' : '' ?>">
                        <label for="login-password">Password</label>
                        <div class="password-wrap">
                            <input id="login-password" type="password" name="password" placeholder="Your password" autocomplete="current-password" required>
                            <button class="password-toggle" type="button" data-toggle-password="login-password" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>

                    <button class="btn btn-sound-primary btn-block btn-auth" type="submit">Log in <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                </form>

                <p class="auth-switch">New to SOUND? <a href="<?= url('register.php') ?>">Create an account</a></p>
                <p class="auth-note"><i class="bi bi-shield-lock" aria-hidden="true"></i><span>Your password is stored as a secure hash. SOUND never stores or asks for card details.</span></p>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/auth-footer.php'; ?>
