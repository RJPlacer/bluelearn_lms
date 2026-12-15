<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/grade_security.php'; bl_auth_session(); require __DIR__.'/connection.php';
$me=bl_session_guard($conn,'teacher'); $teacher=bl_auth_id('teacher');
$selected=isset($_GET['task_id'])?bl_course_id($_GET['task_id']):null;
if (($_SERVER['REQUEST_METHOD']??'')==='POST') {
    bl_course_post(); if (!isset($_POST['replace_criteria'])) { bl_course_abort(400,'Unknown criteria action.'); }
    $task=bl_course_id($_POST['task_id']??null); $items=bl_task_criteria();
    try { $conn->begin_transaction(); $row=bl_grade_criteria_task($conn,$task,$teacher,true); if (bl_task_has_records($conn,$task)) { throw new RuntimeException('Academic records exist'); }
        $stmt=$conn->prepare('DELETE FROM grading_criteria WHERE task_id=?'); $stmt->bind_param('i',$task); $stmt->execute(); $stmt->close();
        $stmt=$conn->prepare('INSERT INTO grading_criteria (task_id,criteria_name,weight_percentage) VALUES (?,?,?)'); foreach ($items as [$label,$weight]) { $stmt->bind_param('isi',$task,$label,$weight); $stmt->execute(); } $stmt->close(); $conn->commit(); bl_course_notice('Criteria saved.');
    } catch (Throwable $e) { $conn->rollback(); error_log('BlueLearn: criteria operation failed'); bl_course_notice('Criteria not saved. Tasks with academic records cannot be modified.'); }
    bl_auth_redirect('grading_criteria.php?task_id='.$task);
}
if (($_SERVER['REQUEST_METHOD']??'')!=='GET') { bl_course_abort(405,'GET or POST required.'); }
$stmt=$conn->prepare('SELECT t.id,t.task_name,c.course_name FROM tasks t JOIN courses c ON c.id=t.course_id WHERE c.teacher_id=? ORDER BY c.course_name,t.task_name'); $stmt->bind_param('i',$teacher); $stmt->execute(); $options=$stmt->get_result(); $stmt->close();
$items=[];$locked=false;
if ($selected!==null) { $taskrow=bl_grade_criteria_task($conn,$selected,$teacher); $locked=bl_task_has_records($conn,$selected); $stmt=$conn->prepare('SELECT criteria_name,weight_percentage FROM grading_criteria WHERE task_id=? ORDER BY id'); $stmt->bind_param('i',$selected); $stmt->execute(); $items=$stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); }
$logo_location=bl_auth_logo($conn);
$b5Mode='rubric';
require dirname(__DIR__).'/app/Views/Assessment.php';
