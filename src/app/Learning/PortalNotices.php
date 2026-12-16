<?php

function bl_notice_add(mysqli $db, int $recipient, ?int $course, string $kind, int $item, string $event): void
{
    $db->execute_query(
        'INSERT INTO portal_notices (recipient_id,course_id,kind,item_id,event_key) VALUES (?,?,?,?,?)
         ON DUPLICATE KEY UPDATE id=portal_notices.id',
        [$recipient, $course, $kind, $item, $event]
    );
}

function bl_notice_course(mysqli $db, int $course, string $kind, int $item, string $event): void
{
    $db->execute_query(
        "INSERT INTO portal_notices (recipient_id,course_id,kind,item_id,event_key)
         SELECT DISTINCT e.user_id,e.course_id,?,?,? FROM enrolled_course e
         JOIN users u ON u.id=e.user_id AND u.role='student' WHERE e.course_id=?
         ON DUPLICATE KEY UPDATE id=portal_notices.id",
        [$kind, $item, $event, $course]
    );
}

function bl_notice_scope(string $role): string
{
    $teacher = $role === 'teacher';
    $unfinishedTask = $teacher ? '1=1' : 'NOT EXISTS (SELECT 1 FROM task_submissions r WHERE r.task_id=t.id AND r.user_id=n.recipient_id)';
    $unfinishedLesson = $teacher ? '1=1' : 'NOT EXISTS (SELECT 1 FROM lesson_completion r WHERE r.lesson_id=l.id AND r.user_id=n.recipient_id)';
    $unfinishedQuiz = $teacher ? '1=1' : 'NOT EXISTS (SELECT 1 FROM quiz_attempts r WHERE r.quiz_id=q.id AND r.user_id=n.recipient_id)';
    $membership = $teacher
        ? 'c.teacher_id=n.recipient_id'
        : 'EXISTS (SELECT 1 FROM enrolled_course e WHERE e.course_id=c.id AND e.user_id=n.recipient_id)';
    $submissionAccess = $teacher
        ? "n.kind='submission' AND EXISTS (SELECT 1 FROM enrolled_course r WHERE r.course_id=c.id AND r.user_id=s.user_id)"
        : "n.kind IN ('receipt','result') AND s.user_id=n.recipient_id";
    return " FROM portal_notices n LEFT JOIN courses c ON c.id=n.course_id
        LEFT JOIN announcements a ON n.kind='announcement' AND a.id=n.item_id
        LEFT JOIN task_submissions s ON n.kind IN ('submission','receipt','result') AND s.id=n.item_id
        LEFT JOIN tasks st ON st.id=s.task_id AND st.course_id=c.id
        LEFT JOIN tasks t ON n.kind IN ('task','task_deadline','task_due') AND t.id=n.item_id AND t.course_id=c.id
        LEFT JOIN lessons l ON n.kind IN ('lesson','lesson_deadline','lesson_due') AND l.id=n.item_id AND l.course_id=c.id
        LEFT JOIN quizzes q ON n.kind IN ('quiz','quiz_deadline','quiz_due') AND q.id=n.item_id AND q.course_id=c.id
        WHERE n.recipient_id=? AND (a.id IS NOT NULL OR ($membership AND (
            (st.id IS NOT NULL AND $submissionAccess)
            OR (c.archived_at IS NULL AND (
                (t.published=1 AND (n.kind='task' OR ($unfinishedTask AND
                    (n.kind='task_deadline' OR n.event_key=CONCAT('task:due:',t.id,':',t.task_deadline)))))
                OR (l.published=1 AND (n.kind='lesson' OR ($unfinishedLesson AND
                    (n.kind='lesson_deadline' OR n.event_key=CONCAT('lesson:due:',l.id,':',l.deadline)))))
                OR (q.published_at IS NOT NULL AND (n.kind='quiz' OR ($unfinishedQuiz AND
                    (n.kind='quiz_deadline' OR n.event_key=CONCAT('quiz:due:',q.id,':',q.deadline)))))
            ))
        )))";
}

function bl_notice_target(array $notice): string
{
    $id = (int)$notice['item_id'];
    $course = (int)$notice['course_id'];
    return match ($notice['kind']) {
        'submission' => 'review_submissions.php?submission_id='.$id,
        'receipt', 'result' => 'student_view_score.php?submission_id='.$id,
        'task', 'task_deadline', 'task_due' => ($notice['role'] ?? '')==='teacher'
            ? 'teacher_content.php?course_id='.$course.'&preview_kind=task&preview='.$id : 'student_tasks.php?course_id='.$course.'#task-'.$id,
        'lesson', 'lesson_deadline', 'lesson_due' => ($notice['role'] ?? '')==='teacher'
            ? 'teacher_content.php?course_id='.$course.'&preview_kind=lesson&preview='.$id : 'student_tasks.php?course_id='.$course.'#lesson-'.$id,
        'quiz', 'quiz_deadline', 'quiz_due' => (($notice['role']??'')==='teacher'?'teacher_quizzes.php':'student_quizzes.php')
            .'?course_id='.$course.'&quiz_id='.$id,
        'announcement' => 'announcements.php?announcement_id='.$id,
    };
}


function bl_notice_deadline_change(mysqli $db, int $course, string $kind, int $item): void
{
    // Each real date change has a new revision; repeated requests with the same date do not emit another event.
    $revision = $db->execute_query(
        "SELECT MAX(id) FROM course_content_revisions WHERE course_id=? AND kind=? AND item_id=?",
        [$course,$kind,$item]
    )->fetch_row()[0];
    bl_notice_course($db,$course,$kind.'_deadline',$item,"$kind:deadline:$item:$revision");
}

function bl_notice_reminders(mysqli $db, string $role, int $recipient): void
{
    $teacher = $role === 'teacher';
    foreach ([
        'task'=>['tasks','task_deadline','task_submissions','task_id'],
        'lesson'=>['lessons','deadline','lesson_completion','lesson_id'],
        'quiz'=>['quizzes','deadline','quiz_attempts','quiz_id'],
    ] as $kind=>[$table,$deadline,$records,$foreignKey]) {
        $scope = $teacher
            ? 'c.teacher_id=?'
            : 'EXISTS (SELECT 1 FROM enrolled_course e WHERE e.course_id=c.id AND e.user_id=?)
               AND NOT EXISTS (SELECT 1 FROM '.$records.' r WHERE r.'.$foreignKey.'=a.id AND r.user_id=?)';
        $published = $kind==='quiz'?'a.published_at IS NOT NULL':'a.published=1';
        $event = "CONCAT('$kind:due:',a.id,':',a.$deadline)";
        $db->execute_query(
            "INSERT INTO portal_notices (recipient_id,course_id,kind,item_id,event_key)
             SELECT ?,c.id,'{$kind}_due',a.id,$event FROM $table a JOIN courses c ON c.id=a.course_id
             WHERE c.archived_at IS NULL AND $published AND a.$deadline BETWEEN NOW() AND NOW()+INTERVAL 7 DAY
             AND $scope AND NOT EXISTS
                 (SELECT 1 FROM portal_notices n WHERE n.recipient_id=? AND n.event_key=$event)
             ON DUPLICATE KEY UPDATE id=portal_notices.id",
            $teacher ? [$recipient,$recipient,$recipient] : [$recipient,$recipient,$recipient,$recipient]
        );
    }
}

function bl_notice_rows(mysqli $db, string $role, int $recipient, string $filter, int $page): array
{
    $sql = "SELECT n.*,c.course_name,COALESCE(a.title,st.task_name,t.task_name,l.title,q.title) AS title,
            COALESCE(t.task_deadline,l.deadline,q.deadline) AS deadline,
            CASE WHEN n.kind='submission' THEN
                (SELECT CONCAT_WS(' ',u.fname,u.lname) FROM users u WHERE u.id=s.user_id) END AS student_name".bl_notice_scope($role);
    $sql .= match ($filter) {
        'unread'=>' AND n.read_at IS NULL',
        'upcoming'=>" AND n.kind IN ('task_due','lesson_due','quiz_due') AND COALESCE(t.task_deadline,l.deadline,q.deadline)>=NOW()",
        'past'=>" AND n.kind IN ('task_due','lesson_due','quiz_due') AND COALESCE(t.task_deadline,l.deadline,q.deadline)<NOW()",
        'updates'=>" AND n.kind NOT IN ('task_due','lesson_due','quiz_due')",
        default=>'',
    };
    return $db->execute_query($sql.' ORDER BY n.id DESC LIMIT 31 OFFSET ?',[$recipient,($page-1)*30])->fetch_all(MYSQLI_ASSOC);
}

function bl_notice_claim_save(mysqli $db, int $actor, string $action, mixed $key): bool
{
    // Legacy forms without a request key still use the same transaction and notice writes.
    if ($key===null) return true;
    if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/D',$key)) {
        throw new DomainException('Invalid save request. Reopen the form.');
    }
    $db->execute_query(
        'INSERT INTO portal_save_requests (actor_id,action_name,request_key) VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE request_key=portal_save_requests.request_key',
        [$actor,$action,$key]
    );
    return $db->affected_rows===1;
}
