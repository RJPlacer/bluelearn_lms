<?php
// C1.5: all reads are scoped to the current role and active enrollment.
function bl_feedback_sql(string $role,bool $detail): string {
    if (!in_array($role,['student','teacher'],true)) throw new InvalidArgumentException('Invalid role');
    return "SELECT s.id,s.task_id,s.user_id,s.submitted_at,s.grade,t.task_name,t.total_score,c.id AS course_id,c.course_name,u.username,
       (SELECT COUNT(*) FROM task_submissions d WHERE d.task_id=s.task_id AND d.user_id=s.user_id) AS copies,
       (SELECT COUNT(*) FROM assignment_feedback f WHERE f.submission_id=s.id) AS feedback_count
       FROM task_submissions s JOIN tasks t ON t.id=s.task_id JOIN courses c ON c.id=t.course_id JOIN users u ON u.id=s.user_id
       WHERE u.role='student' AND EXISTS (SELECT 1 FROM enrolled_course e WHERE e.course_id=c.id AND e.user_id=s.user_id)
       AND ".($role==='teacher'?'c.teacher_id=?':'s.user_id=?').($detail?' AND s.id=?':' ORDER BY s.submitted_at DESC,s.id DESC LIMIT 31 OFFSET ?');
}
function bl_feedback_rows(mysqli $conn,string $sql,string $types,array $args): array {
    $st=$conn->prepare($sql);try{$st->bind_param($types,...$args);$st->execute();return $st->get_result()->fetch_all(MYSQLI_ASSOC);}finally{$st->close();}
}
function bl_feedback_text($raw): string {
    if(!is_string($raw)||!preg_match('//u',$raw))throw new DomainException('Enter valid feedback.');
    $value=trim($raw);if($value===''||strlen($value)>4000||str_contains($value,"\0"))throw new DomainException('Feedback must be 1–4000 UTF-8 bytes.');return $value;
}
function bl_feedback_add(mysqli $conn,int $teacher,int $submission,int $course,string $text): void {
    $conn->begin_transaction();
    try {
        // Serialize against course operations; recheck authorization under the lock.
        bl_course_owner($conn,$course,$teacher,true);
        $rows=bl_feedback_rows($conn,bl_feedback_sql('teacher',true),'ii',[$teacher,$submission]);
        if(count($rows)!==1||(int)$rows[0]['course_id']!==$course||(int)$rows[0]['copies']!==1)throw new DomainException('Submission unavailable or ambiguous.');
        $st=$conn->prepare('SELECT id FROM task_submissions WHERE id=? FOR UPDATE');$st->bind_param('i',$submission);$st->execute();$found=$st->get_result()->fetch_assoc();$st->close();if(!$found)throw new DomainException('Submission unavailable.');
        $st=$conn->prepare('INSERT INTO assignment_feedback (submission_id,teacher_id,feedback_text) VALUES (?,?,?)');$st->bind_param('iis',$submission,$teacher,$text);$st->execute();$st->close();$conn->commit();
    } catch(Throwable $e){$conn->rollback();throw $e;}
}
