<?php
// A1.6: offline security contract tests; CLI only, no database or live files.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root=dirname(__DIR__);
require_once $root.'/src/pages/attachment_security.php';
require_once $root.'/src/pages/grade_security.php';
require_once $root.'/src/pages/announcement_security.php';
require_once $root.'/src/pages/branding_security.php';
require_once $root.'/config/bootstrap.php';
$mode=$argv[1]??'';
if ($mode!=='') {
    register_shutdown_function(static function(){echo '|STATUS:'.http_response_code();});
    if ($mode==='bad-id') bl_course_id('1 OR 1=1');
    elseif ($mode==='bad-csrf') {$_SESSION=['bl_auth_csrf'=>str_repeat('a',64)];$_POST=['csrf_token'=>str_repeat('b',64)];bl_auth_check_csrf();}
    elseif ($mode==='bad-message') bl_msg_text(['invalid']);
    else exit(2);
    echo '|UNEXPECTED_SUCCESS';exit(2);
}
$count=0;
function check_test(bool $ok,string $name): void {
    global $count; if(!$ok){fwrite(STDERR,'FAIL: '.$name.PHP_EOL);exit(1);} ++$count; echo 'PASS: '.$name.PHP_EOL;
}
check_test(bl_auth_password_valid('Example123','Example123'),'password policy accepts valid example');
check_test(!bl_auth_password_valid('Example123','Other1234'),'password mismatch rejected');
check_test(!bl_auth_password_valid(str_repeat('a',72).'1',str_repeat('a',72).'1'),'bcrypt length limit');
$_SESSION=[];$token=bl_auth_csrf();check_test(strlen($token)===64 && bl_auth_csrf()===$token,'CSRF token stable in session');
$_POST=['csrf_token'=>$token];bl_auth_check_csrf();check_test(true,'valid CSRF token');
$_POST=['field'=>['bad']];check_test(bl_auth_post('field')==='','array POST rejected');
check_test(bl_course_id('2147483647')===2147483647,'record ID boundary');
check_test(bl_grade_points('0',100)===0 && bl_grade_points('100',100)===100,'grade boundaries');
$thrown=false;try{bl_grade_points('101',100);}catch(RuntimeException $e){$thrown=true;}check_test($thrown,'grade overflow rejected');
check_test(bl_announce_can_edit('5',5)&&!bl_announce_can_edit(null,5)&&!bl_announce_can_edit(6,5),'announcement ownership');
check_test(bl_msg_text(' hello ')==='hello','message validation');
check_test(bl_backend_e('<x>"')===bl_admin_e('<x>"')&&bl_msg_escape('<x>"')===bl_announce_escape('<x>"')&&bl_backend_e('<x>"')==='&lt;x&gt;&quot;','shared escaping contract');
check_test(bl_backend_color('red;display:none','#fff')==='#fff','CSS injection rejected');
check_test(bl_review_page('999',10,3)===4 && bl_review_page([],10,3)===1,'pagination bounds');
$name=str_repeat('a',48).'.pdf';
check_test(bl_private_key('private/lesson_uploads/'.$name,'lesson_uploads')===$name,'private lesson key');
check_test(bl_private_key('private/student_uploads/'.$name,'lesson_uploads')===null,'cross-directory private key rejected');
check_test(bl_attachment_name('uploads/lesson_uploads/sample.pdf','lesson')==='sample.pdf','legacy attachment path');
check_test(bl_attachment_name('lesson_uploads/../sample.pdf','lesson')===null && bl_attachment_name('https://example.com/sample.pdf','lesson')===null,'path traversal and URL rejected');
check_test(bl_attachment_name('private/lesson_uploads/'.$name,'lesson')===$name,'private attachment resolution key');
check_test(bl_brand_key('../../uploads/branding/'.str_repeat('b',48).'.png')===str_repeat('b',48).'.png','branding key');
check_test(bl_brand_key('../../uploads/branding/evil.php')===null,'executable branding rejected');
putenv('BLUELEARN_A4_TEST=fixture');check_test(bluelearn_config('BLUELEARN_A4_TEST')==='fixture','environment configuration override');putenv('BLUELEARN_A4_TEST');
echo 'COMPLETE: '.$count.' offline assertions'.PHP_EOL;
