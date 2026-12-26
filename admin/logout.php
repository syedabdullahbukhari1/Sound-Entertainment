<?php
/**
 * SOUND Admin — logout (POST + CSRF).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (!admin_is_post()) {
    adm_redirect(admin_is_logged_in() ? 'dashboard.php' : 'login.php');
}

if (verify_csrf()) {
    admin_logout_session();
    adm_flash('success', 'You have been signed out of the admin panel.');
} else {
    adm_flash('error', 'Your session expired before logout. Please try again.');
}

adm_redirect('login.php');
