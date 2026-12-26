<?php
/**
 * SOUND — Friendly 404 page.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

http_response_code(404);
render_not_found();
