<?php
// C1.10: CLI-only, read-only migration shape diagnostics; no private row data is printed.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$expected=[
 'messages'=>['read_at'],
 'lesson_completion'=>['user_id','lesson_id','completed_at'],
 'quiz_bank_questions'=>['id','course_id','prompt','correct_option'],
 'quizzes'=>['id','course_id','published_at'],
 'quiz_questions'=>['id','quiz_id','bank_id','correct_option'],
 'quiz_attempts'=>['id','quiz_id','user_id','submitted_at'],
 'quiz_answers'=>['attempt_id','question_id','selected_option'],
 'assignment_feedback'=>['id','submission_id','teacher_id','feedback_text','created_at'],
 'course_modules'=>['id','course_id','title','position','published'],
 'course_module_items'=>['id','module_id','lesson_id','task_id','quiz_id','position']
];
try{
    require dirname(__DIR__).'/config/bootstrap.php';mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$db=bluelearn_open_database();
    $res=$db->query('SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()');$seen=[];while($r=$res->fetch_assoc())$seen[$r['TABLE_NAME']][$r['COLUMN_NAME']]=true;$res->close();$fails=0;
    foreach($expected as $table=>$columns)foreach($columns as $col){$ok=isset($seen[$table][$col]);echo ($ok?'PASS: ':'FAIL: ').$table.'.'.$col.PHP_EOL;$fails+=!$ok;}
    $res=$db->query("SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS cols FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('course_modules','course_module_items') GROUP BY TABLE_NAME,INDEX_NAME,NON_UNIQUE");$keys=[];while($r=$res->fetch_assoc())if((int)$r['NON_UNIQUE']===0)$keys[$r['TABLE_NAME']][$r['cols']]=true;$res->close();
    foreach(['lesson_id','task_id','quiz_id'] as $col){$ok=isset($keys['course_module_items'][$col]);echo ($ok?'PASS: ':'FAIL: ').'unique module association '.$col.PHP_EOL;$fails+=!$ok;}
    $db->close();echo 'Schema check only; live transactions and browser acceptance remain required.'.PHP_EOL;exit($fails?1:0);
}catch(Throwable $e){fwrite(STDERR,'FAIL: database schema unavailable; check local connection and migrations.'.PHP_EOL);exit(1);}
