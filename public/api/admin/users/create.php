<?php
define('ICARS_API', true);
require_once dirname(__DIR__, 4) . '/includes/app_init.php';

api_guard(['POST'], [ROLE_ADMIN]);

$in     = user_clean_input(api_json_body());
$errors = user_validate($in, 'admin_create');
if ($errors) {
    json_error('Please correct the highlighted fields.', 422, $errors);
}

try {
    $id = user_create($in, auth_id());
} catch (ValidationException $ex) {
    json_error($ex->getMessage(), 422, $ex->errors);
}
json_success(['id' => $id], 'User created.', 201);
