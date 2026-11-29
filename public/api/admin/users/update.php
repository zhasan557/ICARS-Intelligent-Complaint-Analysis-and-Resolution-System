<?php
define('ICARS_API', true);
require_once dirname(__DIR__, 4) . '/includes/app_init.php';

api_guard(['POST'], [ROLE_ADMIN]);

$in = user_clean_input(api_json_body());
if ($in['id'] <= 0) {
    json_error('User id is required.', 422);
}
$errors = user_validate($in, 'admin_update', $in['id']);
if ($errors) {
    json_error('Please correct the highlighted fields.', 422, $errors);
}

try {
    user_update($in['id'], $in, (int)auth_id());
} catch (ValidationException $ex) {
    json_error($ex->getMessage(), 422, $ex->errors);
}
json_success([], 'User updated.');
