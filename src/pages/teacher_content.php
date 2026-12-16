<?php
require_once __DIR__.'/task_security.php';
require_once dirname(__DIR__).'/app/Learning/Content.php';
bl_auth_session();
require __DIR__.'/connection.php';
$me=bl_session_guard($conn,'teacher');$teacher=true;$uid=bl_auth_id('teacher');$route='teacher_content.php';
header('Cache-Control: private, no-store');
$method=$_SERVER['REQUEST_METHOD']??'GET';
if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');bl_course_abort(405,'GET or POST required.');}
$course=isset($_GET['course_id'])?bl_course_id($_GET['course_id']):null;
if ($course===null) {
    if ($method==='POST') bl_course_abort(400,'Select a course.');
    $list = array_intersect_key($_GET,array_flip(['q','catalog','page']));
    bl_auth_redirect('teacher_courses.php'.($list?'?'.http_build_query($list):''));
}
$editors = ($_GET['editors']??null)==='1';
$kind=is_string($_GET['kind']??null)&&in_array($_GET['kind'],['all',...array_keys(bl_content_types())],true)?$_GET['kind']:'all';
$state=is_string($_GET['state']??null)&&in_array($_GET['state'],['all','draft','published'],true)?$_GET['state']:'all';
$sort=is_string($_GET['sort']??null)&&in_array($_GET['sort'],['position','title','updated'],true)?$_GET['sort']:'position';
$page=filter_var($_GET['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10000]])?:1;
$history=$previewDetails=[];
$preview=null;
try{
    $search=bl_content_text($_GET['q']??'',200);
    $c=bl_content_course($conn,$course,$uid);
    if($method==='POST'){
        bl_course_post();
        $action=bl_auth_post('action');
        if(in_array($action,['visibility','reorder','duplicate'],true))bl_course_id($_POST['item_id']??null);
        try{$course=bl_content_change($conn,$course,$uid,$action,$_POST);bl_course_notice('Content workspace updated.');}
        catch(DomainException $e){bl_course_notice($e->getMessage());}
        catch(Throwable $e){error_log('BlueLearn C2.1: content operation failed');bl_course_notice('Content operation failed; no changes saved.');}
        bl_auth_redirect($route.'?course_id='.$course);
    }
    $items=bl_content_list($conn,$course,$uid,$kind,$state,$sort,$search,$page);$more=count($items)>25;$items=array_slice($items,0,25);
    if(isset($_GET['preview'],$_GET['preview_kind'])){
        $previewKind=bl_content_kind($_GET['preview_kind']);$previewId=bl_course_id($_GET['preview']);$preview=bl_content_item($conn,$course,$previewKind,$previewId);
        if($previewKind==='quiz')$previewDetails=bl_content_rows($conn,'SELECT prompt,option_a,option_b,option_c,option_d FROM quiz_questions WHERE quiz_id=? ORDER BY id LIMIT 31','i',[$previewId]);
        if($previewKind==='task')$previewDetails=bl_content_rows($conn,'SELECT criteria_name,weight_percentage FROM grading_criteria WHERE task_id=? ORDER BY id','i',[$previewId]);
        if($previewKind==='module')$previewDetails=bl_content_rows($conn,'SELECT position,lesson_id,task_id,quiz_id FROM course_module_items WHERE module_id=? ORDER BY position,id LIMIT 501','i',[$previewId]);
    }
    if(isset($_GET['history'])){
        $historyPage=filter_var($_GET['history_page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10000]])?:1;$historyKind=$historyId=null;
        if(isset($_GET['history_kind'],$_GET['history_id'])){$historyKind=bl_content_kind($_GET['history_kind']);$historyId=bl_course_id($_GET['history_id']);}
        $history=bl_content_rows($conn,'SELECT kind,item_id,action,snapshot,created_at FROM course_content_revisions WHERE course_id=?'.($historyKind?' AND kind=? AND item_id=?':'').' ORDER BY id DESC LIMIT 26 OFFSET ?',$historyKind?'isii':'ii',$historyKind?[$course,$historyKind,$historyId,($historyPage-1)*25]:[$course,($historyPage-1)*25]);
        $historyMore=count($history)>25;$history=array_slice($history,0,25);
    }
}catch(DomainException $e){bl_course_abort(403,'Course or content unavailable.');}
catch(Throwable $e){error_log('BlueLearn C2.1: workspace unavailable');bl_course_abort(503,'Content workspace unavailable. Verify migrations 010 and 011.');}
if ($editors && $c && $c['archived_at']===null) {
    require_once dirname(__DIR__).'/app/Views/TeacherPage.php';
    $course_id = $course;
    $lessons_result = $conn->execute_query('SELECT * FROM lessons WHERE course_id=? ORDER BY content_position,id',[$course]);
    $tasks_result = $conn->execute_query('SELECT * FROM tasks WHERE course_id=? ORDER BY content_position,id',[$course]);
}
require dirname(__DIR__).'/app/Views/ContentWorkspace.php';
