<?php
require_once __DIR__ . '/message_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
$me=bl_session_guard($conn);
if(($_SERVER['REQUEST_METHOD']??'')==='GET'){bl_auth_redirect(bl_msg_page($me['role']));}
bl_course_abort(410,'Legacy messaging route retired. Use Messages.');
