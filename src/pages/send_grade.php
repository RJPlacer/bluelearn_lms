<?php
require_once __DIR__.'/grade_security.php'; bl_auth_session(); require __DIR__.'/connection.php';
bl_session_guard($conn,'teacher'); $teacher=bl_auth_id('teacher');
bl_course_post(); $course=bl_course_id($_POST['course_id']??null); $student=bl_course_id($_POST['user_id']??null); $url=bl_grade_url($course,$student);
$ctx=bl_grade_context($conn,$course,$student,$teacher); $summary=bl_grade_summary($conn,$course,$student); $grade=$summary['grade'];
if ($grade===null||!$ctx['is_verified']||(int)$ctx['final_grade']!==$grade||($_SESSION['bl_grade_saved'][$course.':'.$student]??null)!==$grade) { bl_course_notice('Save a current final grade in this session before sending email.'); bl_auth_redirect($url); }
$last=(int)($_SESSION['bl_grade_email_at']??0); if (time()-$last<60) { bl_course_notice('Please allow 60 seconds between grade emails.'); bl_auth_redirect($url); }
$_SESSION['bl_grade_email_at']=time();
try { $mail=require __DIR__.'/mailer.php'; $mail->addAddress($ctx['email']); $mail->isHTML(false); $mail->Subject='BlueLearn grade report'; $mail->Body="Your saved final grade for ".$ctx['course_name']." is ".$grade."%.\nPlease contact your teacher if you have questions."; $mail->send(); bl_course_notice('Grade email sent.'); }
catch (Throwable $e) { error_log('BlueLearn: grade email failed'); bl_course_notice('Grade email could not be sent. Check mail configuration.'); }
bl_auth_redirect($url);
