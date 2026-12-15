<?php
// Shared navigation for the new learning workspaces. Controller supplies role and current route.
if(!isset($me,$teacher,$route)||($me['role']??null)!==($teacher?'teacher':'student')){http_response_code(403);exit('Forbidden');}
$e=static fn($x):string=>htmlspecialchars((string)$x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$prefix=$teacher?'teacher':'student';$home=$teacher?'teacher_home.php':'home.php';
$navLinks=$teacher?['teacher_home.php'=>'Overview','teacher_courses.php'=>'Courses','teacher_content.php'=>'Content management']:['home.php'=>'Overview','student_enrolled_courses.php'=>'My courses','student_planner.php'=>'Learning planner','student_progress.php'=>'Learning progress'];
$navLinks+=[$prefix.'_calendar.php'=>'Academic calendar',$prefix.'_resources.php'=>'Learning resources',$prefix.'_modules.php'=>'Learning paths',$prefix.'_notifications.php'=>'Notifications',$prefix.'_quizzes.php'=>'Quizzes',$prefix.'_feedback.php'=>'Assignment feedback'];
$navLinks+= $teacher?['teacher_grade_courses.php'=>'Grades','teacher_message.php'=>'Messages']:['student_view_score.php'=>'My grades','message.php'=>'Messages'];
?>
<a class="bl-skip" href="#main">Skip to content</a><div class="bl-portal-layout"><?php require_once __DIR__.'/PortalChrome.php'; bl_visual_sidebar($teacher?'teacher':'student',$route); ?><div class="bl-portal-main"><?php bl_visual_topbar($teacher?'teacher':'student',$route,(string)($me['username']??'Account')); ?>
