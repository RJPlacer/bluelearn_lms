<?php
require_once __DIR__.'/auth_security.php';bl_auth_session();require __DIR__.'/connection.php';$me=bl_session_guard($conn);
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(410);exit('Use the current BlueLearn portal.');}
bl_auth_redirect(($me['role']==='teacher'?'teacher_account_settings.php':'account_settings.php'));
