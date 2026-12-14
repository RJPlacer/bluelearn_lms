<?php
require_once __DIR__.'/attachment_security.php';
bl_auth_session();
if (($_SERVER['REQUEST_METHOD']??'')!=='GET') { header('Allow: GET'); bl_course_abort(405,'GET required.'); }
require __DIR__.'/connection.php';
$me=bl_session_guard($conn);
$kind=$_GET['kind']??null;
if (bl_attachment_kind($kind)===null) bl_course_abort(400,'Invalid attachment type.');
$id=bl_course_id($_GET['id']??null);
try {
    $record=bl_attachment_record($conn,$kind,$id,$me);
    $path=$record?bl_attachment_path($record['file_path'],$kind,dirname(__DIR__,2)):null;
    if ($path===null) bl_course_abort(404,'Attachment unavailable or access denied.');
    $handle=@fopen($path,'rb');
    if ($handle===false) bl_course_abort(404,'Attachment unavailable.');
    $stat=fstat($handle);
    if ($stat===false || $stat['size']<1) { fclose($handle); bl_course_abort(404,'Attachment unavailable.'); }
} catch (Throwable $e) { error_log('BlueLearn: attachment lookup failed'); bl_course_abort(500,'Attachment unavailable.'); }
// Always download as an opaque attachment. Never render legacy content in the application origin.
$name=basename($path); $fallback=preg_replace('/[^a-zA-Z0-9._-]/','_',$name);
if ($fallback==='') $fallback='attachment';
if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
header('Content-Type: application/octet-stream');
header('X-Content-Type-Options: nosniff');
header('Content-Security-Policy: sandbox');
header('Cache-Control: private, no-store, max-age=0');
header('Referrer-Policy: no-referrer');
header('Content-Disposition: attachment; filename="'.$fallback.'"; filename*=UTF-8\'\''.rawurlencode($name));
header('Content-Length: '.(string)$stat['size']);
fpassthru($handle); fclose($handle); exit;
