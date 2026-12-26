<?php
/**
 * SOUND Admin — authentication, session handling and role-based access control.
 *
 * Roles:
 *   superadmin  full access, including settings.
 *   editor      catalogue, categories, reviews, ratings and media.
 *   moderator   users, reviews, ratings and own profile.
 */
declare(strict_types=1);

const ADMIN_IDLE_LIMIT = 7200; // 2 hours.

function admin_permissions(): array
{
    return [
        'superadmin' => ['dashboard', 'music', 'videos', 'artists', 'albums', 'genres', 'categories', 'users', 'reviews', 'ratings', 'media', 'settings', 'profile'],
        'editor'     => ['dashboard', 'music', 'videos', 'artists', 'albums', 'genres', 'categories', 'reviews', 'ratings', 'media', 'profile'],
        'moderator'  => ['dashboard', 'users', 'reviews', 'ratings', 'profile'],
    ];
}

/** @return array{id:int,name:string,username:string,email:string,role:string}|null */
function current_admin(): ?array
{
    $admin = $_SESSION['admin'] ?? null;

    return is_array($admin) ? $admin : null;
}

function admin_is_logged_in(): bool
{
    return current_admin() !== null;
}

function admin_login_session(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'id'       => (int) $admin['id'],
        'name'     => (string) $admin['name'],
        'username' => (string) $admin['username'],
        'email'    => (string) $admin['email'],
        'role'     => (string) $admin['role'],
    ];
    $_SESSION['admin_last_activity'] = time();
    unset($_SESSION['admin_login_attempts']);
}

function admin_logout_session(): void
{
    unset($_SESSION['admin'], $_SESSION['admin_last_activity']);
    session_regenerate_id(true);
}

function admin_can(string $module): bool
{
    $admin = current_admin();
    if (!$admin) {
        return false;
    }
    $allowed = admin_permissions()[$admin['role']] ?? [];

    return in_array($module, $allowed, true);
}

/** Require a signed-in, active administrator. */
function admin_require_login(): void
{
    $admin = current_admin();
    if (!$admin) {
        adm_flash('error', 'Please log in to open the admin panel.');
        adm_redirect('login.php');
    }

    $last = (int) ($_SESSION['admin_last_activity'] ?? 0);
    if ($last > 0 && (time() - $last) > ADMIN_IDLE_LIMIT) {
        admin_logout_session();
        adm_flash('error', 'Your admin session expired after two hours of inactivity. Please log in again.');
        adm_redirect('login.php');
    }

    // Refresh from the database so role or status changes apply immediately.
    $stmt = db()->prepare('SELECT id, name, username, email, role, status FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $admin['id']]);
    $fresh = $stmt->fetch();
    if (!$fresh || $fresh['status'] !== 'active') {
        admin_logout_session();
        adm_flash('error', 'This admin account is no longer active.');
        adm_redirect('login.php');
    }

    $_SESSION['admin'] = [
        'id'       => (int) $fresh['id'],
        'name'     => (string) $fresh['name'],
        'username' => (string) $fresh['username'],
        'email'    => (string) $fresh['email'],
        'role'     => (string) $fresh['role'],
    ];
    $_SESSION['admin_last_activity'] = time();
}

/** Require login and a specific permission; refuse with a flash message otherwise. */
function admin_require(string $module): void
{
    admin_require_login();
    if (!admin_can($module)) {
        adm_flash('error', 'You do not have permission to open that section.');
        adm_redirect('dashboard.php');
    }
}

/** Only signed-in admins can reach the login screen. */
function admin_require_guest(): void
{
    if (admin_is_logged_in()) {
        adm_redirect('dashboard.php');
    }
}

/** Reject GET requests on state-changing endpoints. */
function admin_require_post(): void
{
    if (!admin_is_post()) {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }
}

/** Verify CSRF for admin POST actions; redirects back with a flash on failure. */
function admin_verify_csrf(string $fallback): void
{
    if (!verify_csrf()) {
        adm_flash('error', 'Your session expired before the form was sent. Please try again.');
        adm_redirect($fallback);
    }
}
