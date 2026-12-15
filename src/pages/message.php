<?php
// BlueLearn B6: shared messaging controller; role is fixed by the entry page.
require_once __DIR__.'/message_security.php';
require_once __DIR__.'/inbox_security.php';
bl_auth_session();
require __DIR__.'/connection.php';
$role='student'; $chat=false;
$me=bl_session_guard($conn,$role);
$method=$_SERVER['REQUEST_METHOD']??'';
if($method!=='GET' && !($chat && $method==='POST')) {header('Allow: '.($chat?'GET, POST':'GET'));bl_course_abort(405,'Method not allowed.');}
$user_id=(int)$me['id']; $peer=null; $messages=[]; $older=false; $before=null; $through=0;
$q=bl_inbox_search($_GET['q']??'');$page=bl_inbox_page($_GET['page']??1);
$tracking=bl_inbox_tracking($conn);
$liveRequest=$method==='GET' && ($_GET['bl_live']??null)==='1';
header('Cache-Control: private, no-store');
$notice=$liveRequest?'':($_SESSION['bl_inbox_notice']??'');
if(!$liveRequest)unset($_SESSION['bl_inbox_notice']);
if($chat){
    if(!isset($_GET['chosen_id'])){if($method==='POST')bl_course_abort(400,'Conversation required.');bl_auth_redirect(bl_msg_page($role));}
    $chosen_id=bl_course_id($_GET['chosen_id']);$peer=bl_msg_peer($conn,$me,$chosen_id);
    if($method==='POST'){
        bl_course_post();
        if(($_POST['action']??null)!=='mark_read' || bl_course_id($_POST['receiver_id']??null)!==$chosen_id)bl_course_abort(400,'Invalid read action.');
        if(!$tracking)bl_course_abort(503,'Read tracking is not installed.');
        $cutoff=bl_course_id($_POST['through']??null);
        bl_inbox_mark($conn,$user_id,$chosen_id,$cutoff);
        $_SESSION['bl_inbox_notice']='Messages marked as read.';
        bl_auth_redirect(bl_msg_page($role,true).'?chosen_id='.$chosen_id);
    }
    $before=isset($_GET['before'])?bl_course_id($_GET['before']):null;
    [$messages,$older]=bl_msg_history($conn,$user_id,$chosen_id,$before??2147483648);
    $through=bl_inbox_cutoff($messages,$chosen_id);
}
[$contacts,$more]=bl_inbox_contacts($conn,$me,$q,$page,$tracking);
if($tracking && $chat)$unread=bl_inbox_unread($conn,$user_id,$chosen_id);else $unread=0;
$conn->close();
require dirname(__DIR__).'/app/Views/Messaging.php';
