<?php
/**
 * SOUND — Create an account.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_guest();

$errors = [];
$name = '';
$email = '';
$termsChecked = false;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $name = trim(preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')) ?? '');
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');
    $termsChecked = !empty($_POST['terms']);

    if (!verify_csrf()) {
        $errors[] = 'Your session expired before the form was sent. Please try again.';
    } else {
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $errors[] = 'Enter your name (between 2 and 80 characters).';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors[] = 'Enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Choose a password with at least 8 characters.';
        } elseif (strlen($password) > 72) {
            $errors[] = 'Use a password with no more than 72 characters.';
        }
        if ($confirm === '' || !hash_equals($password, $confirm)) {
            $errors[] = 'The two passwords do not match.';
        }
        if (!$termsChecked) {
            $errors[] = 'Please agree to the Terms & Conditions and Privacy Policy.';
        }

        if (!$errors) {
            $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'An account with that email already exists. Try logging in instead.';
            }
        }

        if (!$errors) {
            try {
                $username = unique_username($name, $email);
                $stmt = db()->prepare('INSERT INTO users (name, username, email, password_hash) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $username, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $userId = (int) db()->lastInsertId();

                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'    => $userId,
                    'name'  => $name,
                    'email' => $email,
                ];
                $firstName = explode(' ', $name)[0] ?: $name;
                flash('success', 'Welcome to SOUND, ' . $firstName . '. Your account is ready.');
                redirect('index.php');
            } catch (PDOException $exception) {
                error_log('[SOUND] Registration failed: ' . $exception->getMessage());
                $errors[] = 'We could not create your account just now. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create an account — SOUND';
$pageDescription = 'Create your free SOUND account and keep the catalogue close.';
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
                    <p class="auth-visual__quote">Pull up a chair. <em>Stay for the sound.</em></p>
                    <p class="auth-visual__copy">Create a free account and keep one careful home for new music, films and the artists behind them.</p>
                </div>
            </aside>

            <div class="auth-panel">
                <a class="brand auth-brand" href="<?= url('index.php') ?>" aria-label="SOUND — Home">
                    <span class="brand__mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                    <span class="brand__word">SOUND</span>
                </a>
                <p class="eyebrow">Join SOUND</p>
                <h1 class="auth-title">Create your account.</h1>
                <p class="auth-lead">It takes less than a minute. All you need is a name, an email and a password.</p>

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

                <form class="auth-form" method="post" action="<?= url('register.php') ?>" novalidate>
                    <?= csrf_field() ?>

                    <div class="form-field">
                        <label for="register-name">Full name</label>
                        <input id="register-name" type="text" name="name" value="<?= e($name) ?>" placeholder="Alex Morgan" autocomplete="name" maxlength="80" required>
                    </div>

                    <div class="form-field">
                        <label for="register-email">Email address</label>
                        <input id="register-email" type="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" autocomplete="email" inputmode="email" maxlength="190" required>
                    </div>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="register-password">Password <span class="form-hint">8+ characters</span></label>
                            <div class="password-wrap">
                                <input id="register-password" type="password" name="password" placeholder="Create a password" autocomplete="new-password" minlength="8" maxlength="72" required>
                                <button class="password-toggle" type="button" data-toggle-password="register-password" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                            </div>
                        </div>
                        <div class="form-field">
                            <label for="register-confirm">Confirm password</label>
                            <div class="password-wrap">
                                <input id="register-confirm" type="password" name="password_confirm" placeholder="Repeat password" autocomplete="new-password" minlength="8" maxlength="72" required>
                                <button class="password-toggle" type="button" data-toggle-password="register-confirm" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                            </div>
                        </div>
                    </div>

                    <label class="form-check">
                        <input type="checkbox" name="terms" value="1"<?= $termsChecked ? ' checked' : '' ?> required>
                        <span>I agree to the <a href="<?= url('terms.php') ?>">Terms &amp; Conditions</a> and the <a href="<?= url('privacy.php') ?>">Privacy Policy</a>.</span>
                    </label>

                    <button class="btn btn-sound-primary btn-block btn-auth" type="submit">Create account <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                </form>

                <p class="auth-switch">Already have an account? <a href="<?= url('login.php') ?>">Log in</a></p>
                <p class="auth-note"><i class="bi bi-shield-lock" aria-hidden="true"></i><span>Your password is stored as a secure hash. SOUND never stores or asks for card details.</span></p>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/auth-footer.php'; ?>
