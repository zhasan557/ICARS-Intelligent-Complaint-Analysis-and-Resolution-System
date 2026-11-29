<?php
declare(strict_types=1);
/**
 * ICARS application initialization. Every page and API endpoint starts with:
 *     require_once dirname(__DIR__, N) . '/includes/app_init.php';
 * API endpoints define('ICARS_API', true) BEFORE requiring this file.
 */
if (defined('ICARS_APP_INITIALIZED')) {
    return;
}
define('ICARS_APP_INITIALIZED', true);
define('ICARS_ROOT', dirname(__DIR__));

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('ICARS requires PHP 8.1 or newer.');
}

foreach (['pdo_mysql', 'mbstring', 'fileinfo'] as $ext) {
    if (!extension_loaded($ext)) {
        http_response_code(500);
        exit("ICARS requires the PHP extension '$ext'. Enable it in php.ini (XAMPP: extension=$ext) and restart Apache.");
    }
}

require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/errors.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/response.php';
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/users.php';
require_once __DIR__ . '/uploads.php';
require_once __DIR__ . '/complaints.php';
require_once __DIR__ . '/complaint_admin.php';
require_once ICARS_ROOT . '/services/complaint_intelligence.php';
require_once __DIR__ . '/ai.php';
require_once __DIR__ . '/navigation.php';

register_error_handling();
date_default_timezone_set((string)config('app.timezone', 'UTC'));

/* Security headers. NOTE: the CSP forbids inline <script>/<style>; keep JS/CSS in files. */
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
}

session_boot();
auth_refresh();      // re-validate the logged-in user against the DB on every request
