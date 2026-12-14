<?php
require_once __DIR__ . '/announcement_security.php';
bl_auth_session();require __DIR__ . '/connection.php';
bl_session_guard($conn,'teacher');
// Retired unscoped bulk-delete route. Use the per-announcement ownership-checked form.
if(($_SERVER['REQUEST_METHOD']??'')==='GET')bl_auth_redirect('announcements.php');
bl_course_abort(410,'Bulk announcement deletion is disabled. Use the announcement management page.');
