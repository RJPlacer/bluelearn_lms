<?php
require_once __DIR__.'/course_security.php';
require_once dirname(__DIR__).'/app/Learning/Planner.php';
bl_auth_session();
require __DIR__.'/connection.php';
$me=bl_session_guard($conn,'student');
if (($_SERVER['REQUEST_METHOD']??'')!=='GET') {header('Allow: GET');bl_course_abort(405,'GET required.');}
header('Cache-Control: private, no-store');
$filter=bl_planner_filter($_GET['status']??null);
$page=bl_planner_page($_GET['page']??null);
try {$planner=bl_planner_items($conn,(int)$me['id'],$filter,$page);}
catch(Throwable $e){error_log('BlueLearn: student planner query failed');bl_course_abort(503,'Planner temporarily unavailable.');}
$conn->close();
require dirname(__DIR__).'/app/Views/StudentPlanner.php';
