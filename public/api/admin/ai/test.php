<?php
define('ICARS_API', true);
require_once dirname(__DIR__, 4) . '/includes/app_init.php';

// Admin-only. The browser sends text; PHP calls the AI; only the validated result or a safe error comes back.
api_guard(['POST'], [ROLE_ADMIN]);

// Throttle (one AI test per 3 s per session), then release the session lock so a slow AI call does not block the admin's other tabs.
$last = (float)($_SESSION['_ai_test_at'] ?? 0);
if (microtime(true) - $last < 3.0) {
    json_error('Please wait a few seconds between AI tests.', 429);
}
$_SESSION['_ai_test_at'] = microtime(true);
$adminId = (int)auth_id();
session_write_close();

$body   = api_json_body();
$action = is_string($body['action'] ?? null) ? $body['action'] : '';
$ai     = ai_service();

if ($action === 'ping') {
    $result = $ai->ping(['user_id' => $adminId]);
} elseif ($action === 'analyze') {
    $complaint = [
        'title'       => clean_text(is_string($body['title'] ?? null) ? $body['title'] : '', false),
        'description' => clean_text(is_string($body['description'] ?? null) ? $body['description'] : '', true),
        'location'    => clean_text(is_string($body['location'] ?? null) ? $body['location'] : '', false),
    ];
    $errors = validate($complaint, ['title' => 'required|min:3|max:200', 'description' => 'required|min:10|max:4000', 'location' => 'max:150']);
    if ($errors) {
        json_error('Please correct the highlighted fields.', 422, $errors);
    }
    $result = $ai->analyzeComplaint($complaint, ai_context(), ['user_id' => $adminId]);   // not stored anywhere except the request log
} else {
    json_error('Unknown action.', 422);
}

json_response([
    'success' => $result->ok,
    'message' => $result->ok ? 'AI call succeeded.' : $result->error['message'],
    'data'    => $result->data,
    'error'   => $result->error,
    'meta'    => $result->meta,
], $result->ok ? 200 : 502);
