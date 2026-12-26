<?php
/**
 * SOUND — Sign out (POST only, CSRF protected).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('index.php');
}

if (!verify_csrf()) {
    flash('error', 'We could not sign you out. Please try again.');
    redirect('index.php');
}

unset($_SESSION['user']);
session_regenerate_id(true);
flash('success', 'You have been signed out. See you next time.');
redirect('index.php');
