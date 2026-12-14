<?php
// B7: aggregate read-only queries. Never use legacy tasks.grade for student scores.
function bl_b7_queries(): array { return [
'accounts'=> <<<'SQL'
SELECT COUNT(*) AS accounts, COALESCE(SUM(CASE WHEN role='student' THEN 1 ELSE 0 END),0) AS students, COALESCE(SUM(CASE WHEN role='teacher' THEN 1 ELSE 0 END),0) AS teachers, COALESCE(SUM(CASE WHEN is_verified=1 THEN 1 ELSE 0 END),0) AS verified, COALESCE(SUM(CASE WHEN is_blocked=1 THEN 1 ELSE 0 END),0) AS blocked FROM users WHERE role IN ('student','teacher')
SQL,
'learning'=> <<<'SQL'
SELECT (SELECT COUNT(*) FROM courses) AS courses, (SELECT COUNT(*) FROM lessons) AS lessons, (SELECT COUNT(*) FROM tasks) AS tasks, (SELECT COUNT(*) FROM (SELECT e.user_id,e.course_id FROM enrolled_course e JOIN users u ON u.id=e.user_id AND u.role='student' JOIN courses c ON c.id=e.course_id GROUP BY e.user_id,e.course_id) AS unique_enrollments) AS enrollments
SQL,
'submissions'=> <<<'SQL'
SELECT COUNT(*) AS pairs, COALESCE(SUM(CASE WHEN n>1 THEN 1 ELSE 0 END),0) AS duplicate_pairs, COALESCE(SUM(CASE WHEN n=1 AND score IS NULL THEN 1 ELSE 0 END),0) AS pending, COALESCE(SUM(CASE WHEN n=1 AND score IS NOT NULL AND (possible IS NULL OR possible<=0 OR score<0 OR score>possible) THEN 1 ELSE 0 END),0) AS invalid, COALESCE(SUM(CASE WHEN n=1 AND possible>0 AND score BETWEEN 0 AND possible THEN 1 ELSE 0 END),0) AS graded FROM (SELECT s.task_id,s.user_id,COUNT(*) AS n,MAX(s.grade) AS score,MAX(t.total_score) AS possible FROM task_submissions s JOIN tasks t ON t.id=s.task_id JOIN courses c ON c.id=t.course_id JOIN users u ON u.id=s.user_id AND u.role='student' WHERE EXISTS (SELECT 1 FROM enrolled_course e WHERE e.user_id=s.user_id AND e.course_id=t.course_id) GROUP BY s.task_id,s.user_id) AS pairs
SQL,
'course_count'=> <<<'SQL'
SELECT COUNT(*) AS n FROM courses c WHERE c.course_name LIKE ?
SQL,
'course_page'=> <<<'SQL'
SELECT c.id,c.course_name,(SELECT COUNT(DISTINCT e.user_id) FROM enrolled_course e JOIN users u ON u.id=e.user_id AND u.role='student' WHERE e.course_id=c.id) AS enrollments,(SELECT COUNT(*) FROM lessons l WHERE l.course_id=c.id) AS lessons,(SELECT COUNT(*) FROM tasks t WHERE t.course_id=c.id) AS tasks FROM courses c WHERE c.course_name LIKE ? ORDER BY c.course_name,c.id LIMIT ? OFFSET ?
SQL,
]; }
function bl_b7_load(mysqli $conn,string $q,int $page): array {
    $sql=bl_b7_queries(); $out=[];
    foreach(['accounts','learning','submissions'] as $key){$r=$conn->query($sql[$key]);$out[$key]=$r->fetch_assoc();$r->close();}
    $like='%'.$q.'%'; $st=$conn->prepare($sql['course_count']);$st->bind_param('s',$like);$st->execute();$r=$st->get_result();$total=(int)$r->fetch_assoc()['n'];$r->close();$st->close();
    $size=25;$last=max(1,(int)ceil($total/$size));$page=max(1,min($last,$page));$offset=($page-1)*$size;
    $st=$conn->prepare($sql['course_page']);$st->bind_param('sii',$like,$size,$offset);$st->execute();$r=$st->get_result();$out['rows']=$r->fetch_all(MYSQLI_ASSOC);$r->close();$st->close();
    $out['page']=$page;$out['last']=$last;$out['total']=$total;return $out;
}
function bl_b7_num($v): string {return number_format((int)$v);}
function bl_b7_pct($n,$d): string {return (int)$d>0?number_format(100*(int)$n/(int)$d,1).'%':'Not available';}
