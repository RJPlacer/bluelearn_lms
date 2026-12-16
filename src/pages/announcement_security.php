<?php
require_once dirname(__DIR__).'/app/Support/Http.php';
require_once __DIR__ . '/message_security.php';
require_once dirname(__DIR__).'/app/Learning/PortalNotices.php';
function bl_announce_escape($value): string { return bl_http_escape($value); }
function bl_announce_text($value, int $max): ?string {
    if (!is_string($value) || !preg_match('//u', $value) || str_contains($value, "\0")) return null;
    $value=trim($value);
    if ($value==='' || strlen($value)>$max) return null;
    return $value;
}
function bl_announce_can_edit($author, int $teacher): bool {
    return $author!==null && $teacher>0 && (int)$author===$teacher;
}
function bl_announce_notice(string $message, int $page = 1): void {
    $_SESSION['bl_announce_notice']=$message;
    bl_auth_redirect($page > 1 ? 'announcements.php?page='.$page : 'announcements.php');
}
function bl_announce_rate(): void {
    $now=time(); $stored=$_SESSION['bl_announce_times']??[];
    $events=array_values(array_filter(is_array($stored)?$stored:[],static fn($t)=>is_int($t)&&$t>$now-60&&$t<=$now));
    if(count($events)>=10){header('Retry-After: 60');bl_course_abort(429,'Too many announcement changes. Try again in a minute.');}
    $events[]=$now; $_SESSION['bl_announce_times']=$events;
}
function bl_announce_mutate(mysqli $conn,int $teacher,int $page = 1): void {
    bl_course_post();
    $action=bl_auth_post('announcement_action');
    if(!in_array($action,['create','update','delete'],true))bl_course_abort(400,'Invalid announcement action.');
    $returnPage = $action === 'create' ? 1 : $page;
    $id=$action==='create'?0:bl_course_id($_POST['id']??null);
    if($action!=='delete'){
        $title=bl_announce_text($_POST['title']??null,255);
        $content=bl_announce_text($_POST['content']??null,12000);
        if($title===null||$content===null)bl_announce_notice('Enter a title up to 255 UTF-8 bytes and content up to 12,000 UTF-8 bytes.',$returnPage);
    }
    bl_announce_rate();
    try {
        if($action==='create'){
            $conn->begin_transaction();
            if (!bl_notice_claim_save($conn,$teacher,'announcement_create',$_POST['request_key']??null)) {
                $conn->commit();
                bl_announce_notice('Announcement already posted.',$returnPage);
            }
            $st=$conn->prepare('INSERT INTO announcements (title,content,author_teacher_id) VALUES (?,?,?)');
            $st->bind_param('ssi',$title,$content,$teacher); $st->execute(); $id=(int)$st->insert_id; $st->close();
            // Announcements are school-wide in the existing announcement board.
            $conn->execute_query(
                "INSERT INTO portal_notices (recipient_id,kind,item_id,event_key)
                 SELECT id,'announcement',?,? FROM users WHERE role IN ('student','teacher') AND id<>?
                 ON DUPLICATE KEY UPDATE id=portal_notices.id", [$id,'announcement:'.$id,$teacher]
            );
            $conn->commit();
        } else {
            // Lock the row and check ownership in the same transaction as the change.
            $conn->begin_transaction();
            $st=$conn->prepare('SELECT author_teacher_id FROM announcements WHERE id=? FOR UPDATE');
            $st->bind_param('i',$id);$st->execute();$row=$st->get_result()->fetch_assoc();$st->close();
            if(!$row||!bl_announce_can_edit($row['author_teacher_id'],$teacher)){
                $conn->rollback();bl_course_abort(403,'Announcement unavailable or not owned by your account.');
            }
            if($action==='update'){
                $st=$conn->prepare('UPDATE announcements SET title=?,content=? WHERE id=? AND author_teacher_id=?');
                $st->bind_param('ssii',$title,$content,$id,$teacher);
            } else {
                $st=$conn->prepare('DELETE FROM announcements WHERE id=? AND author_teacher_id=?');
                $st->bind_param('ii',$id,$teacher);
            }
            $st->execute();$st->close();$conn->commit();
        }
    }catch(Throwable $e){
        try{$conn->rollback();}catch(Throwable $ignored){}
        error_log('BlueLearn: announcement mutation failed');
        bl_course_abort(503,'Announcement changes are unavailable. Verify database migration 003 and contact support.');
    }
    bl_announce_notice(['create'=>'Announcement created.','update'=>'Announcement updated.','delete'=>'Announcement deleted.'][$action],$returnPage);
}
