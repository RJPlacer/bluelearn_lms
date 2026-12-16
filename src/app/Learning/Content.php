<?php
// C2.1: teacher-owned content operations. No academic records are copied.
require_once __DIR__.'/PortalNotices.php';
function bl_content_types(): array {
    return ['lesson'=>['lessons','title','deadline'], 'task'=>['tasks','task_name','task_deadline'],
            'quiz'=>['quizzes','title','deadline'], 'module'=>['course_modules','title',null]];
}
function bl_content_rows(mysqli $db,string $sql,string $types='',array $args=[]): array {
    $st=$db->prepare($sql);try{if($types!=='')$st->bind_param($types,...$args);$st->execute();return $st->get_result()->fetch_all(MYSQLI_ASSOC);}finally{$st->close();}
}
function bl_content_write(mysqli $db,string $sql,string $types,array $args): int {
    $st=$db->prepare($sql);try{$st->bind_param($types,...$args);$st->execute();return (int)$st->insert_id;}finally{$st->close();}
}
function bl_content_kind($raw): string {
    if(!is_string($raw)||!isset(bl_content_types()[$raw]))throw new DomainException('Unknown content type.');
    return $raw;
}
function bl_content_position($raw): int {
    if((!is_int($raw)&&!is_string($raw))||!preg_match('/^[0-9]{1,5}$/D',(string)$raw)||(int)$raw>9999)throw new DomainException('Order must be 0–9999.');
    return (int)$raw;
}
function bl_content_text($raw,int $limit,bool $required=false): string {
    if(!is_string($raw)||!preg_match('//u',$raw)||str_contains($raw,"\0"))throw new DomainException('Invalid text.');
    $value=trim($raw);if(mb_strlen($value,'UTF-8')>$limit||($required&&$value===''))throw new DomainException('Check text length.');
    return $value;
}
function bl_content_visibility($raw): int {
    if(!in_array($raw,['0','1',0,1],true))throw new DomainException('Invalid publication state.');
    return (int)$raw;
}
function bl_content_course(mysqli $db,int $course,int $uid,bool $lock=false): array {
    $rows=bl_content_rows($db,'SELECT * FROM courses WHERE id=? AND teacher_id=?'.($lock?' FOR UPDATE':''),'ii',[$course,$uid]);
    if(!$rows)throw new DomainException('Course unavailable.');return $rows[0];
}
function bl_content_item(mysqli $db,int $course,string $kind,int $id,bool $lock=false): array {
    [$table]=bl_content_types()[bl_content_kind($kind)];
    $rows=bl_content_rows($db,"SELECT * FROM $table WHERE id=? AND course_id=?".($lock?' FOR UPDATE':''),'ii',[$id,$course]);
    if(!$rows)throw new DomainException('Content unavailable in this course.');return $rows[0];
}
function bl_content_snapshot(array $row): array {
    // Keep metadata and authored text, not filesystem locations, answers, enrollment or student data.
    $keys=['course_name','course_description','objectives','learning_outcomes','title','task_name','description','deadline','task_deadline','duration_minutes','published','published_at','archived_at','content_position','position','total_score','updated_at'];
    return array_intersect_key($row,array_flip($keys))+ (array_key_exists('file_path',$row)?['has_attachment'=>!empty($row['file_path'])]:[]);
}
function bl_content_revision(mysqli $db,int $course,int $actor,string $kind,int $item,string $action,?array $row=null): int {
    $row??=$kind==='course'?bl_content_course($db,$course,$actor):bl_content_item($db,$course,$kind,$item);
    $data=bl_content_snapshot($row);
    if ($kind==='lesson') {
        $data['linked_task_id'] = $db->execute_query('SELECT task_id FROM lesson_task_links WHERE lesson_id=?',[$item])->fetch_row()[0] ?? null;
    }
    if($kind==='quiz')$data['questions']=bl_content_rows($db,'SELECT prompt,option_a,option_b,option_c,option_d FROM quiz_questions WHERE quiz_id=? ORDER BY id LIMIT 31','i',[$item]);
    if($kind==='module')$data['activities']=bl_content_rows($db,'SELECT lesson_id,task_id,quiz_id,position FROM course_module_items WHERE module_id=? ORDER BY position,id LIMIT 501','i',[$item]);
    $snapshot=json_encode($data,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
    return bl_content_write($db,'INSERT INTO course_content_revisions(course_id,actor_id,kind,item_id,action,snapshot) VALUES(?,?,?,?,?,?)','iisiss',[$course,$actor,$kind,$item,$action,$snapshot]);
}
function bl_content_search_pattern(string $value): string {return '%'.strtr($value,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';}
function bl_content_list_sql(string $kind,string $state,string $sort): string {
    if(!in_array($kind,['all','lesson','task','quiz','module'],true)||!in_array($state,['all','draft','published'],true)||!in_array($sort,['position','title','updated'],true))throw new DomainException('Invalid filter.');
    $parts=[];
    foreach(bl_content_types() as $k=>[$table,$title,$deadline]){
        if($kind!=='all'&&$kind!==$k)continue;
        $stateExpr=$k==='quiz'?'CASE WHEN a.published_at IS NULL THEN 0 ELSE 1 END':'a.published';
        $position=$k==='module'?'a.position':'a.content_position';
        $parts[]="SELECT '$k' AS kind,a.id,a.$title AS title,$stateExpr AS published,$position AS position,a.updated_at FROM $table a JOIN courses c ON c.id=a.course_id WHERE c.id=? AND c.teacher_id=?";
    }
    $order=match($sort){'title'=>'title,kind,id','updated'=>'updated_at DESC,kind,id',default=>'position,kind,id'};
    return 'SELECT * FROM ('.implode(' UNION ALL ',$parts).") content WHERE title LIKE ? ESCAPE '!'".($state==='all'?'':(' AND published='.($state==='published'?1:0)))." ORDER BY $order LIMIT 26 OFFSET ?";
}
function bl_content_list(mysqli $db,int $course,int $teacher,string $kind,string $state,string $sort,string $search,int $page): array {
    $sql=bl_content_list_sql($kind,$state,$sort);$n=$kind==='all'?4:1;$args=[];for($i=0;$i<$n;$i++)array_push($args,$course,$teacher);
    array_push($args,bl_content_search_pattern($search),($page-1)*25);
    return bl_content_rows($db,$sql,str_repeat('ii',$n).'si',$args);
}
function bl_content_copy_attachment(mysqli $db,string $kind,array $row,int $teacher,array &$files): ?string {
    if(empty($row['file_path'])){if($kind==='task')throw new DomainException('Assignment attachment is missing.');return null;}
    require_once dirname(__DIR__,2).'/pages/attachment_security.php';
    $root=dirname(__DIR__,3);$record=bl_attachment_record($db,$kind,(int)$row['id'],['role'=>'teacher','id'=>$teacher]);
    $source=$record?bl_attachment_path($record['file_path'],$kind,$root):null;
    if(!$source)throw new DomainException('Attachment is unavailable or ambiguous; repair it before copying.');
    $dir=$kind==='lesson'?'lesson_uploads':'admin_uploads';$total=0;foreach($files as [$key,$bucket]){$existing=bl_private_path($key,$bucket,$root);if($existing)$total+=filesize($existing);}
    if($total+filesize($source)>100*1024*1024)throw new DomainException('Copy exceeds the 100 MB attachment limit.');
    $ext=strtolower(pathinfo($source,PATHINFO_EXTENSION));
    if(filesize($source)<1||filesize($source)>20*1024*1024||!bl_private_valid_content($source,$ext,$dir))throw new DomainException('Attachment cannot be safely duplicated.');
    $base=bl_private_dir($root,$dir,true);if(!$base)throw new RuntimeException('Storage unavailable.');
    $name=bin2hex(random_bytes(24)).'.'.$ext;$target=$base.DIRECTORY_SEPARATOR.$name;
    $out=fopen($target,'xb');if(!$out)throw new RuntimeException('Copy destination unavailable.');
    $key='private/'.$dir.'/'.$name;$files[]=[$key,$dir];
    $in=fopen($source,'rb');try{if(!$in||stream_copy_to_stream($in,$out,20*1024*1024+1)!==filesize($source))throw new RuntimeException('Attachment copy failed.');}finally{if($in)fclose($in);fclose($out);}
    @chmod($target,0600);return $key;
}
function bl_content_duplicate_item(mysqli $db,int $sourceCourse,int $targetCourse,int $teacher,string $kind,int $id,array &$files,bool $rename=true,array $bankMap=[]): int {
    $row=bl_content_item($db,$sourceCourse,$kind,$id,true);
    if($kind==='lesson'){
        $name=$rename?mb_substr($row['title'],0,247).' (copy)':$row['title'];
        $file=bl_content_copy_attachment($db,$kind,$row,$teacher,$files);
        $new=bl_content_write($db,'INSERT INTO lessons(course_id,title,description,file_path,deadline,published,content_position,duration_minutes) VALUES(?,?,?,?,?,0,?,?)','issssii',[$targetCourse,$name,$row['description'],$file,$row['deadline'],$row['content_position'],$row['duration_minutes']]);
        if ($sourceCourse===$targetCourse) {
            $db->execute_query('INSERT INTO lesson_task_links (lesson_id,task_id) SELECT ?,task_id FROM lesson_task_links WHERE lesson_id=?',[$new,$id]);
        }
    }elseif($kind==='task'){
        $name=$rename?mb_substr($row['task_name'],0,247).' (copy)':$row['task_name'];
        $file=bl_content_copy_attachment($db,$kind,$row,$teacher,$files);
        $new=bl_content_write($db,'INSERT INTO tasks(course_id,task_name,description,file_path,task_deadline,total_score,published,content_position,duration_minutes) VALUES(?,?,?,?,?,?,0,?,?)','issssiii',[$targetCourse,$name,$row['description'],$file,$row['task_deadline'],$row['total_score'],$row['content_position'],$row['duration_minutes']]);
        foreach(bl_content_rows($db,'SELECT criteria_name,weight_percentage FROM grading_criteria WHERE task_id=?','i',[$id]) as $criteria)
            bl_content_write($db,'INSERT INTO grading_criteria(task_id,criteria_name,weight_percentage) VALUES(?,?,?)','isd',[$new,$criteria['criteria_name'],$criteria['weight_percentage']]);
    }elseif($kind==='quiz'){
        $name=$rename?mb_substr($row['title'],0,142).' (copy)':$row['title'];
        if((int)bl_content_rows($db,'SELECT COUNT(*) n FROM quizzes WHERE course_id=?','i',[$targetCourse])[0]['n']>=100)throw new DomainException('Quiz limit reached.');
        $new=bl_content_write($db,'INSERT INTO quizzes(course_id,title,content_position,deadline,duration_minutes) VALUES(?,?,?,?,?)','isisi',[$targetCourse,$name,$row['content_position'],$row['deadline'],$row['duration_minutes']]);
        foreach(bl_content_rows($db,'SELECT * FROM quiz_questions WHERE quiz_id=? ORDER BY id','i',[$id]) as $q){
            $bank = $q['bank_id'];
            if ($bank !== null && $sourceCourse !== $targetCourse) {
                $bank = $bankMap[(int)$bank] ?? throw new DomainException('Question bank reference is invalid.');
            }
            bl_content_write($db,'INSERT INTO quiz_questions(quiz_id,bank_id,prompt,option_a,option_b,option_c,option_d,correct_option) VALUES(?,?,?,?,?,?,?,?)','iissssss',[$new,$bank,$q['prompt'],$q['option_a'],$q['option_b'],$q['option_c'],$q['option_d'],$q['correct_option']]);
        }
    }else{
        if((int)bl_content_rows($db,'SELECT COUNT(*) n FROM course_modules WHERE course_id=?','i',[$targetCourse])[0]['n']>=50)throw new DomainException('Module limit reached.');
        $name=$rename?mb_substr($row['title'],0,142).' (copy)':$row['title'];
        $new=bl_content_write($db,'INSERT INTO course_modules(course_id,title,position,published) VALUES(?,?,?,0)','isi',[$targetCourse,$name,$row['position']]);
    }
    bl_content_revision($db,$targetCourse,$teacher,$kind,$new,'duplicate');
    return $new;
}
function bl_content_copy_course(mysqli $db,array $source,int $teacher,array &$files): int {
    $old=(int)$source['id'];$code=null;
    for($i=0;$i<30;$i++){$candidate=(string)random_int(100000,999999);if(!bl_content_rows($db,'SELECT id FROM courses WHERE course_code=? LIMIT 1','s',[$candidate])){$code=$candidate;break;}}
    if(!$code)throw new DomainException('Could not allocate an enrollment code.');
    $name=null;for($n=1;$n<=100;$n++){
        $suffix=$n===1?' (copy)':' (copy '.$n.')';$candidate=mb_substr($source['course_name'],0,100-mb_strlen($suffix)).$suffix;
        if(!bl_content_rows($db,'SELECT id FROM courses WHERE course_name=? LIMIT 1','s',[$candidate])){$name=$candidate;break;}
    }
    if($name===null)throw new DomainException('Course copy name limit reached.');
    $new=bl_content_write($db,'INSERT INTO courses(teacher_id,course_name,course_description,course_code,objectives,learning_outcomes) VALUES(?,?,?,?,?,?)','isssss',[$teacher,$name,$source['course_description'],$code,$source['objectives'],$source['learning_outcomes']]);
    $bank=[];foreach(bl_content_rows($db,'SELECT * FROM quiz_bank_questions WHERE course_id=? ORDER BY id LIMIT 101','i',[$old]) as $q){
        if(count($bank)>=100)throw new DomainException('Question bank exceeds copy limit.');
        $bank[(int)$q['id']]=bl_content_write($db,'INSERT INTO quiz_bank_questions(course_id,prompt,option_a,option_b,option_c,option_d,correct_option) VALUES(?,?,?,?,?,?,?)','issssss',[$new,$q['prompt'],$q['option_a'],$q['option_b'],$q['option_c'],$q['option_d'],$q['correct_option']]);
    }
    $map=[];foreach(bl_content_types() as $kind=>[$table]){
        $items=bl_content_rows($db,"SELECT id FROM $table WHERE course_id=? ORDER BY id LIMIT 501",'i',[$old]);
        if(count($items)>500)throw new DomainException('Course exceeds copy limit.');
        foreach($items as $item){$id=(int)$item['id'];$map[$kind][$id]=bl_content_duplicate_item($db,$old,$new,$teacher,$kind,$id,$files,false,$bank);}
    }
    $links = $db->execute_query('SELECT link.lesson_id,link.task_id FROM lesson_task_links link
        JOIN lessons l ON l.id=link.lesson_id WHERE l.course_id=?',[$old])->fetch_all(MYSQLI_ASSOC);
    foreach ($links as $link) {
        $lesson = $map['lesson'][(int)$link['lesson_id']] ?? null;
        $task = $map['task'][(int)$link['task_id']] ?? null;
        if (!$lesson || !$task) throw new DomainException('Linked task mapping is invalid.');
        $db->execute_query('INSERT INTO lesson_task_links (lesson_id,task_id) VALUES (?,?)',[$lesson,$task]);
        bl_content_revision($db,$new,$teacher,'lesson',$lesson,'copy_link');
    }
    $entries=bl_content_rows($db,'SELECT i.* FROM course_module_items i JOIN course_modules m ON m.id=i.module_id WHERE m.course_id=? ORDER BY i.id LIMIT 501','i',[$old]);
    if(count($entries)>500)throw new DomainException('Module organization exceeds copy limit.');
    foreach($entries as $i){
        $module=$map['module'][(int)$i['module_id']]??null;$used=false;
        foreach(['lesson','task','quiz'] as $kind){$col=$kind.'_id';if($i[$col]===null)continue;$item=$map[$kind][(int)$i[$col]]??null;if(!$module||!$item||$used)throw new DomainException('Module mapping is invalid.');
            bl_content_write($db,"INSERT INTO course_module_items(module_id,$col,position) VALUES(?,?,?)",'iii',[$module,$item,$i['position']]);$used=true;
        }
    }
    foreach($map['module']??[] as $module)bl_content_revision($db,$new,$teacher,'module',$module,'copy_structure');
    bl_content_revision($db,$new,$teacher,'course',$new,'duplicate');return $new;
}
function bl_content_change(mysqli $db,int $course,int $teacher,string $action,array $post): int {
    $files=[];$namedLock=false;
    if($action==='copy_course'){$namedLock=(int)$db->query("SELECT GET_LOCK('bluelearn_course_codes',5) AS acquired")->fetch_assoc()['acquired']===1;if(!$namedLock)throw new DomainException('Course creation is busy.');}
    $db->begin_transaction();try{
        $c=bl_content_course($db,$course,$teacher,true);
        if($action==='archive'||$action==='restore'){
            if(($post['confirm']??null)!=='1')throw new DomainException('Confirm the course state change.');
            bl_content_write($db,'UPDATE courses SET archived_at='.($action==='archive'?'CURRENT_TIMESTAMP':'NULL').' WHERE id=? AND teacher_id=?','ii',[$course,$teacher]);
            bl_content_revision($db,$course,$teacher,'course',$course,$action);
        }elseif($action==='copy_course'){
            if(($post['confirm']??null)!=='1')throw new DomainException('Confirm course duplication.');
            $course=bl_content_copy_course($db,$c,$teacher,$files);
        }else{
            if($c['archived_at']!==null)throw new DomainException('Restore this course before changing content.');
            if($action==='metadata'){
                $name=bl_content_text($post['name']??null,100,true);$description=bl_content_text($post['description']??null,255,true);
                $objectives=bl_content_text($post['objectives']??null,4000);$outcomes=bl_content_text($post['learning_outcomes']??null,4000);
                bl_content_write($db,'UPDATE courses SET course_name=?,course_description=?,objectives=?,learning_outcomes=? WHERE id=? AND teacher_id=?','ssssii',[$name,$description,$objectives,$outcomes,$course,$teacher]);
                bl_content_write($db,'UPDATE enrolled_course SET course_name=?,course_desc=? WHERE course_id=? AND teacher_id=?','ssii',[$name,$description,$course,$teacher]);
                bl_content_revision($db,$course,$teacher,'course',$course,'metadata');
            }else{
                $kind=bl_content_kind($post['kind']??null);$id=bl_course_id($post['item_id']??null);$row=bl_content_item($db,$course,$kind,$id,true);
                [$table]=bl_content_types()[$kind];
                if($action==='duplicate'){
                    if(($post['confirm']??null)!=='1')throw new DomainException('Confirm duplication.');
                    bl_content_duplicate_item($db,$course,$course,$teacher,$kind,$id,$files);
                }elseif($action==='reorder'){
                    $position=bl_content_position($post['position']??null);if($kind==='module'&&$position===0)throw new DomainException('Module order must be 1–9999.');$col=$kind==='module'?'position':'content_position';
                    bl_content_write($db,"UPDATE $table SET $col=? WHERE id=? AND course_id=?",'iii',[$position,$id,$course]);
                    bl_content_revision($db,$course,$teacher,$kind,$id,'reorder');
                }elseif($action==='visibility'&&in_array($kind,['lesson','task','module'],true)){
                    $visible=bl_content_visibility($post['published']??null);
                    if(($post['confirm']??null)!=='1')throw new DomainException('Confirm publication change.');
                    if ((int)$row['published']===$visible) {
                        $db->commit();
                        return $course;
                    }
                    if(!$visible&&(($kind==='lesson'&&(bl_content_rows($db,'SELECT 1 FROM lesson_completion WHERE lesson_id=? LIMIT 1','i',[$id])||bl_content_rows($db,'SELECT 1 FROM grades WHERE lesson_id=? LIMIT 1','i',[$id])))||($kind==='task'&&($row['grade']!==null||bl_task_has_records($db,$id)))))throw new DomainException('Content with academic history cannot be returned to draft.');
                    bl_content_write($db,"UPDATE $table SET published=? WHERE id=? AND course_id=?",'iii',[$visible,$id,$course]);
                    $revision=bl_content_revision($db,$course,$teacher,$kind,$id,$visible?'publish':'draft');
                    if ($visible && in_array($kind,['lesson','task'],true)) {
                        bl_notice_course($db,$course,$kind,$id,"$kind:published:$id:$revision");
                    }
                }else throw new DomainException('Unknown content action.');
            }
        }
        $db->commit();return $course;
    }catch(Throwable $e){$db->rollback();foreach($files as [$key,$dir])bl_private_discard($key,$dir);throw $e;}
    finally{if($namedLock)$db->query("SELECT RELEASE_LOCK('bluelearn_course_codes')");}
}
