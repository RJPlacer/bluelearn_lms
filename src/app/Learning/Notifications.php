<?php
// C1.9: derived notifications, no background jobs or delivery side effects.
require_once __DIR__.'/Modules.php';
function bl_notifications_filter($raw): string {
    return is_string($raw)&&in_array($raw,['all','upcoming','past','updates'],true)?$raw:'all';
}
function bl_notifications_bounds(string $now): array {
    $date=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$now,new DateTimeZone('UTC'));
    if(!$date||$date->format('Y-m-d H:i:s')!==$now)throw new RuntimeException('Database clock unavailable.');
    return [$date->modify('-30 days')->format('Y-m-d H:i:s'),$now,$date->modify('+7 days')->format('Y-m-d H:i:s'),$date->modify('-14 days')->format('Y-m-d H:i:s')];
}
function bl_notifications_query(string $role,int $uid,array $bounds,string $filter,int $page,bool $countOnly=false): array {
    if(!in_array($role,['student','teacher'],true)||$uid<1||$filter!==bl_notifications_filter($filter)||$page<1||$page>10000)throw new InvalidArgumentException('Invalid notification context.');
    [$past,$now,$future,$recent]=$bounds;$scope=bl_modules_scope($role);$student=$role==='student';$parts=[];$args=[];$types='';
    if($filter!=='updates'){
        foreach(['lesson'=>['lessons','title','deadline'],'task'=>['tasks','task_name','task_deadline']] as $kind=>[$table,$title,$due]){
            $parts[]="SELECT '$kind' AS kind,a.id AS item_id,c.id AS course_id,c.course_name,a.$title AS title,a.$due AS event_at,CASE WHEN a.$due<? THEN 'past' ELSE 'upcoming' END AS category,".($kind==='task'?'a.status':'NULL')." AS task_status FROM $table a JOIN courses c ON c.id=a.course_id WHERE $scope AND c.archived_at IS NULL AND a.$due>=? AND a.$due<=?".($student?' AND a.published=1':'').($student?($kind==='lesson'?" AND NOT EXISTS(SELECT 1 FROM lesson_completion p WHERE p.lesson_id=a.id AND p.user_id=?)":" AND NOT EXISTS(SELECT 1 FROM task_submissions s WHERE s.task_id=a.id AND s.user_id=?)"):'');
            array_push($args,$now,$uid,$past,$future);$types.='siss';if($student){$args[]=$uid;$types.='i';}
        }
    }
    if($student&&in_array($filter,['all','updates'],true)){
        $parts[]="SELECT 'quiz' AS kind,q.id AS item_id,c.id AS course_id,c.course_name,q.title AS title,q.published_at AS event_at,'updates' AS category,NULL AS task_status FROM quizzes q JOIN courses c ON c.id=q.course_id WHERE $scope AND c.archived_at IS NULL AND q.published_at>=? AND q.published_at<=? AND NOT EXISTS(SELECT 1 FROM quiz_attempts a WHERE a.quiz_id=q.id AND a.user_id=?)";
        array_push($args,$uid,$recent,$now,$uid);$types.='issi';
        // Only own submissions and currently enrolled courses; no feedback text in the notification list.
        $parts[]="SELECT 'feedback',s.id,c.id,c.course_name,t.task_name,MAX(f.created_at),'updates',NULL FROM assignment_feedback f JOIN task_submissions s ON s.id=f.submission_id JOIN tasks t ON t.id=s.task_id JOIN courses c ON c.id=t.course_id WHERE $scope AND s.user_id=? AND f.created_at>=? AND f.created_at<=? GROUP BY s.id,c.id,c.course_name,t.task_name";
        array_push($args,$uid,$uid,$recent,$now);$types.='iiss';
    }
    if(!$parts)return ['sql'=>null,'types'=>'','args'=>[]];
    $sql=($countOnly?'SELECT COUNT(*) AS total FROM (':'SELECT * FROM (').implode(' UNION ALL ',$parts).') notices';
    if($filter!=='all'){$sql.=' WHERE category=?';$args[]=$filter;$types.='s';}
    if($countOnly)return compact('sql','types','args');
    $sql.=" ORDER BY CASE category WHEN 'upcoming' THEN 0 WHEN 'updates' THEN 1 ELSE 2 END,CASE WHEN category='upcoming' THEN event_at ELSE NULL END ASC,CASE WHEN category<>'upcoming' THEN event_at ELSE NULL END DESC,course_id,kind,item_id LIMIT 31 OFFSET ?";
    $args[]=($page-1)*30;$types.='i';return ['sql'=>$sql,'types'=>$types,'args'=>$args];
}
function bl_notifications_db_now(mysqli $conn): string {
    return $conn->query("SELECT DATE_FORMAT(NOW(),'%Y-%m-%d %H:%i:%s')")->fetch_row()[0];
}
function bl_notifications_total(mysqli $conn, string $role, int $id): int {
    $query=bl_notifications_query($role,$id,bl_notifications_bounds(bl_notifications_db_now($conn)),'all',1,true);
    return (int)bl_modules_rows($conn,$query['sql'],$query['types'],$query['args'])[0]['total'];
}
