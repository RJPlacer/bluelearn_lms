<?php
// A2: shared retired-route handlers; no mutation is possible via old URLs.
function bl_legacy_grade_route(): void {
    require_once dirname(__DIR__, 2).'/pages/grade_security.php';
    bl_auth_session();
    require dirname(__DIR__, 2).'/pages/connection.php';
    bl_session_guard($conn, 'teacher');
    if (($_SERVER['REQUEST_METHOD']??'')==='GET') { bl_auth_redirect('teacher_grade_courses.php'); }
    bl_course_abort(410, 'This legacy grade endpoint is retired. Use the course grading page.');
}
function bl_legacy_admin_route(): void {
    require_once dirname(__DIR__, 2).'/pages/admin_security.php';
    bl_auth_session();
    require dirname(__DIR__, 2).'/pages/connection.php';
    bl_admin_guard($conn);
    if (($_SERVER['REQUEST_METHOD']??'')==='GET') { bl_auth_redirect('admin_dashboard.php'); }
    bl_admin_abort(410, 'This legacy operation is retired. Use the administration dashboard.');
}
