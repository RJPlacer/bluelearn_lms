<?php
require_once __DIR__.'/Content.php';
// C1.8: ordered course metadata; never changes lesson/task content or availability.
function bl_modules_scope(string $role): string {
    if($role==='teacher')return 'c.teacher_id=?';
    if($role==='student')return 'EXISTS (SELECT 1 FROM enrolled_course ec WHERE ec.course_id=c.id AND ec.user_id=?)';
    throw new InvalidArgumentException('Invalid module role');
}
function bl_modules_page($raw): int {
    return is_string($raw)&&preg_match('/^[0-9]{1,6}$/D',$raw)?max(1,min(10000,(int)$raw)):1;
}
function bl_modules_position($raw): int {
    if(!is_string($raw)||!preg_match('/^[1-9][0-9]{0,3}$/D',$raw))throw new DomainException('Position must be between 1 and 9999.');
    return (int)$raw;
}
function bl_modules_title($raw): string {
    if(!is_string($raw)||!preg_match('//u',$raw)||preg_match('/[\x00-\x1f\x7f]/',$raw))throw new DomainException('Invalid module title.');
    $s=trim($raw);if($s===''||strlen($s)>150)throw new DomainException('Module title must be 1–150 bytes.');return $s;
}
function bl_modules_rows(mysqli $db,string $sql,string $types,array $args): array {
    $st=$db->prepare($sql);try{$st->bind_param($types,...$args);$st->execute();$r=$st->get_result();try{return $r->fetch_all(MYSQLI_ASSOC);}finally{$r->close();}}finally{$st->close();}
}
function bl_modules_write(mysqli $db,string $sql,string $types,array $args): int {
    $st=$db->prepare($sql);try{$st->bind_param($types,...$args);$st->execute();return $st->affected_rows;}finally{$st->close();}
}
function bl_modules_courses_sql(string $role): string {
    return 'SELECT c.id,c.course_name FROM courses c WHERE '.bl_modules_scope($role).' ORDER BY c.course_name,c.id LIMIT 21 OFFSET ?';
}
function bl_modules_list_sql(string $role): string {
    return 'SELECT m.id,m.title,m.position,m.published FROM course_modules m JOIN courses c ON c.id=m.course_id WHERE c.id=? AND '.bl_modules_scope($role).($role==='student'?' AND m.published=1':'').' ORDER BY m.position,m.id LIMIT 51';
}
function bl_modules_kinds(): array {
    return ['lesson'=>['lessons','lesson_id','title','deadline'],'task'=>['tasks','task_id','task_name','task_deadline'],'quiz'=>['quizzes','quiz_id','title',null]];
}
function bl_modules_items_sql(string $role): string {
    $scope=bl_modules_scope($role);$student=$role==='student';$parts=[];
    foreach(bl_modules_kinds() as $kind=>[$table,$col,$title,$due]){
        $other=array_diff(['lesson_id','task_id','quiz_id'],[$col]);$only=implode(' AND ',array_map(fn($x)=>'i.'.$x.' IS NULL',$other));
        $state='NULL';
        if($student)$state=match($kind){'lesson'=>"CASE WHEN EXISTS(SELECT 1 FROM lesson_completion p WHERE p.lesson_id=a.id AND p.user_id=?) THEN 'Complete' ELSE 'Not complete' END",'task'=>"CASE WHEN (SELECT COUNT(*) FROM task_submissions s WHERE s.task_id=a.id AND s.user_id=?)>1 THEN 'Review duplicate submissions' WHEN EXISTS(SELECT 1 FROM task_submissions s WHERE s.task_id=a.id AND s.user_id=?) THEN 'Submitted' ELSE 'Not submitted' END",'quiz'=>"CASE WHEN EXISTS(SELECT 1 FROM quiz_attempts q WHERE q.quiz_id=a.id AND q.user_id=?) THEN 'Submitted' ELSE 'Not submitted' END"};
        $parts[]="SELECT i.id,i.module_id,i.position,'$kind' AS kind,a.id AS item_id,a.$title AS title,".($due?'a.'.$due:'NULL')." AS due_at,".($kind==='task'?'a.status':'NULL')." AS task_status,$state AS completion FROM course_module_items i JOIN course_modules m ON m.id=i.module_id JOIN courses c ON c.id=m.course_id JOIN $table a ON a.id=i.$col AND a.course_id=c.id WHERE $only AND c.id=? AND $scope".($student?' AND m.published=1':'').($student?($kind==='quiz'?' AND a.published_at IS NOT NULL':' AND a.published=1'):'');
    }
    return 'SELECT * FROM ('.implode(' UNION ALL ',$parts).') items ORDER BY module_id,position,id LIMIT 501';
}
function bl_modules_item_args(string $role,int $course,int $uid): array {
    return $role==='student'?[$uid,$course,$uid,$uid,$uid,$course,$uid,$uid,$course,$uid]:[$course,$uid,$course,$uid,$course,$uid];
}
function bl_modules_candidates_sql(string $role): string {
    $scope=bl_modules_scope($role);$student=$role==='student';$parts=[];
    foreach(bl_modules_kinds() as $kind=>[$table,$col,$title,$due]){
        $parts[]="SELECT '$kind' AS kind,a.id AS item_id,a.$title AS title FROM $table a JOIN courses c ON c.id=a.course_id WHERE c.id=? AND $scope".($student?($kind==='quiz'?' AND a.published_at IS NOT NULL':' AND a.published=1'):'')." AND NOT EXISTS (SELECT 1 FROM course_module_items i JOIN course_modules m ON m.id=i.module_id WHERE i.$col=a.id AND m.course_id=c.id".($student?' AND m.published=1':'').')';
    }
    return 'SELECT * FROM ('.implode(' UNION ALL ',$parts).') candidates ORDER BY title,kind,item_id LIMIT 31 OFFSET ?';
}
function bl_modules_change(mysqli $db,int $course,int $teacher,string $action,array $post): void {
    $db->begin_transaction();
    try {
        // Serialize module writes per owned course; verify every referenced record in the transaction.
        if(!bl_modules_rows($db,'SELECT id FROM courses WHERE id=? AND teacher_id=? AND archived_at IS NULL FOR UPDATE','ii',[$course,$teacher]))throw new DomainException('Course unavailable.');
        if($action==='create'){
            $title=bl_modules_title($post['title']??null);$position=bl_modules_position($post['position']??null);
            if((int)bl_modules_rows($db,'SELECT COUNT(*) AS n FROM course_modules WHERE course_id=?','i',[$course])[0]['n']>=50)throw new DomainException('Maximum 50 modules per course.');
            bl_modules_write($db,'INSERT INTO course_modules(course_id,title,position) VALUES(?,?,?)','isi',[$course,$title,$position]);
            $module=(int)$db->insert_id; bl_content_revision($db,$course,$teacher,'module',$module,'create');
        }elseif(in_array($action,['edit','delete','assign','remove','reorder','visibility'],true)){
            // IDs have already been validated by the controller.
            $module=(int)$post['module_id'];
            if(!bl_modules_rows($db,'SELECT id FROM course_modules WHERE id=? AND course_id=? FOR UPDATE','ii',[$module,$course]))throw new DomainException('Module unavailable.');
            if($action==='edit'){
                bl_modules_write($db,'UPDATE course_modules SET title=?,position=? WHERE id=? AND course_id=?','siii',[bl_modules_title($post['title']??null),bl_modules_position($post['position']??null),$module,$course]);
            }elseif($action==='visibility'){
                $visible=$post['published']??null;if(!in_array($visible,['0','1'],true))throw new DomainException('Invalid visibility.');
                bl_modules_write($db,'UPDATE course_modules SET published=? WHERE id=? AND course_id=?','iii',[(int)$visible,$module,$course]);
            }elseif($action==='delete'){
                if(($post['confirm']??null)!=='1')throw new DomainException('Confirm removal of the empty module.');
                if(bl_modules_rows($db,'SELECT id FROM course_module_items WHERE module_id=? LIMIT 1','i',[$module]))throw new DomainException('Remove all module items before deleting the module.');
                bl_content_revision($db,$course,$teacher,'module',$module,'delete');
                bl_modules_write($db,'DELETE FROM course_modules WHERE id=? AND course_id=?','ii',[$module,$course]);
            }elseif($action==='assign'){
                $kind=$post['kind']??null;if(!in_array($kind,['lesson','task','quiz'],true))throw new DomainException('Invalid activity type.');
                $item=(int)$post['item_id'];$position=bl_modules_position($post['position']??null);
                [$table,$col]=bl_modules_kinds()[$kind];
                if(!bl_modules_rows($db,"SELECT id FROM $table WHERE id=? AND course_id=? FOR UPDATE",'ii',[$item,$course]))throw new DomainException('Activity unavailable in this course.');
                if(bl_modules_rows($db,"SELECT id FROM course_module_items WHERE $col=?",'i',[$item]))throw new DomainException('Activity already belongs to a module.');
                if((int)bl_modules_rows($db,'SELECT COUNT(*) AS n FROM course_module_items i JOIN course_modules m ON m.id=i.module_id WHERE m.course_id=?','i',[$course])[0]['n']>=500)throw new DomainException('Maximum 500 assigned activities per course.');
                bl_modules_write($db,"INSERT INTO course_module_items(module_id,$col,position) VALUES(?,?,?)",'iii',[$module,$item,$position]);
            }else{
                $entry=(int)$post['entry_id'];
                if(!bl_modules_rows($db,'SELECT id FROM course_module_items WHERE id=? AND module_id=? FOR UPDATE','ii',[$entry,$module]))throw new DomainException('Module item unavailable.');
                if($action==='remove')bl_modules_write($db,'DELETE FROM course_module_items WHERE id=? AND module_id=?','ii',[$entry,$module]);
                else bl_modules_write($db,'UPDATE course_module_items SET position=? WHERE id=? AND module_id=?','iii',[bl_modules_position($post['position']??null),$entry,$module]);
            }
            if($action!=='delete'){bl_content_write($db,'UPDATE course_modules SET updated_at=CURRENT_TIMESTAMP WHERE id=? AND course_id=?','ii',[$module,$course]);bl_content_revision($db,$course,$teacher,'module',$module,$action);}
        }else throw new DomainException('Unknown module action.');
        $db->commit();
    }catch(Throwable $e){$db->rollback();throw $e;}
}
