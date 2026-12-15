<?php
require_once __DIR__.'/course_security.php';
function bl_task_row(mysqli $conn,int $id,int $course): array {
    $stmt=$conn->prepare('SELECT * FROM tasks WHERE id=? AND course_id=? FOR UPDATE');
    $stmt->bind_param('ii',$id,$course); $stmt->execute(); $row=$stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$row) { throw new RuntimeException('Task unavailable'); } return $row;
}
function bl_task_has_records(mysqli $conn,int $id): bool {
    $stmt=$conn->prepare('SELECT (EXISTS(SELECT 1 FROM task_submissions WHERE task_id=? ) OR EXISTS(SELECT 1 FROM grades WHERE task_id=?)) AS present');
    $stmt->bind_param('ii',$id,$id); $stmt->execute(); $row=$stmt->get_result()->fetch_assoc(); $stmt->close(); return (bool)$row['present'];
}
function bl_task_criteria(): array {
    $names=$_POST['criteria_name']??null; $weights=$_POST['weight_percentage']??null;
    if (!is_array($names)||!is_array($weights)||count($names)<1||count($names)>30||array_keys($names)!==array_keys($weights)) { bl_course_abort(422,'Enter 1 to 30 grading criteria.'); }
    $criteria=[]; $sum=0;
    foreach ($names as $i=>$name) {
        $weight=$weights[$i];
        if (!is_string($name)||trim($name)===''||strlen($name)>255||(!is_string($weight)&&!is_int($weight))||!preg_match('/^(?:[1-9][0-9]?|100)$/D',(string)$weight)) { bl_course_abort(422,'Invalid grading criterion.'); }
        $criteria[]=[trim($name),(int)$weight]; $sum+=(int)$weight;
    }
    if ($sum!==100) { bl_course_abort(422,'Grading criteria must total 100%.'); } return $criteria;
}
function bl_task_upload(string $field,string $dir,bool $required): ?string {
    if (!in_array($dir,['admin_uploads','student_uploads'],true)) throw new RuntimeException('Invalid attachment directory');
    return bl_private_upload($field,$dir,$required);
}
function bl_task_discard(?string $file): void {
    foreach (['admin_uploads','student_uploads'] as $dir) bl_private_discard($file,$dir);
}
function bl_task_submit(mysqli $conn,int $course,int $student): void {
    bl_course_post(); $id=bl_course_id($_POST['task_id']??null); $file=null;
    try {
        $conn->begin_transaction();
        // All new submissions and teacher task mutations serialize on the course row.
        $stmt=$conn->prepare('SELECT id FROM courses WHERE id=? AND archived_at IS NULL FOR UPDATE'); $stmt->bind_param('i',$course); $stmt->execute(); $exists=$stmt->get_result()->fetch_assoc(); $stmt->close(); if (!$exists) { throw new RuntimeException('Course unavailable'); }
        bl_course_member($conn,$course,$student);
        $stmt=$conn->prepare("SELECT id FROM tasks WHERE id=? AND course_id=? AND published=1 AND status='unlocked' AND (task_deadline IS NULL OR task_deadline>=NOW()) FOR UPDATE"); $stmt->bind_param('ii',$id,$course); $stmt->execute(); $allowed=$stmt->get_result()->fetch_assoc(); $stmt->close(); if (!$allowed) { throw new RuntimeException('Task unavailable'); }
        $stmt=$conn->prepare('SELECT id FROM task_submissions WHERE task_id=? AND user_id=? LIMIT 1'); $stmt->bind_param('ii',$id,$student); $stmt->execute(); $existing=$stmt->get_result()->fetch_assoc(); $stmt->close();
        if ($existing) { $conn->rollback(); bl_course_notice('A submission already exists for this task.'); bl_auth_redirect('student_tasks.php?course_id='.$course); }
        $file=bl_task_upload('submission_file','student_uploads',true);
        $stmt=$conn->prepare('INSERT INTO task_submissions (task_id,user_id,file_path) VALUES (?,?,?)'); $stmt->bind_param('iis',$id,$student,$file); $stmt->execute(); $stmt->close(); $conn->commit(); $file=null; bl_course_notice('Submission received.');
    } catch (Throwable $e) { $conn->rollback(); bl_task_discard($file); error_log('BlueLearn: task submission failed'); bl_course_notice('Submission failed. Check the task status, deadline and attachment.'); }
    bl_auth_redirect('student_tasks.php?course_id='.$course);
}
