<?php
require_once __DIR__.'/task_security.php'; require_once dirname(__DIR__).'/app/Learning/Content.php'; bl_auth_session(); require __DIR__.'/connection.php';
bl_session_guard($conn,'teacher'); bl_course_post(); $teacher=bl_auth_id('teacher'); $course=bl_course_context();
bl_course_owner($conn,$course,$teacher); $file=null;
$actions=array_values(array_filter(['add_task','update_task','delete_task','delete_multiple'],fn($a)=>isset($_POST[$a])));
if (count($actions)!==1) { bl_course_abort(400,'Invalid task action.'); } $action=$actions[0];
if ($action==='add_task'||$action==='update_task') {
    $name=bl_course_text('task_name',255); $description=bl_auth_post('task_description'); if (strlen($description)>65535||str_contains($description,"\0")) { bl_course_abort(422,'Invalid description.'); }
    $deadline=bl_lesson_deadline('task_deadline'); if ($deadline===null) { bl_course_abort(422,'Deadline required.'); }
    $score=bl_auth_post('overall_score'); if (!preg_match('/^(?:[1-9][0-9]?|100)$/D',$score)) { bl_course_abort(422,'Score must be 1–100.'); } $score=(int)$score;
    $criteria=$action==='add_task'?bl_task_criteria():null;
    if ($action==='update_task') { $id=bl_course_id($_POST['task_id']??null); }
} else {
    $raw=$action==='delete_task'?[$_POST['delete_task']]:($_POST['ids']??[]);
    if (!is_array($raw)||!$raw||count($raw)>200) { bl_course_abort(422,'Select 1 to 200 tasks.'); } $ids=array_unique(array_map('bl_course_id',$raw));
}
try {
    $conn->begin_transaction(); bl_course_owner($conn,$course,$teacher,true);
    if ($action==='add_task') {
        $visible=bl_content_visibility($_POST['published']??'1'); $file=bl_task_upload('task_file','admin_uploads',true);
        $stmt=$conn->prepare('INSERT INTO tasks (course_id,file_path,task_name,description,task_deadline,total_score,published) VALUES (?,?,?,?,?,?,?)'); $stmt->bind_param('issssii',$course,$file,$name,$description,$deadline,$score,$visible); $stmt->execute(); $id=$stmt->insert_id; $stmt->close();
        $stmt=$conn->prepare('INSERT INTO grading_criteria (task_id,criteria_name,weight_percentage) VALUES (?,?,?)'); foreach ($criteria as [$label,$weight]) { $stmt->bind_param('isi',$id,$label,$weight); $stmt->execute(); } $stmt->close(); bl_content_revision($conn,$course,$teacher,'task',$id,'create');
    } elseif ($action==='update_task') {
        $row=bl_task_row($conn,$id,$course); if ((int)$row['total_score']!==$score&&bl_task_has_records($conn,$id)) { throw new RuntimeException('Existing academic records'); }
        $file=bl_task_upload('task_file','admin_uploads',false); $path=$file??$row['file_path'];
        $stmt=$conn->prepare('UPDATE tasks SET task_name=?,description=?,task_deadline=?,total_score=?,file_path=? WHERE id=? AND course_id=?'); $stmt->bind_param('sssisii',$name,$description,$deadline,$score,$path,$id,$course); $stmt->execute(); $stmt->close();
        bl_content_revision($conn,$course,$teacher,'task',$id,'edit');
        // The legacy edit form does not submit criteria. Preserve them rather than deleting them.
    } else {
        foreach ($ids as $id) { $row=bl_task_row($conn,$id,$course); if ($row['grade']!==null||bl_task_has_records($conn,$id)) { throw new RuntimeException('Existing academic records'); } }
        foreach ($ids as $id) { bl_content_revision($conn,$course,$teacher,'task',$id,'delete'); $stmt=$conn->prepare('DELETE FROM grading_criteria WHERE task_id=?'); $stmt->bind_param('i',$id); $stmt->execute(); $stmt->close(); $stmt=$conn->prepare('DELETE FROM tasks WHERE id=? AND course_id=?'); $stmt->bind_param('ii',$id,$course); $stmt->execute(); if ($stmt->affected_rows!==1) { throw new RuntimeException('Deletion failed'); } $stmt->close(); }
    }
    $conn->commit(); $file=null; bl_course_notice('Task operation completed.');
} catch (Throwable $e) { $conn->rollback(); bl_task_discard($file); error_log('BlueLearn: task operation failed'); bl_course_notice('Task operation failed. Tasks with academic records cannot be deleted or have their total score changed.'); }
bl_auth_redirect('manage_tasks.php?course_id='.$course);
