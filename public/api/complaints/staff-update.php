<?php
define('ICARS_API', true);
require_once dirname(__DIR__, 3) . '/includes/app_init.php';
api_guard(['POST'], [ROLE_STAFF]);
$body=api_json_body(); $id=(int)($body['id']??0);
try { if($id<1) throw new ValidationException(['form'=>'Complaint id is required.']);
    complaint_staff_update($id,(string)($body['action']??''),(string)($body['note']??''),(int)auth_id());
} catch(ValidationException $e) { json_error($e->getMessage(),$e->httpStatus,$e->errors); }
flash_set('success','Complaint update saved.'); json_success([], 'Complaint update saved.');
