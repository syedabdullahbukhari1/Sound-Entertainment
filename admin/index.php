<?php
/**
 * SOUND Admin — entry point.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

adm_redirect(admin_is_logged_in() ? 'dashboard.php' : 'login.php');
