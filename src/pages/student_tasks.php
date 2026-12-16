<?php
require_once __DIR__.'/course_security.php';
bl_auth_session();
require __DIR__.'/connection.php';

$me = bl_session_guard($conn, 'student');
$user_id = (int) $me['id'];
header('Cache-Control: private, no-store');
$course_id = bl_course_context();
bl_course_member($conn, $course_id, $user_id);
$_SESSION['course_id'] = $course_id;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_once __DIR__.'/task_security.php';
    if (!isset($_POST['submit_task'])) {
        bl_course_abort(400, 'Unknown submission action.');
    }
    bl_task_submit($conn, $course_id, $user_id);
}

$course = $conn->execute_query(
    'SELECT course_name, archived_at, objectives, learning_outcomes FROM courses WHERE id = ?',
    [$course_id]
)->fetch_assoc();
if (!$course) {
    bl_course_abort(404, 'Course unavailable.');
}

$lessons = $conn->execute_query(
    'SELECT l.id,l.title,l.description,l.created_at,l.deadline,l.duration_minutes,l.file_path,
            t.id AS linked_task,t.task_name,p.completed_at
     FROM lessons l LEFT JOIN lesson_task_links link ON link.lesson_id=l.id
     LEFT JOIN tasks t ON t.id=link.task_id AND t.course_id=l.course_id AND t.published=1
     LEFT JOIN lesson_completion p ON p.lesson_id=l.id AND p.user_id=?
     WHERE l.course_id=? AND l.published=1 ORDER BY l.content_position,l.id',
    [$user_id,$course_id]
)->fetch_all(MYSQLI_ASSOC);

$now = $conn->query('SELECT NOW()')->fetch_row()[0];
$tasks = $conn->execute_query(
    'SELECT t.id AS task_id, t.task_name, t.description, t.task_deadline, t.duration_minutes, t.created_at,
            (t.task_deadline < CURRENT_TIMESTAMP) AS deadline_passed, t.file_path AS task_attachment, ts.id AS submission_id, ts.file_path AS submission_file, ts.grade
     FROM tasks t
     LEFT JOIN task_submissions ts ON t.id = ts.task_id AND ts.user_id = ?
     WHERE t.course_id = ? AND t.published = 1
     ORDER BY t.content_position, t.task_deadline, t.id, ts.id',
    [$user_id, $course_id]
)->fetch_all(MYSQLI_ASSOC);

$progress = $conn->execute_query(
    'SELECT COUNT(DISTINCT t.id) AS total, COUNT(DISTINCT ts.task_id) AS submitted
     FROM tasks t
     LEFT JOIN task_submissions ts ON t.id = ts.task_id AND ts.user_id = ?
     WHERE t.course_id = ? AND t.published = 1',
    [$user_id, $course_id]
)->fetch_assoc();

require dirname(__DIR__).'/app/Views/StudentTasks.php';
