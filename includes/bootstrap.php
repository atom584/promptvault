<?php
declare(strict_types=1);

$GLOBALS['app_config'] = require __DIR__ . '/../config/config.php';

require_once __DIR__ . '/helpers.php';

date_default_timezone_set((string) app_config('timezone', 'UTC'));
mb_internal_encoding('UTF-8');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/repository.php';
require_once __DIR__ . '/auth.php';

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

start_secure_session();
