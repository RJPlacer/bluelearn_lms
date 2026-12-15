<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/grade_security.php'; bl_auth_session(); require __DIR__.'/connection.php';
$me=bl_session_guard($conn,'teacher'); $teacher=bl_auth_id('teacher');
$chosen_id=bl_course_id($_GET['chosen_id']??null); $chosen_course=bl_course_id($_GET['chosen_course']??null);
$user_info=bl_grade_context($conn,$chosen_course,$chosen_id,$teacher); $chosen_username=$user_info['username'];
$url=bl_grade_url($chosen_course,$chosen_id);
if (($_SERVER['REQUEST_METHOD']??'')==='POST') {
    bl_course_post();
    if (bl_course_id($_POST['user_id']??null)!==$chosen_id) { bl_course_abort(403,'Student context mismatch.'); }
    $actions=array_values(array_filter(['submit_grade','save_final_grade'],fn($a)=>isset($_POST[$a])));
    if (count($actions)!==1) { bl_course_abort(400,'Unknown grading action.'); }
    try {
        $conn->begin_transaction(); $ctx=bl_grade_context($conn,$chosen_course,$chosen_id,$teacher,true);
        if ($actions[0]==='submit_grade') {
            $task=bl_course_id($_POST['task_id']??null); $row=bl_task_row($conn,$task,$chosen_course); $grade=bl_grade_points($_POST['grade']??null,(int)$row['total_score']);
            $stmt=$conn->prepare('SELECT id FROM task_submissions WHERE task_id=? AND user_id=? FOR UPDATE'); $stmt->bind_param('ii',$task,$chosen_id); $stmt->execute(); $r=$stmt->get_result();
            if ($r->num_rows!==1) { throw new RuntimeException('Missing or duplicate submission'); } $sid=(int)$r->fetch_assoc()['id']; $stmt->close();
            $stmt=$conn->prepare('UPDATE task_submissions SET grade=? WHERE id=? AND task_id=? AND user_id=?'); $stmt->bind_param('iiii',$grade,$sid,$task,$chosen_id); $stmt->execute(); $stmt->close();
            $notice='Score saved. Recalculate and save the final grade if appropriate.';
            unset($_SESSION['bl_grade_saved'][$chosen_course.':'.$chosen_id]);
        } else {
            if (bl_course_id($_POST['course_id']??null)!==$chosen_course||($_POST['confirm_policy']??null)!=='1') { throw new RuntimeException('Confirmation required'); }
            $summary=bl_grade_summary($conn,$chosen_course,$chosen_id); $grade=$summary['grade']; if ($grade===null||bl_grade_points($_POST['preview_grade']??null,100)!==$grade) { throw new RuntimeException('Incomplete or changed scores'); }
            $id=(int)$ctx['enrolled_id']; $stmt=$conn->prepare('UPDATE enrolled_course SET final_grade=? WHERE enrolled_id=? AND user_id=? AND course_id=?'); $stmt->bind_param('iiii',$grade,$id,$chosen_id,$chosen_course); $stmt->execute(); $stmt->close();
            $notice='Final grade saved.';
        }
        $conn->commit(); if ($actions[0]==='save_final_grade') { $_SESSION['bl_grade_saved'][$chosen_course.':'.$chosen_id]=$grade; }
        bl_course_notice($notice);
    } catch (Throwable $e) { $conn->rollback(); error_log('BlueLearn: grade operation failed'); bl_course_notice('Grade not saved. Check score range, duplicate submissions, incomplete scores and confirmation.'); }
    bl_auth_redirect($url);
}
if (($_SERVER['REQUEST_METHOD']??'')!=='GET') { bl_course_abort(405,'GET or POST required.'); }
$summary=bl_grade_summary($conn,$chosen_course,$chosen_id);
$stmt=$conn->prepare('SELECT t.id AS task_id,t.task_name,gc.criteria_name,gc.weight_percentage FROM tasks t LEFT JOIN grading_criteria gc ON t.id=gc.task_id WHERE t.course_id=? ORDER BY t.id,gc.id'); $stmt->bind_param('i',$chosen_course); $stmt->execute(); $tasks=$stmt->get_result(); $stmt->close();
$stmt=$conn->prepare('SELECT ts.id AS submission_id,ts.task_id,ts.user_id,ts.file_path,ts.submitted_at,t.task_name,t.description,t.task_deadline,u.username,ts.grade,t.total_score FROM task_submissions ts JOIN tasks t ON ts.task_id=t.id JOIN users u ON ts.user_id=u.id WHERE ts.user_id=? AND t.course_id=? ORDER BY t.task_deadline ASC'); $stmt->bind_param('ii',$chosen_id,$chosen_course); $stmt->execute(); $submissions=$stmt->get_result(); $stmt->close();
$logo_location=bl_auth_logo($conn); include __DIR__.'/get_normalmode_colors.php'; include __DIR__.'/getUserProfile.php';
$result=$submissions;
$b5Mode='grades';
require dirname(__DIR__).'/app/Views/Assessment.php';
