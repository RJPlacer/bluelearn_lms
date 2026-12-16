<?php
require_once __DIR__.'/course_security.php';
bl_auth_session();
require __DIR__.'/connection.php';
bl_session_guard($conn,'teacher');
if (($_SERVER['REQUEST_METHOD']??'GET')!=='GET') bl_course_abort(410,'Use the preferences on the Courses page.');
bl_auth_redirect('teacher_courses.php?preferences=1#course-list-preferences');
