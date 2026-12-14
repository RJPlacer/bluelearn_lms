<?php
require_once __DIR__.'/admin_security.php';bl_auth_session();require __DIR__.'/connection.php';bl_admin_guard($conn);
if(($_SERVER['REQUEST_METHOD']??'')==='GET')bl_auth_redirect('admin_dashboard.php');
bl_admin_abort(410,'This legacy operation is retired. Use the administration dashboard.');
