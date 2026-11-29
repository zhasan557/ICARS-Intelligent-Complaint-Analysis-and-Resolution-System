<?php
define('ICARS_API', true);
require_once dirname(__DIR__, 3) . '/includes/app_init.php';
api_guard(['POST'], [ROLE_USER]);
$body=api_json_body(); $id=(int)($body['id']??0);
try { if($id<1) throw new ValidationException(['form'=>'Complaint id is required.']);
    complaint_owner_resolution_action($id,(string)($body['action']??''),(int)auth_id(),(int)($body['rating']??0),(string)($body['feedback']??''));
} catch(ValidationException $e) { json_error($e->getMessage(),$e->httpStatus,$e->errors); }
flash_set('success','Your response has been recorded.'); json_success([], 'Your response has been recorded.');
