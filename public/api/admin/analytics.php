<?php
define('ICARS_API', true);
require_once dirname(__DIR__, 3) . '/includes/app_init.php';
api_guard(['GET'], [ROLE_ADMIN]);
$period = get_string('period') ?: '90';
if (!in_array($period, ['30','90','365','all'], true)) $period = '90';
json_success(complaint_admin_analytics($period));
