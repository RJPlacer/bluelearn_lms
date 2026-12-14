<?php
require_once __DIR__ . '/message_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
$me=bl_session_guard($conn);
bl_course_post();
$peer=bl_course_id($_POST['receiver_id']??null);
$message=bl_msg_text($_POST['message']??null);
bl_msg_peer($conn,$me,$peer);
bl_msg_rate();
$id=(int)$me['id'];
try {
    // Sender is always derived from the authenticated session, never from POST.
    $st=$conn->prepare('INSERT INTO messages (sender_id,receiver_id,message,active_user) VALUES (?,?,?,0)');
    $st->bind_param('iis',$id,$peer,$message); $st->execute(); $st->close();
} catch(Throwable $e) { bl_course_abort(500,'Unable to send message.'); }
bl_auth_redirect(bl_msg_page($me['role'],true).'?chosen_id='.$peer);
