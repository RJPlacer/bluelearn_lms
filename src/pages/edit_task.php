<?php
require_once __DIR__.'/grade_security.php';
bl_auth_session();
require __DIR__.'/connection.php';
$me = bl_session_guard($conn,'teacher');
if (($_SERVER['REQUEST_METHOD']??'GET')!=='GET') bl_course_abort(405,'GET required.');
$id = bl_course_id($_GET['task_id']??null);
$owner = bl_grade_criteria_task($conn,$id,(int)$me['id']);
$course = (int)$owner['course_id'];
$owned = bl_course_owner($conn,$course,(int)$me['id']);
$task = $conn->execute_query('SELECT * FROM tasks WHERE id=? AND course_id=?',[$id,$course])->fetch_assoc();
$items = $conn->execute_query('SELECT criteria_name,weight_percentage FROM grading_criteria WHERE task_id=? ORDER BY id',[$id])->fetch_all(MYSQLI_ASSOC);
$locked = bl_task_has_records($conn,$id) || $task['grade']!==null;
require dirname(__DIR__).'/app/Views/TaskEditor.php';
