<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/auth_security.php';
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){header('Allow: GET');http_response_code(405);exit;}
bl_auth_session();require __DIR__.'/connection.php';$me=bl_session_guard($conn);
try {
    $username=$me['username'];$role=$me['role'];
    $st=$conn->prepare('SELECT DISTINCT image_location FROM files WHERE username_fk=? AND role=? LIMIT 2');
    $st->bind_param('ss',$username,$role);$st->execute();$r=$st->get_result();$row=$r->num_rows===1?$r->fetch_assoc():null;$st->close();
}catch(Throwable $e){error_log('BlueLearn: profile image lookup failed');$row=null;}
bl_ui_send_image($row['image_location']??null,'profile');
