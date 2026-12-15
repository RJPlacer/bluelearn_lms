<?php
// A3: read-only local diagnostics. Never print credentials, rows or SQL errors.
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
$root=dirname(__DIR__);$fail=0;
function status_check(bool $ok,string $label): void {global $fail;echo ($ok?'PASS: ':'FAIL: ').$label.PHP_EOL;if(!$ok)++$fail;}
status_check(PHP_VERSION_ID>=80200,'PHP 8.2 or newer');
foreach(['mysqli','fileinfo','gd','zip','openssl','session','curl','mbstring'] as $ext)status_check(extension_loaded($ext),'PHP extension '.$ext);
status_check(is_file($root.'/config/local.php')||getenv('BLUELEARN_DB_USER')!==false,'local configuration or DB environment present');
foreach(['storage/private/lesson_uploads','storage/private/admin_uploads','storage/private/student_uploads','uploads/branding'] as $dir){
    $path=$root.'/'.$dir;status_check(is_dir($path)&&!is_link($path)&&is_writable($path),'writable '.$dir.' (CLI account)');
}
status_check(is_file($root.'/storage/.htaccess'),'private storage guard exists; HTTP enforcement still needs testing');
$upload=ini_get('upload_max_filesize');$post=ini_get('post_max_size');echo 'INFO: upload_max_filesize='.$upload.', post_max_size='.$post.PHP_EOL;
if(in_array('--db',$argv,true)){
    try{
        require_once $root.'/config/bootstrap.php';mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);$conn=bluelearn_open_database();status_check(true,'configured MySQL connection');
        $expected=['users'=>['password','verification_code','is_verified','reset_token','failed_attempts','is_blocked','last_failed'],'announcements'=>['author_teacher_id'],'admin_account'=>['login_ready','failed_attempts','last_failed'],'courses'=>['id','teacher_id'],'enrolled_course'=>['course_id','user_id','final_grade'],'lessons'=>['id','course_id','file_path'],'tasks'=>['id','course_id','total_score','file_path'],'task_submissions'=>['id','task_id','user_id','grade','file_path'],'slideshow'=>['image_path','title','description'],'lms_logo'=>['file_path']];
        $res=$conn->query('SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()');$seen=[];
        while($row=$res->fetch_assoc())$seen[$row['TABLE_NAME']][$row['COLUMN_NAME']]=true;
        foreach($expected as $table=>$columns)foreach($columns as $column)status_check(isset($seen[$table][$column]),'schema '.$table.'.'.$column);
        $conn->close();
    }catch(Throwable $e){status_check(false,'database/schema unavailable; check MySQL and local configuration');}
}else echo 'SKIP: database schema (run with --db)'.PHP_EOL;
echo $fail?'COMPLETE WITH FAILURES'.PHP_EOL:'COMPLETE: diagnostic checks passed'.PHP_EOL;exit($fail?1:0);
