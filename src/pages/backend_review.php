<?php
require_once __DIR__.'/backend_security.php';
function bl_review_page($raw,int $count,int $size): int {
    $last=max(1,(int)ceil(max(0,$count)/max(1,$size)));
    if(!is_string($raw)&&!is_int($raw))return 1;
    if(!preg_match('/^[0-9]{1,9}$/D',(string)$raw))return 1;
    return max(1,min($last,(int)$raw));
}
function bl_review_image($raw): string {
    // Permit established local relative image paths, including the old ../images prefix.
    if(!is_string($raw)||strlen($raw)>255)return '';
    if(preg_match('~^\.\./\.\./uploads/branding/[a-f0-9]{48}\.png$~D',$raw))return bl_backend_e($raw);
    $path=preg_replace('~^(?:\\.\\./){1,2}(?=(?:src/)?images/)~','',$raw);
    if(!is_string($path)||str_contains($path,'..')||str_contains($path,'//')||!preg_match('~^/?[a-zA-Z0-9_ /.-]+\\.(?:png|jpe?g|gif|webp|ico)$~iD',$path))return '';
    return bl_backend_e($raw);
}
function bl_review_student_scores(mysqli $conn,int $student): mysqli_result {
    // The task's legacy global grade is NOT a student grade. Read only this student's submissions.
    // Ambiguous duplicate submissions are surfaced rather than silently choosing a score.
    $sql="SELECT t.id AS task_id,c.id AS course_id,t.task_name,t.total_score,c.course_name,CONCAT(u.fname,' ',u.lname) AS teacher_name,
                 COALESCE(s.submissions,0) AS submissions,s.earned
          FROM tasks t JOIN courses c ON c.id=t.course_id JOIN users u ON u.id=c.teacher_id
          LEFT JOIN (SELECT task_id,COUNT(*) AS submissions,MAX(grade) AS earned FROM task_submissions WHERE user_id=? GROUP BY task_id) s ON s.task_id=t.id
          WHERE t.published=1 AND EXISTS(SELECT 1 FROM enrolled_course e WHERE e.course_id=c.id AND e.user_id=?)
          ORDER BY c.course_name,c.id,t.task_deadline,t.id";
    $st=$conn->prepare($sql);$st->bind_param('ii',$student,$student);$st->execute();$result=$st->get_result();$st->close();return $result;
}
function bl_review_score_label(array $row): string {
    if((int)$row['submissions']>1)return 'Needs review (duplicate submissions)';
    if((int)$row['submissions']===0)return 'Not submitted';
    if($row['earned']===null)return 'Not graded';
    $score=(int)$row['earned'];$max=(int)$row['total_score'];
    if($max<1||$score<0||$score>$max)return 'Needs review (invalid score)';
    return $score.' / '.$max;
}
