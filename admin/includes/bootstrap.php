<?php
/**
 * SOUND Admin — shared bootstrap.
 * Reuses the public application's config, database connection, session and
 * security headers, then loads admin-only functions and authentication.
 */
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/init.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/uploads.php';
require_once __DIR__ . '/auth.php';
