<?php
// C1.1: read-only planner. All rows are scoped to the authenticated student.
function bl_planner_filter($raw): string {
    return is_string($raw) && in_array($raw,['all','open','overdue','submitted','review','lesson','quiz'],true) ? $raw : 'all';
}
function bl_planner_page($raw): int {
    return is_string($raw) && preg_match('/^[0-9]{1,6}$/D',$raw) ? max(1,min(10000,(int)$raw)) : 1;
}
function bl_planner_sql(): string {
    return <<<'SQL'
SELECT * FROM (
    SELECT 'task' AS kind,t.id AS item_id,c.id AS course_id,c.course_name,
           t.task_name AS title,t.task_deadline AS due_at,t.duration_minutes,
           CASE WHEN COALESCE(s.submission_count,0)>1 THEN 'review'
                WHEN COALESCE(s.submission_count,0)=1 THEN 'submitted'
                WHEN c.archived_at IS NOT NULL THEN 'closed'
                WHEN t.task_deadline IS NOT NULL AND t.task_deadline<NOW() THEN 'overdue'
                ELSE 'open' END AS state
    FROM tasks t JOIN courses c ON c.id=t.course_id
    LEFT JOIN (SELECT task_id,COUNT(*) AS submission_count FROM task_submissions
               WHERE user_id=? GROUP BY task_id) s ON s.task_id=t.id
    WHERE t.published=1 AND EXISTS (SELECT 1 FROM enrolled_course ec WHERE ec.course_id=c.id AND ec.user_id=?)
    UNION ALL
    SELECT 'lesson',l.id,c.id,c.course_name,l.title,l.deadline,l.duration_minutes,'lesson'
    FROM lessons l JOIN courses c ON c.id=l.course_id
    WHERE l.published=1 AND EXISTS (SELECT 1 FROM enrolled_course ec WHERE ec.course_id=c.id AND ec.user_id=?)
    UNION ALL
    SELECT 'quiz',q.id,c.id,c.course_name,q.title,q.deadline,q.duration_minutes,
           CASE WHEN a.quiz_id IS NOT NULL THEN 'submitted'
                WHEN c.archived_at IS NOT NULL THEN 'closed'
                WHEN q.deadline<=NOW() THEN 'overdue'
                WHEN s.expires_at<=NOW() THEN 'quiz_expired'
                ELSE 'quiz' END
    FROM quizzes q JOIN courses c ON c.id=q.course_id
    LEFT JOIN quiz_attempts a ON a.quiz_id=q.id AND a.user_id=?
    LEFT JOIN quiz_timed_starts s ON s.quiz_id=q.id AND s.user_id=?
    WHERE q.published_at IS NOT NULL AND EXISTS (SELECT 1 FROM enrolled_course ec WHERE ec.course_id=c.id AND ec.user_id=?)
) planner
WHERE (?='all' OR state=? OR kind=?)
ORDER BY CASE WHEN due_at IS NULL THEN 1 ELSE 0 END, due_at, course_id, kind, item_id
LIMIT 31 OFFSET ?
SQL;
}
function bl_planner_items(mysqli $conn,int $student,string $filter,int $page): array {
    if ($student<1 || bl_planner_filter($filter)!==$filter || $page<1 || $page>10000) throw new InvalidArgumentException('Invalid planner context');
    $offset=($page-1)*30;
    $st=$conn->prepare(bl_planner_sql());
    try {
        $st->bind_param('iiiiiisssi',$student,$student,$student,$student,$student,$student,$filter,$filter,$filter,$offset);
        $st->execute();
        $result=$st->get_result();
        $rows=$result->fetch_all(MYSQLI_ASSOC);$result->close();
    } finally {$st->close();}
    $more=count($rows)>30 && $page<10000;
    return ['rows'=>array_slice($rows,0,30),'more'=>$more];
}
function bl_planner_label(string $state): string {
    return ['open'=>'Open for submission','overdue'=>'Deadline passed','closed'=>'Course archived','submitted'=>'Submitted','review'=>'Duplicate submissions — ask teacher','lesson'=>'Lesson','quiz'=>'Available','quiz_expired'=>'Time limit ended'][$state]??'Unavailable';
}
