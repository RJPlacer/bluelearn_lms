<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__ . '/course_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
bl_session_guard($conn,'teacher'); $teacher=bl_auth_id('teacher');
$lesson_id=bl_course_id($_GET['lesson_id']??null);
$stmt=$conn->prepare('SELECT l.* FROM lessons l JOIN courses c ON c.id=l.course_id WHERE l.id=? AND c.teacher_id=?');
$stmt->bind_param('ii',$lesson_id,$teacher); $stmt->execute(); $lesson=$stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$lesson) { bl_course_abort(403,'Lesson unavailable or not owned by your account.'); }
$course_id=(int)$lesson['course_id']; $_SESSION['course_id']=$course_id;
if (($_SERVER['REQUEST_METHOD']??'')==='POST') {
    bl_course_post(); if (!isset($_POST['edit_lesson']) || bl_course_id($_POST['lesson_id']??null)!==$lesson_id) { bl_course_abort(400,'Invalid lesson action.'); }
    $title=bl_course_text('title',255); $description=bl_course_text('description',65535); $deadline=bl_lesson_deadline('deadline'); $file=null;
    try {
        $file=bl_lesson_file();
        $stmt=$conn->prepare('UPDATE lessons l JOIN courses c ON c.id=l.course_id SET l.title=?,l.description=?,l.deadline=?,l.file_path=COALESCE(?,l.file_path) WHERE l.id=? AND l.course_id=? AND c.teacher_id=?');
        $stmt->bind_param('ssssiii',$title,$description,$deadline,$file,$lesson_id,$course_id,$teacher); $stmt->execute(); $stmt->close(); $file=null;
        bl_course_notice('Lesson updated.');
    } catch(Throwable $e) { bl_lesson_discard($file); error_log('BlueLearn: lesson edit failed'); bl_course_notice('Lesson could not be updated.'); }
    bl_auth_redirect('edit_lesson.php?lesson_id='.$lesson_id);
}
$logo_location=bl_auth_logo($conn);
$b4Mode='lesson';
require dirname(__DIR__).'/app/Views/CourseWorkspace.php';
