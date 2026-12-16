<?php
require_once __DIR__.'/course_security.php';
require_once dirname(__DIR__).'/app/Learning/Progress.php';
bl_auth_session();require __DIR__.'/connection.php';
$me=bl_session_guard($conn,'student');$student=(int)$me['id'];
header('Cache-Control: private, no-store');
$method=$_SERVER['REQUEST_METHOD']??'';
if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');bl_course_abort(405,'GET or POST required.');}
$course=isset($_GET['course_id'])?bl_course_id($_GET['course_id']):null;
$page=bl_progress_page($_GET['page']??null);
if($method==='POST'){
    bl_course_post();
    if($course===null)bl_course_abort(400,'Course required.');
    $lesson=bl_course_id($_POST['lesson_id']??null);$action=bl_auth_post('completion_action');
    if(!in_array($action,['complete','undo'],true))bl_course_abort(400,'Invalid completion action.');
    try {bl_progress_set($conn,$student,$course,$lesson,$action==='complete');$_SESSION['bl_progress_notice']=$action==='complete'?'Lesson marked complete.':'Completion removed.';}
    catch(DomainException $e){bl_course_abort(403,'Lesson unavailable in your enrolled course.');}
    catch(Throwable $e){error_log('BlueLearn: lesson progress update failed');bl_course_abort(503,'Progress unavailable. Confirm migration 006 is installed.');}
    if (($_POST['return_to_course']??null)==='1') {
        bl_course_notice($_SESSION['bl_progress_notice']);
        unset($_SESSION['bl_progress_notice']);
        bl_auth_redirect('student_tasks.php?course_id='.$course.'#lesson-'.$lesson);
    }
    bl_auth_redirect('student_progress.php?'.http_build_query(['course_id'=>$course,'page'=>$page]));
}
$notice=$_SESSION['bl_progress_notice']??'';unset($_SESSION['bl_progress_notice']);
try {
    $selected=null;$lessons=[];$courses=[];
    if($course!==null){
        $selected=bl_progress_rows($conn,'SELECT c.id,c.course_name,c.archived_at FROM courses c WHERE c.id=? AND EXISTS (SELECT 1 FROM enrolled_course ec WHERE ec.course_id=c.id AND ec.user_id=?)','ii',[$course,$student])[0]??null;
        if(!$selected)bl_course_abort(403,'Course unavailable.');
        $lessons=bl_progress_rows($conn,bl_progress_lessons_sql(),'iiii',[$student,$course,$student,($page-1)*30]);
        $counts=bl_progress_rows($conn,'SELECT COUNT(l.id) AS lesson_count,COUNT(p.lesson_id) AS completed_count FROM lessons l LEFT JOIN lesson_completion p ON p.lesson_id=l.id AND p.user_id=? WHERE l.course_id=? AND l.published=1 AND EXISTS (SELECT 1 FROM enrolled_course ec WHERE ec.course_id=l.course_id AND ec.user_id=?)','iii',[$student,$course,$student])[0];
        $more=count($lessons)>30 && $page<10000;$lessons=array_slice($lessons,0,30);
    }else{
        $courses=bl_progress_rows($conn,bl_progress_courses_sql(),'iii',[$student,$student,($page-1)*20]);
        $more=count($courses)>20 && $page<10000;$courses=array_slice($courses,0,20);
    }
}catch(Throwable $e){error_log('BlueLearn: lesson progress read failed');bl_course_abort(503,'Progress unavailable. Confirm migration 006 is installed.');}
$conn->close();require dirname(__DIR__).'/app/Views/StudentProgress.php';
