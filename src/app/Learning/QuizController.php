<?php
if(!isset($quizRole)||!in_array($quizRole,['student','teacher'],true)){http_response_code(403);exit('Forbidden');}
require_once dirname(__DIR__,2).'/pages/course_security.php';
require_once __DIR__.'/Quizzes.php';
require_once __DIR__.'/QuizScoring.php';
bl_auth_session();require dirname(__DIR__,2).'/pages/connection.php';
$me=bl_session_guard($conn,$quizRole);$teacher=$quizRole==='teacher';$uid=bl_auth_id($quizRole);
header('Cache-Control: private, no-store');
$method=$_SERVER['REQUEST_METHOD']??'';if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');bl_course_abort(405,'GET or POST required.');}
$route=$teacher?'teacher_quizzes.php':'student_quizzes.php';
$course=isset($_GET['course_id'])?bl_course_id($_GET['course_id']):null;$quiz=isset($_GET['quiz_id'])?bl_course_id($_GET['quiz_id']):null;
if($quiz!==null&&$course===null)bl_course_abort(400,'Course required.');
$page=filter_var($_GET['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10000]])?:1;
$courses=$quizzes=$bank=$questions=[];$selected=$courseRow=$attempt=null;$submittedCount=0;$more=false;
$scorePage=filter_var($_GET['score_page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10000]])?:1;
$quizScore=null;$scoreRows=[];$scoreMore=false;
$timing=['expires_at'=>null,'seconds_left'=>null];
$quizFormError = $quizFormAction = null;
try{
    if($course!==null){bl_quiz_access($conn,$quizRole,$uid,$course);$courseRow=bl_quiz_rows($conn,'SELECT id,course_name,archived_at FROM courses WHERE id=?','i',[$course])[0];}
    if($quiz!==null)$selected=bl_quiz_context($conn,$course,$quiz,!$teacher);
    if($method==='POST'){
        bl_course_post();if($course===null)bl_course_abort(400,'Select a course.');
        $action=bl_auth_post('action');$target=$route.'?course_id='.$course.($quiz!==null?'&quiz_id='.$quiz:'');
        try {
            $new = bl_quiz_change($conn,$quizRole,$uid,$course,$quiz,$action,$_POST);
            if ($new !== null) $target = $route.'?course_id='.$course.'&quiz_id='.$new;
            if ($teacher) {
                bl_course_notice(match ($action) {
                    'create' => 'Draft created. Add your first question below.',
                    'add', 'add_question' => 'Question added.',
                    'edit_question' => 'Question saved.',
                    'remove' => 'Question removed.',
                    'bank' => 'Question saved to the bank.',
                    'schedule' => 'Quiz schedule saved.',
                    'publish' => 'Quiz published.',
                    default => 'Quiz workspace updated.',
                });
            } elseif ($action !== 'start') {
                bl_course_notice('Answers submitted. Your result is available below.');
            }
            bl_auth_redirect($target);
        } catch (DomainException $e) {
            if ($teacher && in_array($action, ['create','add_question','edit_question','bank','schedule'], true)) {
                http_response_code(422);
                $quizFormAction = $action;
                $quizFormError = $e->getMessage();
            } else {
                bl_course_notice($e->getMessage());
                bl_auth_redirect($target);
            }
        } catch (Throwable $e) {
            error_log('BlueLearn: quiz transaction failed');
            bl_course_notice('Quiz operation failed. No changes were saved.');
            bl_auth_redirect($target);
        }
    }
    if($course===null){$sql=$teacher?'SELECT id,course_name FROM courses WHERE teacher_id=? ORDER BY course_name,id LIMIT 31 OFFSET ?':'SELECT c.id,c.course_name FROM courses c WHERE EXISTS(SELECT 1 FROM enrolled_course e WHERE e.course_id=c.id AND e.user_id=?) ORDER BY c.course_name,c.id LIMIT 31 OFFSET ?';$courses=bl_quiz_rows($conn,$sql,'ii',[$uid,($page-1)*30]);$more=count($courses)>30;if($more)array_pop($courses);}
    else{
        if (!$teacher || $quiz === null) $quizzes=$teacher?bl_quiz_rows($conn,'SELECT id,title,published_at,deadline,duration_minutes FROM quizzes WHERE course_id=? ORDER BY content_position,id DESC LIMIT 100','i',[$course]):bl_quiz_rows($conn,bl_quiz_student_list_sql(),'iii',[$uid,$course,$uid]);
        if($teacher && ($selected['published_at'] ?? null) === null)$bank=bl_quiz_rows($conn,'SELECT id,prompt,option_a,option_b,option_c,option_d,correct_option FROM quiz_bank_questions WHERE course_id=? ORDER BY id DESC LIMIT 100','i',[$course]);
        if($quiz!==null){
            if($teacher){$questions=bl_quiz_rows($conn,'SELECT id,bank_id,prompt,option_a,option_b,option_c,option_d,correct_option FROM quiz_questions WHERE quiz_id=? ORDER BY id LIMIT 31','i',[$quiz]);if($selected['published_at']!==null){$submittedCount=(int)bl_quiz_rows($conn,'SELECT COUNT(*) n FROM quiz_attempts WHERE quiz_id=?','i',[$quiz])[0]['n'];$results=bl_quiz_score_teacher($conn,$course,$quiz,$uid,$scorePage);$scoreRows=$results['rows'];$scoreMore=$results['more'];}}
            else{$attempt=bl_quiz_rows($conn,'SELECT id,submitted_at FROM quiz_attempts WHERE quiz_id=? AND user_id=?','ii',[$quiz,$uid])[0]??null;if(!$attempt){
                    $timing=bl_quiz_timing($conn,$quiz,$uid);
                    $open=$courseRow['archived_at']===null && !$selected['closed']
                        && ($timing['seconds_left']===null || $timing['seconds_left']>0);
                    if($open && ($selected['duration_minutes']===null || $timing['expires_at']!==null)){
                        $questions=bl_quiz_rows($conn,bl_quiz_student_questions_sql(),'i',[$quiz]);
                    }
                }else{$quizScore=bl_quiz_score_student($conn,$course,$quiz,$uid,(int)$attempt['id']);unset($attempt['id']);}}
        }
    }
}catch(DomainException $e){bl_course_abort(403,'Course or quiz unavailable.');}catch(Throwable $e){error_log('BlueLearn C1.3: quiz workspace unavailable');bl_course_abort(503,'Quiz workspace unavailable. Ask your administrator to verify migration 012.');}
require dirname(__DIR__).'/Views/Quizzes.php';
