<?php
if(!isset($feedbackRole)||!in_array($feedbackRole,['student','teacher'],true)){http_response_code(403);exit('Forbidden');}
require_once dirname(__DIR__,2).'/pages/course_security.php';
require_once __DIR__.'/Feedback.php';
bl_auth_session();require dirname(__DIR__,2).'/pages/connection.php';
$me=bl_session_guard($conn,$feedbackRole);$teacher=$feedbackRole==='teacher';$uid=bl_auth_id($feedbackRole);
header('Cache-Control: private, no-store');
$method=$_SERVER['REQUEST_METHOD']??'';if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');bl_course_abort(405,'GET or POST required.');}
$route=$teacher?'teacher_feedback.php':'student_feedback.php';
$selected=isset($_GET['submission_id'])?bl_course_id($_GET['submission_id']):null;
$page=filter_var($_GET['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10000]])?:1;
$rows=$history=[];$detail=null;$more=false;
try {
    if($selected!==null){$detail=bl_feedback_rows($conn,bl_feedback_sql($feedbackRole,true),'ii',[$uid,$selected])[0]??null;if(!$detail)bl_course_abort(403,'Submission unavailable.');}
    if($method==='POST'){
        if(!$teacher||!$detail)bl_course_abort(403,'Teacher submission context required.');
        bl_course_post();if(bl_auth_post('action')!=='feedback'||bl_course_id($_POST['submission_id']??null)!==$selected)bl_course_abort(400,'Invalid feedback action.');
        try{bl_feedback_add($conn,$uid,$selected,(int)$detail['course_id'],bl_feedback_text($_POST['feedback_text']??null));bl_course_notice('Feedback published.');}
        catch(DomainException $e){bl_course_notice($e->getMessage());}
        catch(Throwable $e){error_log('BlueLearn C1.5: feedback transaction failed');bl_course_notice('Feedback could not be saved.');}
        bl_auth_redirect($route.'?submission_id='.$selected);
    }
    if($detail){$history=bl_feedback_rows($conn,'SELECT f.feedback_text,f.created_at FROM assignment_feedback f WHERE f.submission_id=? ORDER BY f.id DESC LIMIT 31 OFFSET ?','ii',[$selected,($page-1)*30]);$more=count($history)>30;if($more)array_pop($history);}
    else{$rows=bl_feedback_rows($conn,bl_feedback_sql($feedbackRole,false),'ii',[$uid,($page-1)*30]);$more=count($rows)>30;if($more)array_pop($rows);}
}catch(Throwable $e){error_log('BlueLearn C1.5: feedback workspace unavailable');bl_course_abort(503,'Feedback unavailable. Ask your administrator to verify migration 008.');}
require dirname(__DIR__).'/Views/AssignmentFeedback.php';
