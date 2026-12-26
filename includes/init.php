<?php
/**
 * Shared bootstrap for every page and API endpoint.
 * Loads configuration, starts the session, sends baseline security headers
 * and checks that the database is reachable.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; media-src 'self'; font-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// The API returns its own JSON error payload instead of the HTML setup page.
$isApiRequest = str_contains(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/api/');

try {
    db();
} catch (Throwable $exception) {
    error_log('[SOUND] Database connection failed: ' . $exception->getMessage());
    http_response_code(503);
    if ($isApiRequest) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'The catalogue is temporarily unavailable.']);
        exit;
    }
    include __DIR__ . '/db-error.php';
    exit;
}
