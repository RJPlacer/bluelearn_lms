<?php
// C1.2: self-reported progress, independent of grades and task submissions.
function bl_progress_courses_sql(): string {
    return <<<'SQL'
SELECT c.id,c.course_name,COUNT(l.id) AS lesson_count,COUNT(p.lesson_id) AS completed_count
FROM courses c LEFT JOIN lessons l ON l.course_id=c.id AND l.published=1
LEFT JOIN lesson_completion p ON p.lesson_id=l.id AND p.user_id=?
WHERE EXISTS (SELECT 1 FROM enrolled_course ec WHERE ec.course_id=c.id AND ec.user_id=?)
GROUP BY c.id,c.course_name ORDER BY c.course_name,c.id LIMIT 21 OFFSET ?
SQL;
}
function bl_progress_lessons_sql(): string {
    return <<<'SQL'
SELECT l.id,l.title,l.deadline,p.completed_at
FROM lessons l LEFT JOIN lesson_completion p ON p.lesson_id=l.id AND p.user_id=?
WHERE l.course_id=? AND l.published=1 AND EXISTS (SELECT 1 FROM enrolled_course ec WHERE ec.course_id=l.course_id AND ec.user_id=?)
ORDER BY l.created_at,l.id LIMIT 31 OFFSET ?
SQL;
}
function bl_progress_percent(int $completed,int $total): int {
    return $total>0 ? max(0,min(100,(int)round(100*$completed/$total))) : 0;
}
function bl_progress_page($raw): int {
    return is_string($raw)&&preg_match('/^[0-9]{1,5}$/D',$raw)?max(1,min(10000,(int)$raw)):1;
}
function bl_progress_rows(mysqli $conn,string $sql,string $types,array $args): array {
    $st=$conn->prepare($sql);
    try {$st->bind_param($types,...$args);$st->execute();$rs=$st->get_result();$rows=$rs->fetch_all(MYSQLI_ASSOC);$rs->close();return $rows;}
    finally {$st->close();}
}
function bl_progress_set(mysqli $conn,int $student,int $course,int $lesson,bool $complete): void {
    // Lock in course -> enrollment -> lesson order. Never accept a user ID from POST.
    $conn->begin_transaction();
    try {
        if (!bl_progress_rows($conn,'SELECT id FROM courses WHERE id=? AND archived_at IS NULL FOR UPDATE','i',[$course])) throw new DomainException('Course unavailable');
        if (!bl_progress_rows($conn,'SELECT enrolled_id FROM enrolled_course WHERE course_id=? AND user_id=? FOR UPDATE','ii',[$course,$student])) throw new DomainException('Enrollment unavailable');
        if (!bl_progress_rows($conn,'SELECT id FROM lessons WHERE id=? AND course_id=? AND published=1 FOR UPDATE','ii',[$lesson,$course])) throw new DomainException('Lesson unavailable');
        $sql=$complete?'INSERT INTO lesson_completion (user_id,lesson_id) VALUES (?,?) ON DUPLICATE KEY UPDATE completed_at=completed_at':'DELETE FROM lesson_completion WHERE user_id=? AND lesson_id=?';
        $st=$conn->prepare($sql);try {$st->bind_param('ii',$student,$lesson);$st->execute();}finally{$st->close();}
        $conn->commit();
    } catch(Throwable $e) {$conn->rollback();throw $e;}
}
