<?php
// C1.6: read-only calendar of existing lesson, task and quiz deadlines.
function bl_calendar_date($raw,string $fallback): string {
    if (!is_string($raw) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$raw,$m)) return $fallback;
    return (int)$m[1]>=1900 && (int)$m[1]<=2100 && checkdate((int)$m[2],(int)$m[3],(int)$m[1]) ? $raw : $fallback;
}
function bl_calendar_month($raw,string $today): string {
    return is_string($raw) && preg_match('/^\d{4}-\d{2}$/D',$raw) && bl_calendar_date($raw.'-01','')!=='' ? $raw : substr($today,0,7);
}
function bl_calendar_kind($raw): string { return is_string($raw)&&in_array($raw,['all','task','lesson','quiz'],true)?$raw:'all'; }
function bl_calendar_page($raw): int { return is_string($raw)&&preg_match('/^[0-9]{1,5}$/D',$raw)?max(1,min(10000,(int)$raw)):1; }
function bl_calendar_bounds(string $month): array {
    $first=new DateTimeImmutable($month.'-01',new DateTimeZone('UTC'));
    return [$first,$first->modify('+1 month')];
}
function bl_calendar_sql(string $role,string $kind,bool $counts): string {
    if(!in_array($role,['teacher','student'],true)||bl_calendar_kind($kind)!==$kind)throw new InvalidArgumentException('Invalid calendar scope');
    $scope=$role==='teacher'?'c.teacher_id=?':'EXISTS (SELECT 1 FROM enrolled_course ec WHERE ec.course_id=c.id AND ec.user_id=?)';
    $task="SELECT 'task' AS kind,t.id AS item_id,c.id AS course_id,c.course_name,t.task_name AS title,t.task_deadline AS due_at FROM tasks t JOIN courses c ON c.id=t.course_id WHERE $scope".($role==='student'?' AND t.published=1':'')." AND t.task_deadline>=? AND t.task_deadline<?";
    $lesson="SELECT 'lesson' AS kind,l.id AS item_id,c.id AS course_id,c.course_name,l.title,l.deadline AS due_at FROM lessons l JOIN courses c ON c.id=l.course_id WHERE $scope".($role==='student'?' AND l.published=1':'')." AND l.deadline>=? AND l.deadline<?";
    $quiz="SELECT 'quiz' AS kind,q.id AS item_id,c.id AS course_id,c.course_name,q.title,q.deadline AS due_at FROM quizzes q JOIN courses c ON c.id=q.course_id WHERE $scope".($role==='student'?' AND q.published_at IS NOT NULL':'')." AND q.deadline>=? AND q.deadline<?";
    $union=$kind==='all'?implode(' UNION ALL ',[$task,$lesson,$quiz]):['task'=>$task,'lesson'=>$lesson,'quiz'=>$quiz][$kind];
    return $counts?'SELECT DATE(due_at) AS day,COUNT(*) AS total FROM ('.$union.') calendar_items GROUP BY DATE(due_at) ORDER BY day':'SELECT * FROM ('.$union.') calendar_items ORDER BY due_at,course_id,kind,item_id LIMIT 31 OFFSET ?';
}
function bl_calendar_rows(mysqli $conn,string $role,int $id,string $kind,string $start,string $end,bool $counts,int $page=1): array {
    if($id<1||$page<1||$page>10000||$start>=$end)throw new InvalidArgumentException('Invalid calendar context');
    $params=[$id,$start,$end];$types='iss';
    if($kind==='all'){$params=array_merge($params,$params,$params);$types='issississ';}
    if(!$counts){$params[]=($page-1)*30;$types.='i';}
    $st=$conn->prepare(bl_calendar_sql($role,$kind,$counts));
    try{$st->bind_param($types,...$params);$st->execute();$rs=$st->get_result();try{return $rs->fetch_all(MYSQLI_ASSOC);}finally{$rs->close();}}finally{$st->close();}
}
