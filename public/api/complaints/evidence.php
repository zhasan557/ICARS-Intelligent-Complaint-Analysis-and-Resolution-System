<?php
define('ICARS_API', true);
require_once dirname(__DIR__, 3) . '/includes/app_init.php';
api_guard(['POST'], [ROLE_STAFF]);
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && !$_POST && !$_FILES) json_error('The upload is too large.', 413);
$id=(int)($_POST['id']??0); $files=upload_collect('attachments');
[$errors,$infos]=upload_validate_all($files);
if($id<1) $errors[]='Complaint id is required.';
if(!$files) $errors[]='Choose at least one evidence file.';
if($errors) json_error('Please correct the upload.',422,['attachments'=>implode(' ',$errors)]);
$c=complaint_find($id);
if(!$c || (int)$c['assigned_to'] !== (int)auth_id()) json_error('Complaint not found.',404);
$stored=[];
try {
    db_transaction(function() use($id,$files,$infos,&$stored): void {
        foreach($files as $i=>$file) {
            $rel=upload_store($file,$infos[$i]); $stored[]=$rel;
            db_exec('INSERT INTO complaint_attachments (complaint_id,uploaded_by,original_name,stored_path,mime_type,file_size,sha256) VALUES (?,?,?,?,?,?,?)',[$id,auth_id(),$infos[$i]['display_name'],$rel,$infos[$i]['mime'],$infos[$i]['size'],$infos[$i]['sha256']]);
        }
        complaint_history_add($id,'evidence_uploaded',null,null,(int)auth_id(),'public',count($files).' supporting evidence file(s) uploaded');
        audit_log('complaint_evidence_upload','complaint',$id,null,['files'=>count($files)],(int)auth_id());
    });
} catch(Throwable $e) { foreach($stored as $path) upload_delete($path); throw $e; }
json_success([], 'Evidence uploaded.');
