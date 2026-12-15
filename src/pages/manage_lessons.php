<?php
require_once __DIR__ . '/course_security.php';
require_once dirname(__DIR__).'/app/Learning/Content.php';
bl_auth_session();
require __DIR__ . '/connection.php';
bl_session_guard($conn,'teacher'); bl_course_post();
$course_id=bl_course_context(); $teacher=bl_auth_id('teacher');
bl_course_owner($conn,$course_id,$teacher); $_SESSION['course_id']=$course_id;
$file=null;
try {
    if (isset($_POST['add_lesson'])) {
        $title=bl_course_text('lesson_title',255); $description=bl_course_text('lesson_description',65535); $deadline=bl_lesson_deadline('lesson_deadline');
        $visible=bl_content_visibility($_POST['published']??'1');
        $conn->begin_transaction(); bl_course_owner($conn,$course_id,$teacher,true);
        $file=bl_lesson_file();
        $stmt=$conn->prepare('INSERT INTO lessons (course_id,title,description,file_path,deadline,published) SELECT id,?,?,?,?,? FROM courses WHERE id=? AND teacher_id=?');
        $stmt->bind_param('ssssiii',$title,$description,$file,$deadline,$visible,$course_id,$teacher); $stmt->execute();
        if ($stmt->affected_rows!==1) { throw new RuntimeException('Lesson insert failed'); }
        $id=$stmt->insert_id; $stmt->close(); bl_content_revision($conn,$course_id,$teacher,'lesson',$id,'create'); $conn->commit(); $file=null; bl_course_notice('Lesson added successfully.');
    } elseif (isset($_POST['delete_lesson']) || isset($_POST['delete_multiple_lessons'])) {
        $raw=isset($_POST['delete_lesson'])?[$_POST['delete_lesson']]:($_POST['ids']??[]);
        if (!is_array($raw) || !$raw || count($raw)>200) { bl_course_abort(422,'Select 1 to 200 lessons.'); }
        $ids=array_unique(array_map('bl_course_id',$raw));
        $conn->begin_transaction(); bl_course_owner($conn,$course_id,$teacher,true);
        $stmt=$conn->prepare('DELETE FROM lessons WHERE id=? AND course_id=?');
        foreach ($ids as $id) { if(bl_content_rows($conn,'SELECT 1 FROM lesson_completion WHERE lesson_id=? LIMIT 1','i',[$id]))throw new DomainException('Lesson has academic history.'); $old=bl_content_item($conn,$course_id,'lesson',$id,true); bl_content_revision($conn,$course_id,$teacher,'lesson',$id,'delete',$old); $stmt->bind_param('ii',$id,$course_id); $stmt->execute(); if ($stmt->affected_rows!==1) { throw new RuntimeException('Lesson not in course'); } }
        $stmt->close(); $conn->commit(); bl_course_notice('Selected lessons deleted.');
    } else { bl_course_abort(400,'Unknown lesson action.'); }
} catch (Throwable $e) { $conn->rollback(); bl_lesson_discard($file); error_log('BlueLearn: lesson operation failed'); bl_course_notice('Lesson operation failed. Records with dependent grades cannot be deleted.'); }
bl_auth_redirect('manage_tasks.php?course_id='.$course_id);
