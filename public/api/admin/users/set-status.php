<?php
define('ICARS_API', true);
require_once dirname(__DIR__, 4) . '/includes/app_init.php';

api_guard(['POST'], [ROLE_ADMIN]);

$body = api_json_body();
$id   = (int)($body['id'] ?? 0);
$user = $id > 0 ? user_find($id) : null;
if (!$user) {
    json_error('User not found.', 404);
}

// Re-use the guarded update path: same data, only is_active changes.
$data = [
    'role' => $user['role'], 'full_name' => $user['full_name'], 'phone' => (string)$user['phone'],
    'department_id' => $user['department_id'] !== null ? (int)$user['department_id'] : null,
    'job_title' => (string)$user['job_title'], 'password' => '',
    'is_active' => filter_var($body['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN),
];
try {
    user_update($id, $data, (int)auth_id());
} catch (ValidationException $ex) {
    json_error($ex->getMessage(), 422, $ex->errors);
}
json_success([], $data['is_active'] ? 'User activated.' : 'User deactivated.');
