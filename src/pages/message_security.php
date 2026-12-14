<?php
require_once dirname(__DIR__).'/app/Support/Http.php';
require_once __DIR__ . '/course_security.php';
function bl_msg_escape($v): string { return bl_http_escape($v); }
function bl_msg_page(string $role,bool $chat=false): string {
    return $role==='teacher' ? ($chat?'teacher_messaging.php':'teacher_message.php') : ($chat?'messaging.php':'message.php');
}
function bl_msg_peer(mysqli $conn,array $me,int $peer): array {
    $id=(int)$me['id']; $teacher=$me['role']==='teacher'?$id:$peer; $student=$me['role']==='student'?$id:$peer;
    $role=$me['role']==='teacher'?'student':'teacher';
    $sql='SELECT u.id,u.username FROM users u WHERE u.id=? AND u.role=? AND u.is_verified=1 AND COALESCE(u.is_blocked,0)=0 AND EXISTS (SELECT 1 FROM enrolled_course e JOIN courses c ON c.id=e.course_id WHERE e.user_id=? AND c.teacher_id=?)';
    $st=$conn->prepare($sql); $st->bind_param('isii',$peer,$role,$student,$teacher); $st->execute(); $row=$st->get_result()->fetch_assoc(); $st->close();
    if (!$row) { bl_course_abort(403,'Conversation unavailable.'); } return $row;
}
function bl_msg_contacts(mysqli $conn,array $me): mysqli_result {
    $id=(int)$me['id']; $role=$me['role']==='teacher'?'student':'teacher';
    $match=$me['role']==='teacher'?'e.user_id=u.id AND c.teacher_id=?':'e.user_id=? AND c.teacher_id=u.id';
    $st=$conn->prepare('SELECT u.id,u.username FROM users u WHERE u.role=? AND u.is_verified=1 AND COALESCE(u.is_blocked,0)=0 AND EXISTS (SELECT 1 FROM enrolled_course e JOIN courses c ON c.id=e.course_id WHERE '.$match.') ORDER BY u.username,u.id');
    $st->bind_param('si',$role,$id); $st->execute(); $res=$st->get_result(); $st->close(); return $res;
}
function bl_msg_history(mysqli $conn,int $me,int $peer,int $before): array {
    $st=$conn->prepare('SELECT id,sender_id,message,created_at FROM messages WHERE ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)) AND id<? ORDER BY id DESC LIMIT 101');
    $st->bind_param('iiiii',$me,$peer,$peer,$me,$before); $st->execute(); $rows=$st->get_result()->fetch_all(MYSQLI_ASSOC); $st->close();
    $older=count($rows)>100; if($older)array_pop($rows); return [array_reverse($rows),$older];
}
function bl_msg_text($value): string {
    if (!is_string($value) || !preg_match('//u',$value)) { bl_course_abort(422,'Invalid message.'); }
    $value=trim($value);
    if ($value==='' || strlen($value)>8000 || str_contains($value,"\0")) { bl_course_abort(422,'Enter a message of up to 8,000 UTF-8 bytes.'); }
    return $value;
}
function bl_msg_color($value,string $fallback): string {
    return is_string($value)&&preg_match('/^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/iD',$value)?$value:$fallback;
}
function bl_msg_image($value,string $fallback): string {
    // Only ordinary local image paths. No external URLs, schemes, traversal beyond known project-relative prefix or markup.
    if(!is_string($value)||str_starts_with($value,'//')||str_contains($value,'\\')||str_contains($value,'..')||!preg_match('~^/?[a-zA-Z0-9_ /.-]+\.(?:png|jpe?g|webp|gif)$~iD',$value))return $fallback;
    return $value;
}
function bl_msg_rate(): void {
    $now=time(); $events=$_SESSION['bl_msg_send_times']??[];
    $events=array_values(array_filter(is_array($events)?$events:[],fn($t)=>is_int($t)&&$t>$now-60&&$t<=$now));
    if(count($events)>=15){ header('Retry-After: 60'); bl_course_abort(429,'Too many messages. Try again in a minute.'); }
    $events[]=$now; $_SESSION['bl_msg_send_times']=$events;
}
