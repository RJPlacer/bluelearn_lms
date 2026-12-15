<?php
require_once __DIR__ . '/course_security.php';
bl_auth_session();
require __DIR__ . '/connection.php';
bl_session_guard($conn,'student'); bl_course_post();
$student=bl_auth_id('student'); $code=trim(bl_auth_post('course_code'));
if (!preg_match('/^[0-9]{6}$/D',$code)) { bl_course_notice('Enter a valid six-digit course code.'); bl_auth_redirect('home.php'); }
try {
    $conn->begin_transaction();
    // Serialize concurrent enrollments by locking the course row, and reject ambiguous legacy codes.
    $stmt=$conn->prepare('SELECT id,teacher_id,course_name,course_description,archived_at FROM courses WHERE course_code=? FOR UPDATE');
    $stmt->bind_param('s',$code); $stmt->execute(); $result=$stmt->get_result();
    if ($result->num_rows!==1) { $stmt->close(); $conn->rollback(); bl_course_notice('Course code unavailable. Ask your teacher for the correct code.'); bl_auth_redirect('home.php'); }
    $row=$result->fetch_assoc(); $stmt->close(); if($row['archived_at']!==null){$conn->rollback();bl_course_notice('This course is archived.');bl_auth_redirect('home.php');}
    $course=(int)$row['id']; $teacher=(int)$row['teacher_id']; $name=$row['course_name']; $description=$row['course_description'];
    $stmt=$conn->prepare('SELECT enrolled_id FROM enrolled_course WHERE user_id=? AND course_id=? LIMIT 1');
    $stmt->bind_param('ii',$student,$course); $stmt->execute(); $existing=$stmt->get_result()->fetch_assoc(); $stmt->close();
    if ($existing) { $conn->rollback(); bl_course_notice('You are already enrolled in this course.'); bl_auth_redirect('home.php'); }
    $stmt=$conn->prepare('INSERT INTO enrolled_course (user_id,teacher_id,course_id,course_name,course_desc,final_grade) VALUES (?,?,?,?,?,0)');
    $stmt->bind_param('iiiss',$student,$teacher,$course,$name,$description); $stmt->execute(); $stmt->close(); $conn->commit();
    bl_course_notice('Enrolled successfully.');
} catch (Throwable $e) { $conn->rollback(); error_log('BlueLearn: enrollment failed'); bl_course_notice('Enrollment could not be completed.'); }
bl_auth_redirect('home.php');
