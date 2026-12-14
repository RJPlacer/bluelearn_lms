<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(1);
}

require __DIR__.'/../config/bootstrap.php';

$checks = [
    'Duplicate course codes' => "SELECT COUNT(*) FROM (SELECT course_code FROM courses WHERE course_code<>'' GROUP BY course_code HAVING COUNT(*)>1) duplicates",
    'Duplicate enrollments' => 'SELECT COUNT(*) FROM (SELECT user_id,course_id FROM enrolled_course GROUP BY user_id,course_id HAVING COUNT(*)>1) duplicates',
    'Duplicate submissions' => 'SELECT COUNT(*) FROM (SELECT user_id,task_id FROM task_submissions GROUP BY user_id,task_id HAVING COUNT(*)>1) duplicates',
    'Duplicate final grades' => 'SELECT COUNT(*) FROM (SELECT user_id,course_id FROM final_grades GROUP BY user_id,course_id HAVING COUNT(*)>1) duplicates',
    'Submissions with missing tasks' => 'SELECT COUNT(*) FROM task_submissions s LEFT JOIN tasks t ON t.id=s.task_id WHERE t.id IS NULL',
    'Submissions with missing enrollment' => 'SELECT COUNT(*) FROM task_submissions s JOIN tasks t ON t.id=s.task_id WHERE NOT EXISTS (SELECT 1 FROM enrolled_course e WHERE e.course_id=t.course_id AND e.user_id=s.user_id)',
    'Courses owned by a non-teacher' => "SELECT COUNT(*) FROM courses c JOIN users u ON u.id=c.teacher_id WHERE u.role<>'teacher'",
    'Inconsistent enrollment roles or course owner' => "SELECT COUNT(*) FROM enrolled_course e JOIN courses c ON c.id=e.course_id JOIN users u ON u.id=e.user_id WHERE e.teacher_id<>c.teacher_id OR u.role<>'student'",
    'Feedback assigned to a different course owner' => 'SELECT COUNT(*) FROM assignment_feedback f JOIN task_submissions s ON s.id=f.submission_id JOIN tasks t ON t.id=s.task_id JOIN courses c ON c.id=t.course_id WHERE f.teacher_id<>c.teacher_id',
    'Quiz answers associated with another quiz' => 'SELECT COUNT(*) FROM quiz_answers a JOIN quiz_attempts x ON x.id=a.attempt_id JOIN quiz_questions q ON q.id=a.question_id WHERE q.quiz_id<>x.quiz_id',
    'Module items associated with another course' => 'SELECT COUNT(*) FROM course_module_items i JOIN course_modules m ON m.id=i.module_id LEFT JOIN lessons l ON l.id=i.lesson_id LEFT JOIN tasks t ON t.id=i.task_id LEFT JOIN quizzes q ON q.id=i.quiz_id WHERE COALESCE(l.course_id,t.course_id,q.course_id)<>m.course_id',
];

try {
    $conn = bluelearn_open_database();
    $conn->query('START TRANSACTION READ ONLY');
    $findings = false;
    try {
        foreach ($checks as $label => $query) {
            $count = (int) $conn->query($query)->fetch_row()[0];
            echo $label.': '.$count.PHP_EOL;
            $findings = $findings || $count > 0;
        }
    } finally {
        $conn->rollback();
        $conn->close();
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Database diagnostics could not run. Verify the connection and migrations 001–009.'.PHP_EOL);
    exit(1);
}
exit($findings ? 1 : 0);
