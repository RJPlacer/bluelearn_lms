<?php
require_once __DIR__.'/course_security.php';
bl_auth_session();
require __DIR__.'/connection.php';
$me = bl_session_guard($conn,'teacher');
if (($_SERVER['REQUEST_METHOD']??'GET')!=='GET') bl_course_abort(410,'Use the Content workspace.');
$course = $_GET['course_id'] ?? $_SESSION['course_id'] ?? null;
if ($course === null) bl_auth_redirect('teacher_courses.php');
$course = bl_course_id($course);
bl_course_owner($conn,$course,(int)$me['id']);
bl_auth_redirect('teacher_content.php?course_id='.$course);
