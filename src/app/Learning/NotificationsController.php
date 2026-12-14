<?php
if(!isset($notificationRole)||!in_array($notificationRole,['student','teacher'],true)){http_response_code(403);exit('Forbidden');}
require_once dirname(__DIR__,2).'/pages/course_security.php';
require_once __DIR__.'/Notifications.php';
bl_auth_session();require dirname(__DIR__,2).'/pages/connection.php';
$me=bl_session_guard($conn,$notificationRole);$teacher=$notificationRole==='teacher';$route=$teacher?'teacher_notifications.php':'student_notifications.php';
header('Cache-Control: private, no-store');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){header('Allow: GET');bl_course_abort(405,'GET required.');}
$filter=bl_notifications_filter($_GET['filter']??null);if($teacher&&$filter==='updates')$filter='all';$page=bl_modules_page($_GET['page']??null);
try{
    $res=$conn->query("SELECT DATE_FORMAT(NOW(),'%Y-%m-%d %H:%i:%s') AS db_now");$now=$res->fetch_assoc()['db_now'];$res->close();
    $q=bl_notifications_query($notificationRole,(int)$me['id'],bl_notifications_bounds($now),$filter,$page);
    $rows=$q['sql']===null?[]:bl_modules_rows($conn,$q['sql'],$q['types'],$q['args']);$more=count($rows)>30&&$page<10000;$rows=array_slice($rows,0,30);
}catch(Throwable $e){error_log('BlueLearn: notification query failed');bl_course_abort(503,'Notifications temporarily unavailable. Confirm migrations 006–008.');}
$conn->close();require dirname(__DIR__).'/Views/LearningNotifications.php';
