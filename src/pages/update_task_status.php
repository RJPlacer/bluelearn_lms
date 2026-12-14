<?php
require_once __DIR__ . '/auth_security.php';
bl_auth_session();
// This legacy endpoint requires the same teacher ownership and CSRF checks as the UI.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); header('Allow: POST'); exit;
}
bl_auth_session();
if (($_SESSION['role'] ?? '') !== 'teacher' || empty($_SESSION['teacher_id']) || empty($_SESSION['teacher_user_logged_in'])) {
    http_response_code(403); exit('Forbidden');
}
$token = $_POST['csrf_token'] ?? null;
if (!is_string($token) || empty($_SESSION['bluelearn_task_csrf']) || !hash_equals($_SESSION['bluelearn_task_csrf'], $token)) {
    http_response_code(403); exit('Invalid request');
}
$id = filter_var($_POST['task_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$status = $_POST['new_status'] ?? null;
if (!$id || !in_array($status, ['locked', 'unlocked'], true)) {
    http_response_code(400); exit('Invalid task or status');
}
require __DIR__ . '/connection.php';
bl_session_guard($conn, 'teacher');
$teacher = (int) $_SESSION['teacher_id'];
$stmt = $conn->prepare('UPDATE tasks t JOIN courses c ON c.id = t.course_id SET t.status = ? WHERE t.id = ? AND c.teacher_id = ?');
$stmt->bind_param('sii', $status, $id, $teacher);
$stmt->execute();
if ($stmt->affected_rows < 1) { http_response_code(404); exit('Task not found or unchanged'); }
$stmt->close();
header('Location: teacher_courses.php', true, 303);
exit;
