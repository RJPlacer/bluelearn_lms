<?php
require_once dirname(__DIR__, 2).'/pages/grade_security.php';
require_once __DIR__.'/Feedback.php';
require_once __DIR__.'/PortalNotices.php';

const BL_REVIEW_FROM = " FROM task_submissions s
    JOIN tasks t ON t.id=s.task_id
    JOIN courses c ON c.id=t.course_id
    JOIN users u ON u.id=s.user_id AND u.role='student'
    WHERE c.teacher_id=? AND EXISTS
        (SELECT 1 FROM enrolled_course e WHERE e.course_id=c.id AND e.user_id=s.user_id)";

function bl_review_rows(mysqli $db, int $teacher, array $filters, int $submission = 0, ?array $after = null): array
{
    $sql = 'SELECT s.*,t.task_name,t.description,t.file_path AS instructions_file,t.total_score,t.published,
                   c.id AS course_id,c.course_name,c.archived_at,u.username,
                   CONCAT_WS(\' \',u.fname,u.lname) AS student_name,
                   (SELECT COUNT(*) FROM task_submissions d WHERE d.task_id=s.task_id AND d.user_id=s.user_id) AS copies,
                   COALESCE((SELECT version FROM submission_review_versions v WHERE v.submission_id=s.id),0) AS version'
        .BL_REVIEW_FROM;
    $args = [$teacher];
    if ($submission) {
        return $db->execute_query($sql.' AND s.id=?', [$teacher,$submission])->fetch_all(MYSQLI_ASSOC);
    }
    $status = $filters['status'];
    if ($status === 'pending') {
        $sql .= ' AND s.grade IS NULL AND c.archived_at IS NULL AND t.published=1';
    } elseif ($status === 'graded') {
        $sql .= ' AND s.grade IS NOT NULL';
    } elseif ($status === 'duplicates') {
        $sql .= ' AND EXISTS (SELECT 1 FROM task_submissions d WHERE d.task_id=s.task_id AND d.user_id=s.user_id AND d.id<>s.id)';
    }
    foreach (['course_id'=>'c.id','task_id'=>'t.id','student_id'=>'s.user_id'] as $key=>$column) {
        if (!empty($filters[$key])) {
            $sql .= " AND $column=?";
            $args[] = $filters[$key];
        }
    }
    if ($filters['q'] !== '') {
        $sql .= " AND CONCAT_WS(' ',u.fname,u.lname,u.username) LIKE ? ESCAPE '!'";
        $args[] = '%'.strtr($filters['q'], ['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
    }
    $order = 's.submitted_at,s.id';
    if ($after !== null) {
        $sql .= ' AND s.id<>? AND c.archived_at IS NULL AND t.published=1
            AND NOT EXISTS (SELECT 1 FROM task_submissions d WHERE d.task_id=s.task_id AND d.user_id=s.user_id AND d.id<>s.id)';
        $order = '(s.submitted_at>? OR (s.submitted_at=? AND s.id>?)) DESC,'.$order;
        array_push($args,$after['id'],$after['submitted_at'],$after['submitted_at'],$after['id']);
    }
    $args[] = $after === null ? 41 : 1;
    $args[] = $after === null ? (max(1,$filters['page'])-1)*40 : 0;
    return $db->execute_query($sql." ORDER BY $order LIMIT ? OFFSET ?", $args)->fetch_all(MYSQLI_ASSOC);
}

function bl_review_total(mysqli $db, int $teacher): int
{
    return (int)$db->execute_query('SELECT COUNT(*)'.BL_REVIEW_FROM.
        ' AND s.grade IS NULL AND c.archived_at IS NULL AND t.published=1', [$teacher])->fetch_row()[0];
}

function bl_review_roster(mysqli $db, int $teacher, int $task): array
{
    return $db->execute_query(
        "SELECT u.id,u.username,CONCAT_WS(' ',u.fname,u.lname) AS student_name,COUNT(s.id) AS copies,
            MIN(s.id) AS submission_id,MAX(s.grade) AS grade,
            CASE WHEN COUNT(s.id)>0 THEN IF(COUNT(s.id)=1 AND MAX(s.grade) IS NOT NULL,'Graded','Submitted')
                 WHEN t.published=1 AND t.task_deadline<NOW() THEN 'Missing' ELSE 'Not submitted' END AS status
         FROM tasks t JOIN courses c ON c.id=t.course_id
         JOIN users u ON u.role='student' AND EXISTS
             (SELECT 1 FROM enrolled_course e WHERE e.course_id=c.id AND e.user_id=u.id)
         LEFT JOIN task_submissions s ON s.task_id=t.id AND s.user_id=u.id
         WHERE t.id=? AND c.teacher_id=?
         GROUP BY u.id,u.username,u.fname,u.lname,t.published,t.task_deadline
         ORDER BY u.lname,u.fname,u.id", [$task,$teacher]
    )->fetch_all(MYSQLI_ASSOC);
}

function bl_review_save(mysqli $db, int $teacher, array $detail, array $post): void
{
    $id = (int)$detail['id'];
    $db->begin_transaction();
    try {
        // Match the course-first lock order used by submission and content handlers.
        $db->execute_query('SELECT id FROM courses WHERE id=? FOR UPDATE', [$detail['course_id']]);
        $current = bl_review_rows($db,$teacher,[],$id)[0] ?? null;
        if (!$current || (int)$current['copies'] !== 1 || $current['archived_at'] !== null || !(int)$current['published']) {
            throw new DomainException('This submission is unavailable for grading or has duplicate records.');
        }
        if ((string)$current['version'] !== ($post['version'] ?? null)) {
            throw new DomainException('This submission changed since you opened it. Reload the saved review before retrying.');
        }
        $feedback = $post['feedback_text'] ?? '';
        $feedback = is_string($feedback) && trim($feedback) === '' ? '' : bl_feedback_text($feedback);
        $rawScore = $post['grade'] ?? '';
        try {
            $maximum = (int)$current['total_score'];
            if ($maximum<1 || $maximum>100) throw new DomainException('Update the task’s points possible before grading.');
            $score = $rawScore === '' && $current['grade'] === null && $feedback !== ''
                ? null : bl_grade_points($rawScore,$maximum);
        } catch (RuntimeException $error) {
            throw new DomainException('Enter a whole-number score from 0 to '.$maximum.'.');
        }
        if ($score !== null && $score === (int)$current['grade'] && $current['grade'] !== null && $feedback === '') {
            $db->commit();
            return;
        }
        $version = (int)$current['version'] + 1;
        $db->execute_query('UPDATE task_submissions SET grade=? WHERE id=?', [$score,$id]);
        if ($feedback !== '') {
            $db->execute_query(
                'INSERT INTO assignment_feedback (submission_id,teacher_id,feedback_text) VALUES (?,?,?)',
                [$id,$teacher,$feedback]
            );
        }
        $db->execute_query(
            'INSERT INTO submission_review_versions (submission_id,version) VALUES (?,?)
             ON DUPLICATE KEY UPDATE version=version+1', [$id,$version]
        );
        bl_notice_add($db,(int)$current['user_id'],(int)$current['course_id'],'result',$id,"review:$id:$version");
        $db->commit();
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
}

