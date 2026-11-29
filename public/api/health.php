<?php
define('ICARS_API', true);
require_once dirname(__DIR__, 2) . '/includes/app_init.php';

api_guard(['GET']);

// Verifies PHP -> MySQL connectivity. Exposes no credentials or versions.
$dbOk = false;
try {
    $dbOk = (int)db_value('SELECT 1') === 1;
} catch (Throwable $ex) {
    log_message('error', 'Health check DB failure: ' . $ex->getMessage());
}

json_response([
    'success'  => $dbOk,
    'message'  => $dbOk ? 'OK' : 'Database unavailable',
    'data'     => ['app' => config('app.name'), 'database' => $dbOk ? 'connected' : 'unreachable', 'time' => date('c')],
], $dbOk ? 200 : 503);
