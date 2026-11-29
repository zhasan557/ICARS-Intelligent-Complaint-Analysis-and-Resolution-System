<?php
define('ICARS_API', true);
require_once dirname(__DIR__, 4) . '/includes/app_init.php';

api_guard(['GET'], [ROLE_ADMIN]);

$result = user_list([
    'q'        => mb_substr(get_string('q'), 0, 100),
    'role'     => get_string('role'),
    'status'   => get_string('status'),
    'page'     => (int)get_string('page', '1'),
    'per_page' => 10,
]);

foreach ($result['users'] as &$u) {          // cast types for clean JSON
    $u['id']            = (int)$u['id'];
    $u['is_active']     = (bool)$u['is_active'];
    $u['department_id'] = $u['department_id'] !== null ? (int)$u['department_id'] : null;
}
unset($u);

$result['meta'] = [
    'roles'       => array_column(roles_all(), 'name'),
    'departments' => array_map(static fn($d) => ['id' => (int)$d['id'], 'name' => $d['name']], departments_all()),
];
json_success($result);
