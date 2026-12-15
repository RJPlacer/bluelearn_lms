<?php
// C1.7: read-only index of existing academic attachments. Never return storage paths.
function bl_resources_kind($value): string {
    return is_string($value) && in_array($value,['all','lesson','task'],true) ? $value : 'all';
}
function bl_resources_search($value): string {
    if (!is_string($value) || strlen($value)>200 || !preg_match('//u',$value) || preg_match('/[\x00-\x1f\x7f]/',$value)) return '';
    return trim($value);
}
function bl_resources_pattern(string $query): string {
    return '%'.strtr($query,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
}
function bl_resources_page($value): int {
    return is_string($value) && preg_match('/^[0-9]{1,6}$/D',$value) ? max(1,min(10000,(int)$value)) : 1;
}
function bl_resources_sql(string $role,string $kind): string {
    if (!in_array($role,['student','teacher'],true) || !in_array($kind,['all','lesson','task'],true)) throw new InvalidArgumentException('Invalid resource scope');
    $scope=$role==='teacher'?'c.teacher_id=?':'EXISTS (SELECT 1 FROM enrolled_course ec WHERE ec.course_id=c.id AND ec.user_id=?)';
    $lesson="SELECT 'lesson' AS kind,l.id AS item_id,c.id AS course_id,c.course_name,l.title,l.created_at,NULL AS task_status FROM lessons l JOIN courses c ON c.id=l.course_id WHERE $scope".($role==='student'?' AND l.published=1':'')." AND l.file_path IS NOT NULL AND TRIM(l.file_path)<>''";
    $task="SELECT 'task' AS kind,t.id AS item_id,c.id AS course_id,c.course_name,t.task_name AS title,t.created_at,t.status AS task_status FROM tasks t JOIN courses c ON c.id=t.course_id WHERE $scope".($role==='student'?' AND t.published=1':'')." AND t.file_path IS NOT NULL AND TRIM(t.file_path)<>''";
    $source=$kind==='all'?($lesson.' UNION ALL '.$task):($kind==='lesson'?$lesson:$task);
    return "SELECT * FROM ($source) resources WHERE (title LIKE ? ESCAPE '!' OR course_name LIKE ? ESCAPE '!') ORDER BY created_at DESC,course_id,kind,item_id LIMIT 25 OFFSET ?";
}
function bl_resources_items(mysqli $conn,string $role,int $uid,string $kind,string $search,int $page): array {
    if ($uid<1 || $page<1 || $page>10000 || bl_resources_search($search)!==$search) throw new InvalidArgumentException('Invalid resource context');
    $pattern=bl_resources_pattern($search);$offset=($page-1)*24;
    $st=$conn->prepare(bl_resources_sql($role,$kind));
    try {
        if($kind==='all')$st->bind_param('iissi',$uid,$uid,$pattern,$pattern,$offset);
        else $st->bind_param('issi',$uid,$pattern,$pattern,$offset);
        $st->execute();$result=$st->get_result();$rows=$result->fetch_all(MYSQLI_ASSOC);$result->close();
    } finally {$st->close();}
    return ['rows'=>array_slice($rows,0,24),'more'=>count($rows)>24 && $page<10000];
}
