<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/backend_security.php';
bl_auth_session();
require __DIR__.'/connection.php';
$profileRole = 'student';
$me = bl_session_guard($conn, $profileRole);
$profileRoute = 'account_settings.php';
$photoField = 'myfile';
if (isset($_POST['upload'])) {
    bl_backend_profile_photo($conn, $me, $photoField, $profileRoute);
}
require dirname(__DIR__).'/app/Views/AccountSettings.php';
