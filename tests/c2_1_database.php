<?php
// Run only through check_c2_1.py against its newly created, uniquely named synthetic database.
if(PHP_SAPI!=='cli'||!preg_match('/^bluelearn_c21_[a-f0-9]{32}$/D',getenv('BL_C21_DB')?:'')){http_response_code(403);exit(1);}
require_once __DIR__.'/../src/pages/task_security.php';
require_once __DIR__.'/../src/pages/attachment_security.php';
require_once __DIR__.'/../src/app/Learning/Content.php';
require_once __DIR__.'/../src/app/Learning/Modules.php';
require_once __DIR__.'/../src/app/Learning/Quizzes.php';
require_once __DIR__.'/../src/app/Learning/Progress.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$db=new mysqli('127.0.0.1',getenv('BL_C21_USER')?:'root',getenv('MYSQL_PWD')?:'',getenv('BL_C21_DB'),(int)getenv('BL_C21_PORT'));
$db->set_charset('utf8mb4');
function c21_assert(bool $condition,string $label):void{if(!$condition)throw new RuntimeException('FAIL: '.$label);echo 'PASS: '.$label.PHP_EOL;}
function c21_denied(callable $f,string $label):void{try{$f();throw new RuntimeException('Unexpected success: '.$label);}catch(DomainException $e){echo 'PASS: '.$label.PHP_EOL;}}
function c21_user(mysqli $db,string $name,string $role):int{
    $email=$name.'@example.test';
    $hash=password_hash('C21FixtureOnly123',PASSWORD_BCRYPT);
    return bl_content_write($db,"INSERT INTO users(username,email,password,role,fname,mname,lname,number,age,gender,birth_date,verification_code,is_verified,reset_token) VALUES(?,?,?,?,'Fixture','','User','00000000000',20,'N/A','2000-01-01','',1,'')",'ssss',[$name,$email,$hash,$role]);
}
$root=dirname(__DIR__);$key=null;
try{
    $t=c21_user($db,'teacher','teacher');$foreign=c21_user($db,'other','teacher');$student=c21_user($db,'student','student');
    $course=bl_content_write($db,"INSERT INTO courses(teacher_id,course_name,course_description,course_code) VALUES(?,'Fixture course','Fixture description','123456')",'i',[$t]);
    $other=bl_content_write($db,"INSERT INTO courses(teacher_id,course_name,course_description,course_code) VALUES(?,'Other course','Other description','123457')",'i',[$foreign]);
    bl_content_write($db,"INSERT INTO enrolled_course(user_id,teacher_id,course_id,course_name,course_desc,final_grade) VALUES(?,?,?,'Fixture course','Fixture description',0)",'iii',[$student,$t,$course]);
    $lesson=bl_content_write($db,"INSERT INTO lessons(course_id,title,description) VALUES(?,'Published lesson','Existing content')",'i',[$course]);
    $draft=bl_content_write($db,"INSERT INTO lessons(course_id,title,description,published) VALUES(?,'Draft lesson','Private until publication',0)",'i',[$course]);
    $foreignLesson=bl_content_write($db,"INSERT INTO lessons(course_id,title,description) VALUES(?,'Other lesson','Other')",'i',[$other]);
    $dir=bl_private_dir($root,'admin_uploads',true);if(!$dir)throw new RuntimeException('Private fixture storage missing. Run setup_local.py first.');
    $filename=bin2hex(random_bytes(24)).'.txt';$key='private/admin_uploads/'.$filename;
    $file=fopen($dir.DIRECTORY_SEPARATOR.$filename,'xb');if(!$file)throw new RuntimeException('Cannot create fixture.');
    fwrite($file,"Synthetic instructions for the C2.1 regression test.\n");fclose($file);
    $task=bl_content_write($db,"INSERT INTO tasks(course_id,task_name,description,file_path,published) VALUES(?,'Assignment fixture','Task instructions',?,0)",'is',[$course,$key]);
    bl_content_write($db,"INSERT INTO grading_criteria(task_id,criteria_name,weight_percentage) VALUES(?,'Accuracy',100)",'i',[$task]);
    c21_assert((int)bl_content_item($db,$course,'lesson',$lesson)['published']===1,'existing content default published');
    c21_assert(count(bl_content_list($db,$course,$t,'all','draft','position','',1))===2,'teacher draft list');
    c21_assert(bl_attachment_record($db,'task',$task,['role'=>'student','id'=>$student])===null,'direct draft attachment denied');
    c21_assert(bl_attachment_record($db,'task',$task,['role'=>'teacher','id'=>$t])!==null,'owner preview attachment');
    c21_assert(bl_attachment_record($db,'task',$task,['role'=>'teacher','id'=>$foreign])===null,'foreign teacher attachment denied');
    c21_denied(fn()=>bl_content_change($db,$course,$foreign,'archive',['confirm'=>'1']),'foreign teacher course mutation denied');
    c21_denied(fn()=>bl_content_change($db,$course,$t,'reorder',['kind'=>'lesson','item_id'=>$foreignLesson,'position'=>'2']),'foreign activity denied');
    c21_denied(fn()=>bl_progress_set($db,$student,$course,$draft,true),'draft lesson completion denied');
    bl_content_change($db,$course,$t,'visibility',['kind'=>'lesson','item_id'=>$draft,'published'=>'1','confirm'=>'1']);
    bl_progress_set($db,$student,$course,$draft,true);
    c21_denied(fn()=>bl_content_change($db,$course,$t,'visibility',['kind'=>'lesson','item_id'=>$draft,'published'=>'0','confirm'=>'1']),'academic history prevents unpublish');
    bl_content_change($db,$course,$t,'visibility',['kind'=>'task','item_id'=>$task,'published'=>'1','confirm'=>'1']);
    c21_assert(bl_attachment_record($db,'task',$task,['role'=>'student','id'=>$student])!==null,'published attachment available to enrolled student');
    bl_content_task_status($db,$course,$t,$task,'unlocked');
    bl_content_write($db,"INSERT INTO task_submissions(task_id,user_id,file_path,grade) VALUES(?,?,'synthetic-submission',80)",'ii',[$task,$student]);
    bl_content_write($db,"INSERT INTO grades(task_id,user_id,grade,lesson_id,course_id) VALUES(?,?,80,?,?)",'iiii',[$task,$student,$lesson,$course]);
    bl_content_write($db,"INSERT INTO final_grades(user_id,course_id,final_grade) VALUES(?,?,80)",'ii',[$student,$course]);
    c21_denied(fn()=>bl_content_change($db,$course,$t,'visibility',['kind'=>'task','item_id'=>$task,'published'=>'0','confirm'=>'1']),'assignment academic history prevents unpublish');
    c21_denied(fn()=>bl_content_change($db,$course,$t,'visibility',['kind'=>'lesson','item_id'=>$lesson,'published'=>'0','confirm'=>'1']),'legacy lesson grade prevents unpublish');
    bl_content_change($db,$course,$t,'duplicate',['kind'=>'task','item_id'=>$task,'confirm'=>'1']);
    $copy=bl_content_rows($db,"SELECT * FROM tasks WHERE course_id=? AND id<>?",'ii',[$course,$task])[0];
    c21_assert($copy['file_path']!==$key&&(int)$copy['published']===0&&$copy['grade']===null&&$copy['status']==='locked','assignment duplicate uses independent draft attachment and no grade');
    c21_assert(hash_file('sha256',bl_private_path($copy['file_path'],'admin_uploads',$root))===hash_file('sha256',bl_private_path($key,'admin_uploads',$root)),'attachment bytes preserved');
    c21_assert(count(bl_content_rows($db,'SELECT * FROM grading_criteria WHERE task_id=?','i',[(int)$copy['id']]))===1,'grading criteria copied');
    bl_modules_change($db,$course,$t,'create',['title'=>'Module fixture','position'=>'1']);
    $module=(int)bl_content_rows($db,'SELECT id FROM course_modules WHERE course_id=?','i',[$course])[0]['id'];
    bl_modules_change($db,$course,$t,'assign',['module_id'=>$module,'kind'=>'lesson','item_id'=>$lesson,'position'=>'1']);
    bl_quiz_change($db,'teacher',$t,$course,null,'bank',['prompt'=>'What is 2+2?','option_a'=>'4','option_b'=>'3','option_c'=>'2','option_d'=>'1','correct_option'=>'A']);
    $bank=(int)bl_content_rows($db,'SELECT id FROM quiz_bank_questions WHERE course_id=?','i',[$course])[0]['id'];
    $quiz=bl_quiz_change($db,'teacher',$t,$course,null,'create',['title'=>'Quiz fixture']);
    bl_quiz_change($db,'teacher',$t,$course,$quiz,'add',['bank_id'=>$bank]);
    bl_quiz_change($db,'teacher',$t,$course,$quiz,'publish',['confirm_publish'=>'1']);
    $question=(int)bl_content_rows($db,'SELECT id FROM quiz_questions WHERE quiz_id=?','i',[$quiz])[0]['id'];
    bl_quiz_change($db,'student',$student,$course,$quiz,'submit',['confirm_submit'=>'1','answers'=>[$question=>'A']]);
    bl_content_change($db,$course,$t,'reorder',['kind'=>'lesson','item_id'=>$lesson,'position'=>'9']);
    bl_content_change($db,$course,$t,'metadata',['name'=>'Fixture course','description'=>'New description','objectives'=>'Objective','learning_outcomes'=>'Outcome']);
    $new=bl_content_change($db,$course,$t,'copy_course',['confirm'=>'1']);
    c21_assert($new!==$course&&bl_content_course($db,$new,$t)['objectives']==='Objective','course structure copy and metadata');
    c21_assert(count(bl_content_rows($db,'SELECT * FROM lessons WHERE course_id=? AND published=0','i',[$new]))===2,'all copied lessons are draft');
    c21_assert(count(bl_content_rows($db,'SELECT * FROM tasks WHERE course_id=? AND published=0','i',[$new]))===2,'all copied assignments are draft');
    c21_assert(count(bl_content_rows($db,'SELECT * FROM quizzes WHERE course_id=? AND published_at IS NULL','i',[$new]))===1,'copied quiz is draft');
    c21_assert(count(bl_content_rows($db,'SELECT i.id FROM course_module_items i JOIN course_modules m ON m.id=i.module_id WHERE m.course_id=?','i',[$new]))===1,'module mapping copied');
    c21_assert(!bl_content_rows($db,'SELECT 1 FROM enrolled_course WHERE course_id=?','i',[$new]),'enrollment not copied');
    c21_assert(!bl_content_rows($db,'SELECT 1 FROM quiz_attempts a JOIN quizzes q ON q.id=a.quiz_id WHERE q.course_id=?','i',[$new]),'quiz attempts not copied');
    c21_assert(!bl_content_rows($db,'SELECT 1 FROM lesson_completion p JOIN lessons l ON l.id=p.lesson_id WHERE l.course_id=?','i',[$new]),'lesson completion not copied');
    c21_assert(!bl_content_rows($db,'SELECT 1 FROM task_submissions s JOIN tasks t ON t.id=s.task_id WHERE t.course_id=?','i',[$new]),'task submissions not copied');
    c21_assert(!bl_content_rows($db,'SELECT 1 FROM grades WHERE course_id=?','i',[$new])&&!bl_content_rows($db,'SELECT 1 FROM final_grades WHERE course_id=?','i',[$new]),'grades and final grades not copied');
    c21_assert(count(bl_content_rows($db,'SELECT id FROM course_content_revisions WHERE course_id=?','i',[$course]))>=8,'revision history recorded');
    bl_content_change($db,$course,$t,'archive',['confirm'=>'1']);
    c21_denied(fn()=>bl_progress_set($db,$student,$course,$lesson,true),'archived course progress denied');
    c21_assert(bl_content_course($db,$course,$t)['archived_at']!==null,'course archived without deleting records');
    c21_denied(fn()=>bl_content_change($db,$course,$t,'metadata',['name'=>'No']),'archived content mutation denied');
    bl_content_change($db,$course,$t,'restore',['confirm'=>'1']);
    c21_assert(bl_content_course($db,$course,$t)['archived_at']===null,'course restored');
    bl_progress_set($db,$student,$course,$lesson,true);
    echo "All C2.1 disposable transaction checks passed.\n";
}finally{
    // Every task belongs to the unique disposable schema. Delete only files created by this fixture.
    foreach(bl_content_rows($db,'SELECT file_path FROM tasks') as $r)bl_private_discard($r['file_path'],'admin_uploads');
    if($key)bl_private_discard($key,'admin_uploads');
    $db->close();
}
