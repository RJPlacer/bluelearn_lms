<?php
require_once __DIR__ . '/admin_security.php';bl_auth_session();require __DIR__ . '/connection.php';$admin=bl_admin_guard($conn);$aid=(int)$admin['id'];
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
    bl_admin_post();$action=bl_auth_post('action');
    if($action==='logout'){bl_admin_log($aid,'logout');$_SESSION=[];session_regenerate_id(true);session_destroy();bl_auth_redirect('admin_login.php');}
    if(!in_array($action,['block','unblock','auto_slide'],true))bl_admin_abort(400,'Unknown action.');
    try{
        if($action==='auto_slide'){
            $auto=bl_auth_post('auto_slide');if(!in_array($auto,['0','1'],true))bl_admin_abort(400,'Invalid slideshow setting.');
            $v=(int)$auto;$st=$conn->prepare('UPDATE system_design SET is_auto_slide=? WHERE id=2');$st->bind_param('i',$v);$st->execute();$st->close();bl_admin_log($aid,$action);bl_admin_notice('Slideshow setting saved.');
        }
        $id=bl_admin_id($_POST['user_id']??null);$blocked=$action==='block'?1:0;$status=$blocked?'blocked':'unblocked';
        $st=$conn->prepare('UPDATE users SET is_blocked=?,status=?,failed_attempts=0,last_failed=NULL WHERE id=? AND role IN (\'student\',\'teacher\')');$st->bind_param('isi',$blocked,$status,$id);$st->execute();$st->close();bl_admin_log($aid,$action,$id);bl_admin_notice('Account restriction updated.');
    }catch(Throwable $e){error_log('BlueLearn administrator operation failed');bl_admin_abort(503,'Operation unavailable.');}
}
if(($_SERVER['REQUEST_METHOD']??'')!=='GET')bl_admin_abort(405,'Method not allowed.');
$q=trim(is_string($_GET['q']??null)?$_GET['q']:'');$q=substr($q,0,50);$like='%'.$q.'%';
$page=filter_var($_GET['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]])?:1;$offset=($page-1)*50;
$st=$conn->prepare('SELECT id,username,role,is_verified,is_blocked FROM users WHERE username LIKE ? ORDER BY id LIMIT 51 OFFSET ?');$st->bind_param('si',$like,$offset);$st->execute();$users=$st->get_result()->fetch_all(MYSQLI_ASSOC);$st->close();$more=count($users)>50;if($more)array_pop($users);
$design=$conn->query('SELECT header_bg,left_menu_bg,right_menu_bg,body_bg,title_color,font_color,right_font_color,is_auto_slide FROM system_design WHERE id=2')->fetch_assoc()??[];
$notice=$_SESSION['bl_admin_notice']??'';unset($_SESSION['bl_admin_notice']);
// B2: render the authenticated administrator dashboard.
require dirname(__DIR__).'/app/Views/AdminDashboard.php';
