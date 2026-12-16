<?php
require_once __DIR__.'/course_security.php';
require_once __DIR__.'/backend_review.php';
require_once dirname(__DIR__).'/app/Learning/Feedback.php';
bl_auth_session();
require __DIR__.'/connection.php';
$me = bl_session_guard($conn,'student');
if (($_SERVER['REQUEST_METHOD']??'GET')!=='GET') bl_course_abort(405,'GET required.');
header('Cache-Control: private, no-store');
$uid = (int)$me['id'];
$selected = isset($_GET['submission_id']) ? bl_course_id($_GET['submission_id']) : 0;
$detail = $selected ? (bl_feedback_rows($conn,bl_feedback_sql('student',true),'ii',[$uid,$selected])[0]??null) : null;
if ($selected && !$detail) bl_course_abort(404,'Submission unavailable.');
$history = $detail ? $conn->execute_query(
    'SELECT feedback_text,created_at FROM assignment_feedback WHERE submission_id=? ORDER BY id DESC',[$selected]
)->fetch_all(MYSQLI_ASSOC) : [];
$submissions = $conn->execute_query(
    'SELECT s.id,s.task_id FROM task_submissions s JOIN tasks t ON t.id=s.task_id WHERE s.user_id=?
     AND EXISTS(SELECT 1 FROM enrolled_course e WHERE e.course_id=t.course_id AND e.user_id=s.user_id)
     ORDER BY s.submitted_at,s.id',[$uid]
)->fetch_all(MYSQLI_ASSOC);
$byTask = [];
foreach ($submissions as $submission) $byTask[(int)$submission['task_id']][] = (int)$submission['id'];
$scores = bl_review_student_scores($conn,$uid);
$finals = $conn->execute_query(
    'SELECT c.course_name,e.final_grade FROM enrolled_course e JOIN courses c ON c.id=e.course_id
     WHERE e.user_id=? ORDER BY c.course_name,c.id',[$uid]
)->fetch_all(MYSQLI_ASSOC);
$now = $conn->query('SELECT NOW()')->fetch_row()[0];
$route = 'student_view_score.php';
$teacher = false;
require dirname(__DIR__).'/app/Views/MyGrades.php';
