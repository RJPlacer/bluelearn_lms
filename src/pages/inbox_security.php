<?php
require_once __DIR__.'/message_security.php';
function bl_inbox_search($raw): string {
    if(!is_string($raw)||!preg_match('//u',$raw)||strlen($raw)>200||preg_match('/[\x00-\x1f\x7f]/',$raw))return '';
    return trim($raw);
}
function bl_inbox_page($raw): int {
    if((!is_string($raw)&&!is_int($raw))||!preg_match('/^[0-9]{1,6}$/D',(string)$raw))return 1;
    return max(1,min(100000,(int)$raw));
}
function bl_inbox_tracking(mysqli $conn): bool {
    // Allow existing messaging to continue before optional migration 005 is imported.
    try {$r=$conn->query("SHOW COLUMNS FROM messages LIKE 'read_at'");$ok=$r->num_rows===1;$r->close();return $ok;}
    catch(Throwable $e){error_log('BlueLearn: read tracking schema check failed');return false;}
}
function bl_inbox_contact_scope(string $role): string {
    $match=$role==='teacher'?'e.user_id=u.id AND c.teacher_id=?':'e.user_id=? AND c.teacher_id=u.id';
    return 'u.role=? AND u.is_verified=1 AND COALESCE(u.is_blocked,0)=0
        AND EXISTS (SELECT 1 FROM enrolled_course e JOIN courses c ON c.id=e.course_id WHERE '.$match.')';
}
function bl_inbox_contacts(mysqli $conn,array $me,string $q,int $page,bool $tracking): array {
    $id=(int)$me['id'];$role=$me['role']==='teacher'?'student':'teacher';
    // Fixed join alternatives. Only eligible, verified, unblocked course contacts appear.
    $select=$tracking?'COALESCE(m.unread_count,0)':'0';
    $join=$tracking?' LEFT JOIN (SELECT sender_id,COUNT(*) AS unread_count FROM messages WHERE receiver_id=? AND read_at IS NULL GROUP BY sender_id) m ON m.sender_id=u.id ':'';
    $sql='SELECT u.id,u.username,'.$select.' AS unread_count FROM users u'.$join.' WHERE '.bl_inbox_contact_scope($me['role']).' AND LOCATE(?,u.username)>0 ORDER BY unread_count DESC,u.username,u.id LIMIT 41 OFFSET ?';
    // LOCATE('',name) returns 1 on MySQL; a blank search lists all eligible contacts.
    $offset=($page-1)*40;$st=$conn->prepare($sql);
    if($tracking)$st->bind_param('isisi',$id,$role,$id,$q,$offset);else $st->bind_param('sisi',$role,$id,$q,$offset);
    $st->execute();$rows=$st->get_result()->fetch_all(MYSQLI_ASSOC);$st->close();$more=count($rows)>40;if($more)array_pop($rows);return [$rows,$more];
}
function bl_inbox_unread_total(mysqli $conn, array $me): ?int {
    if (!bl_inbox_tracking($conn)) return null;
    $id=(int)$me['id'];
    $peerRole=$me['role']==='teacher'?'student':'teacher';
    return (int)$conn->execute_query(
        'SELECT COUNT(*) FROM messages m JOIN users u ON u.id=m.sender_id
         WHERE m.receiver_id=? AND m.read_at IS NULL AND '.bl_inbox_contact_scope($me['role']),
        [$id,$peerRole,$id]
    )->fetch_row()[0];
}
function bl_inbox_cutoff(array $messages,int $peer): int {
    $max=0;foreach($messages as $row){if((int)$row['sender_id']===$peer)$max=max($max,(int)$row['id']);}return $max;
}
function bl_inbox_unread(mysqli $conn,int $me,int $peer): int {
    $st=$conn->prepare('SELECT COUNT(*) AS n FROM messages WHERE receiver_id=? AND sender_id=? AND read_at IS NULL');$st->bind_param('ii',$me,$peer);$st->execute();$n=(int)$st->get_result()->fetch_assoc()['n'];$st->close();return $n;
}
function bl_inbox_mark(mysqli $conn,int $me,int $peer,int $through): void {
    // The caller has already checked course relationship, role, CSRF and session.
    // Verify the cutoff identifies an incoming message from this peer before updating.
    $st=$conn->prepare('SELECT id FROM messages WHERE id=? AND sender_id=? AND receiver_id=?');$st->bind_param('iii',$through,$peer,$me);$st->execute();$exists=$st->get_result()->fetch_assoc();$st->close();
    if(!$exists)bl_course_abort(400,'Invalid message boundary.');
    $st=$conn->prepare('UPDATE messages SET read_at=NOW() WHERE sender_id=? AND receiver_id=? AND id<=? AND read_at IS NULL');$st->bind_param('iii',$peer,$me,$through);$st->execute();$st->close();
}
