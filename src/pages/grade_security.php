<?php
require_once __DIR__.'/task_security.php';
function bl_grade_context(mysqli $conn,int $course,int $student,int $teacher,bool $lock=false): array {
    $c=bl_course_owner($conn,$course,$teacher,$lock);
    $stmt=$conn->prepare("SELECT e.enrolled_id,e.final_grade,u.id,u.username,u.email,u.fname,u.mname,u.lname,u.is_verified FROM enrolled_course e JOIN users u ON u.id=e.user_id WHERE e.course_id=? AND e.user_id=? AND u.role='student'".($lock?' FOR UPDATE':''));
    $stmt->bind_param('ii',$course,$student); $stmt->execute(); $r=$stmt->get_result();
    if ($r->num_rows!==1) { $stmt->close(); bl_course_abort(403,'Student enrollment unavailable or ambiguous.'); }
    $row=$r->fetch_assoc(); $stmt->close(); return array_merge($c,$row);
}
function bl_grade_points($raw,int $maximum): int {
    if ((!is_string($raw)&&!is_int($raw))||!preg_match('/^(?:0|[1-9][0-9]{0,2})$/D',(string)$raw)||(int)$raw>$maximum) { throw new RuntimeException('Score out of range'); } return (int)$raw;
}
function bl_grade_summary(mysqli $conn,int $course,int $student): array {
    $stmt=$conn->prepare('SELECT t.id,t.total_score,COUNT(s.id) AS submissions,MAX(s.grade) AS earned FROM tasks t LEFT JOIN task_submissions s ON s.task_id=t.id AND s.user_id=? WHERE t.course_id=? AND t.published=1 GROUP BY t.id,t.total_score');
    $stmt->bind_param('ii',$student,$course); $stmt->execute(); $r=$stmt->get_result(); $total=0;$earned=0;$count=0;$pending=0;
    while ($row=$r->fetch_assoc()) { $count++; $max=(int)$row['total_score']; if ($max<1||$max>100||(int)$row['submissions']!==1||$row['earned']===null||(int)$row['earned']<0||(int)$row['earned']>$max) { $pending++; continue; } $total+=$max; $earned+=(int)$row['earned']; }
    $stmt->close(); return ['count'=>$count,'pending'=>$pending,'earned'=>$earned,'total'=>$total,'grade'=>($count>0&&$pending===0&&$total>0)?(int)round(100*$earned/$total):null];
}
function bl_grade_url(int $course,int $student): string { return 'grading_system.php?chosen_course='.$course.'&chosen_id='.$student; }
function bl_grade_escape($value): string { return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); }
function bl_grade_attachment($path): bool { return is_string($path)&&preg_match('~^(?:student_uploads|uploads/student_uploads)/[a-zA-Z0-9_. -]+\.(?:pdf|docx|pptx|xlsx|jpe?g|png|txt)$~iD',$path)&&!str_contains($path,'..'); }
function bl_grade_criteria_task(mysqli $conn,int $task,int $teacher,bool $lock=false): array {
    $stmt=$conn->prepare('SELECT t.id,t.course_id,t.task_name FROM tasks t JOIN courses c ON c.id=t.course_id WHERE t.id=? AND c.teacher_id=?'); $stmt->bind_param('ii',$task,$teacher); $stmt->execute(); $row=$stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$row) { bl_course_abort(403,'Task unavailable.'); } if ($lock) { bl_course_owner($conn,(int)$row['course_id'],$teacher,true); bl_task_row($conn,$task,(int)$row['course_id']); } return $row;
}
