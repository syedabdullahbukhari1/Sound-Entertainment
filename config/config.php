<?php
/**
 * SOUND — application configuration.
 *
 * Default values match a standard XAMPP install (MySQL on localhost, user root,
 * empty password). Change them here if your environment is different.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'sound_db');
define('DB_USER', 'root');
define('DB_PASS', '');

define('SITE_NAME', 'SOUND');
define('SITE_TAGLINE', 'Discover Music. Experience Movies.');

/*
 * Work out the URL path the app is served from. This keeps links working both
 * under XAMPP (http://localhost/Entertainment%20Website/) and with PHP's
 * built-in server (php -S 127.0.0.1:8000) from the project folder.
 */
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : '';
$appRoot = realpath(APP_ROOT);
$basePath = '';
if ($docRoot && $appRoot) {
    $docNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
    $appNorm = rtrim(str_replace('\\', '/', $appRoot), '/');
    if ($docNorm !== '' && stripos($appNorm, $docNorm) === 0) {
        $relative = trim(substr($appNorm, strlen($docNorm)), '/');
        if ($relative !== '') {
            $basePath = '/' . implode('/', array_map('rawurlencode', explode('/', $relative)));
        }
    }
}
define('BASE_URL', $basePath);

/**
 * Shared PDO connection.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}
