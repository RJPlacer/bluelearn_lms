<?php
require_once __DIR__.'/grade_security.php'; bl_auth_session(); require __DIR__.'/connection.php';
bl_session_guard($conn,'teacher'); $teacher=bl_auth_id('teacher');
if (($_SERVER['REQUEST_METHOD']??'')==='GET') { bl_auth_redirect('teacher_grade_courses.php'); }
bl_course_abort(410,'This legacy grade endpoint is retired. Use the course grading page.');
