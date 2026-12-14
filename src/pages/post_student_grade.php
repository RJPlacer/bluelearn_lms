<?php
require_once __DIR__.'/auth_security.php';bl_auth_session();require __DIR__.'/connection.php';$me=bl_session_guard($conn, 'teacher');
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(410);exit('Use the current BlueLearn portal.');}
bl_auth_redirect('teacher_grade_courses.php');
