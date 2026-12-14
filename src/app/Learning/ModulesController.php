<?php
if(!isset($moduleRole)||!in_array($moduleRole,['student','teacher'],true)){http_response_code(403);exit('Forbidden');}
require_once dirname(__DIR__,2).'/pages/course_security.php';
require_once __DIR__.'/Modules.php';
bl_auth_session();require dirname(__DIR__,2).'/pages/connection.php';
$me=bl_session_guard($conn,$moduleRole);$uid=(int)$me['id'];$teacher=$moduleRole==='teacher';
$route=$teacher?'teacher_modules.php':'student_modules.php';
header('Cache-Control: private, no-store');
$method=$_SERVER['REQUEST_METHOD']??'';
if($method!=='GET'&&($method!=='POST'||!$teacher)){header('Allow: '.($teacher?'GET, POST':'GET'));bl_course_abort(405,'Method not allowed.');}
$course=isset($_GET['course_id'])?bl_course_id($_GET['course_id']):null;
$page=bl_modules_page($_GET['page']??null);
if($method==='POST'){
    bl_course_post();if($course===null)bl_course_abort(400,'Course required.');
    bl_course_owner($conn,$course,$uid);
    $action=bl_auth_post('action');$post=$_POST;
    if(in_array($action,['edit','delete','assign','remove','reorder','visibility'],true))$post['module_id']=bl_course_id($post['module_id']??null);
    if($action==='assign'){ $v=$post['activity']??null;if(!is_string($v)||!preg_match('/^(lesson|task|quiz):([1-9][0-9]{0,9})$/D',$v,$m))bl_course_abort(400,'Invalid activity.');$post['kind']=$m[1];$post['item_id']=bl_course_id($m[2]); }
    if(in_array($action,['remove','reorder'],true))$post['entry_id']=bl_course_id($post['entry_id']??null);
    try{bl_modules_change($conn,$course,$uid,$action,$post);$_SESSION['bl_module_notice']='Module organization saved.';}
    catch(DomainException $e){$_SESSION['bl_module_notice']=$e->getMessage();}
    catch(Throwable $e){error_log('BlueLearn: module update failed');bl_course_abort(503,'Modules unavailable. Confirm migration 009 and try again.');}
    bl_auth_redirect($route.'?course_id='.$course);
}
$notice=$_SESSION['bl_module_notice']??'';unset($_SESSION['bl_module_notice']);
$courses=[];$selected=null;$modules=[];$items=[];$candidates=[];$more=false;
try{
    if($course===null){$rows=bl_modules_rows($conn,bl_modules_courses_sql($moduleRole),'ii',[$uid,($page-1)*20]);$more=count($rows)>20&&$page<10000;$courses=array_slice($rows,0,20);}
    else{
        $selected=bl_modules_rows($conn,'SELECT c.id,c.course_name FROM courses c WHERE c.id=? AND '.bl_modules_scope($moduleRole),'ii',[$course,$uid])[0]??null;
        if(!$selected)bl_course_abort(403,'Course unavailable.');
        $modules=bl_modules_rows($conn,bl_modules_list_sql($moduleRole),'ii',[$course,$uid]);
        $args=bl_modules_item_args($moduleRole,$course,$uid);$rows=bl_modules_rows($conn,bl_modules_items_sql($moduleRole),str_repeat('i',count($args)),$args);
        if(count($modules)>50||count($rows)>500)bl_course_abort(503,'Module organization exceeds supported limits.');
        foreach($rows as $row)$items[(int)$row['module_id']][]=$row;
        $rows=bl_modules_rows($conn,bl_modules_candidates_sql($moduleRole),'iiiiiii',[$course,$uid,$course,$uid,$course,$uid,($page-1)*30]);$more=count($rows)>30&&$page<10000;$candidates=array_slice($rows,0,30);
    }
}catch(Throwable $e){error_log('BlueLearn: module read failed');bl_course_abort(503,'Modules temporarily unavailable. Confirm migration 009.');}
$conn->close();require dirname(__DIR__).'/Views/CourseModules.php';
