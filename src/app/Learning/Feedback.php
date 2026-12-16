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
