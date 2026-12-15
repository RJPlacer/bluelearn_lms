<?php
require_once __DIR__ . '/auth_security.php';
require_once dirname(__DIR__).'/app/Learning/Content.php';
bl_auth_session();
// This legacy endpoint requires the same teacher ownership and CSRF checks as the UI.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); header('Allow: POST'); exit;
}
bl_auth_session();
if (($_SESSION['role'] ?? '') !== 'teacher' || empty($_SESSION['teacher_id']) || empty($_SESSION['teacher_user_logged_in'])) {
    http_response_code(403); exit('Forbidden');
}
$token = $_POST['csrf_token'] ?? null;
if (!is_string($token) || empty($_SESSION['bluelearn_task_csrf']) || !hash_equals($_SESSION['bluelearn_task_csrf'], $token)) {
    http_response_code(403); exit('Invalid request');
}
$id = filter_var($_POST['task_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$status = $_POST['new_status'] ?? null;
if (!$id || !in_array($status, ['locked', 'unlocked'], true)) {
    http_response_code(400); exit('Invalid task or status');
}
require __DIR__ . '/connection.php';
bl_session_guard($conn, 'teacher');
$teacher = (int) $_SESSION['teacher_id'];
try{
    $row=bl_content_rows($conn,'SELECT t.course_id FROM tasks t JOIN courses c ON c.id=t.course_id WHERE t.id=? AND c.teacher_id=?','ii',[$id,$teacher])[0]??null;
    if(!$row){http_response_code(404);exit('Task unavailable');}
    bl_content_task_status($conn,(int)$row['course_id'],$teacher,(int)$id,$status);
}catch(DomainException $e){http_response_code(409);exit('Task unavailable or archived');}
catch(Throwable $e){error_log('BlueLearn: assignment status update failed');http_response_code(503);exit('Unable to update status');}
header('Location: teacher_courses.php', true, 303);
exit;
