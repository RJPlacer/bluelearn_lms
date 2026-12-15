<?php
require_once __DIR__.'/Content.php';
// C1.3: use controller-authenticated identities only. No scoring or grade writes.
function bl_quiz_rows(mysqli $db,string $sql,string $types='',array $args=[]): array {
    $st=$db->prepare($sql);try {if($types!=='')$st->bind_param($types,...$args);$st->execute();$rs=$st->get_result();try{return $rs->fetch_all(MYSQLI_ASSOC);}finally{$rs->close();}}finally{$st->close();}
}
function bl_quiz_write(mysqli $db,string $sql,string $types,array $args): int {
    $st=$db->prepare($sql);try{$st->bind_param($types,...$args);$st->execute();return (int)$db->insert_id;}finally{$st->close();}
}
function bl_quiz_text($v,int $max): string {
    if(!is_string($v))throw new DomainException('Invalid text.');
    $v=trim($v);if($v===''||preg_match('//u',$v)!==1||strlen($v)>$max*4||preg_match_all('/./us',$v)>$max)throw new DomainException('Enter text within the field limits.');return $v;
}
function bl_quiz_id($v): int {
    if(!is_string($v)&&!is_int($v))throw new DomainException('Invalid identifier.');
    $id=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);if($id===false)throw new DomainException('Invalid identifier.');return $id;
}
function bl_quiz_choice($v): string {
    if(!is_string($v)||!in_array($v,['A','B','C','D'],true))throw new DomainException('Choose a valid answer.');return $v;
}
function bl_quiz_answers(array $questions,$raw): array {
    if(!is_array($raw)||count($raw)!==count($questions)||!$questions||count($questions)>30)throw new DomainException('Answer every question exactly once.');
    $out=[];foreach($questions as $q){$id=(int)$q['id'];if(!array_key_exists($id,$raw))throw new DomainException('Question set changed.');$out[$id]=bl_quiz_choice($raw[$id]);}return $out;
}
function bl_quiz_student_questions_sql(): string {return 'SELECT id,prompt,option_a,option_b,option_c,option_d FROM quiz_questions WHERE quiz_id=? ORDER BY id LIMIT 31';}
function bl_quiz_student_list_sql(): string {return 'SELECT q.id,q.title,q.published_at,a.submitted_at FROM quizzes q LEFT JOIN quiz_attempts a ON a.quiz_id=q.id AND a.user_id=? WHERE q.course_id=? AND q.published_at IS NOT NULL AND EXISTS(SELECT 1 FROM enrolled_course e WHERE e.course_id=q.course_id AND e.user_id=?) ORDER BY q.content_position,q.id DESC LIMIT 100';}
function bl_quiz_access(mysqli $db,string $role,int $uid,int $course,bool $lock=false): void {
    $c=bl_quiz_rows($db,'SELECT id,teacher_id FROM courses WHERE id=?'.($lock?' AND archived_at IS NULL FOR UPDATE':''),'i',[$course]);
    if(!$c)throw new DomainException('Course unavailable.');
    if($role==='teacher'){if((int)$c[0]['teacher_id']!==$uid)throw new DomainException('Course unavailable.');}
    elseif($role==='student'){if(!bl_quiz_rows($db,'SELECT enrolled_id FROM enrolled_course WHERE course_id=? AND user_id=?'.($lock?' FOR UPDATE':''),'ii',[$course,$uid]))throw new DomainException('Course unavailable.');}
    else throw new DomainException('Role unavailable.');
}
function bl_quiz_context(mysqli $db,int $course,int $quiz,bool $student,bool $lock=false): array {
    $rows=bl_quiz_rows($db,'SELECT id,title,published_at FROM quizzes WHERE id=? AND course_id=?'.($student?' AND published_at IS NOT NULL':'').($lock?' FOR UPDATE':''),'ii',[$quiz,$course]);
    if(!$rows)throw new DomainException('Quiz unavailable.');return $rows[0];
}
function bl_quiz_change(mysqli $db,string $role,int $uid,int $course,?int $quiz,string $action,array $post): ?int {
    $db->begin_transaction();try{
        bl_quiz_access($db,$role,$uid,$course,true);
        if($role==='teacher' && $action==='bank'){
            $n=bl_quiz_rows($db,'SELECT COUNT(*) n FROM quiz_bank_questions WHERE course_id=?','i',[$course]);if((int)$n[0]['n']>=100)throw new DomainException('Question bank limit reached.');
            $p=bl_quiz_text($post['prompt']??null,1000);$opts=[];foreach(['a','b','c','d'] as $k)$opts[]=bl_quiz_text($post['option_'.$k]??null,500);
            if(count(array_unique($opts))!==4)throw new DomainException('Options must be distinct.');
            $correct=bl_quiz_choice($post['correct_option']??null);
            bl_quiz_write($db,'INSERT INTO quiz_bank_questions(course_id,prompt,option_a,option_b,option_c,option_d,correct_option) VALUES(?,?,?,?,?,?,?)','issssss',[$course,$p,...$opts,$correct]);
        }elseif($role==='teacher'&&$action==='create'){
            $n=bl_quiz_rows($db,'SELECT COUNT(*) n FROM quizzes WHERE course_id=?','i',[$course]);if((int)$n[0]['n']>=100)throw new DomainException('Quiz limit reached.');
            $quiz=bl_quiz_write($db,'INSERT INTO quizzes(course_id,title) VALUES(?,?)','is',[$course,bl_quiz_text($post['title']??null,150)]);
            bl_content_revision($db,$course,$uid,'quiz',$quiz,'create');
        }else{
            if($quiz===null)throw new DomainException('Select a quiz.');$q=bl_quiz_context($db,$course,$quiz,$role==='student',true);
            if($role==='teacher'){
                if($q['published_at']!==null)throw new DomainException('Published quizzes cannot be modified.');
                $questions=bl_quiz_rows($db,'SELECT id,bank_id FROM quiz_questions WHERE quiz_id=?','i',[$quiz]);
                if($action==='add'){
                    if(count($questions)>=30)throw new DomainException('Quiz question limit reached.');
                    $bank=bl_quiz_id($post['bank_id']??null);
                    $b=bl_quiz_rows($db,'SELECT id,prompt,option_a,option_b,option_c,option_d,correct_option FROM quiz_bank_questions WHERE id=? AND course_id=?','ii',[$bank,$course]);
                    if(!$b)throw new DomainException('Bank question unavailable.');foreach($questions as $row)if((int)$row['bank_id']===$bank)throw new DomainException('Question already added.');$r=$b[0];
                    bl_quiz_write($db,'INSERT INTO quiz_questions(quiz_id,bank_id,prompt,option_a,option_b,option_c,option_d,correct_option) VALUES(?,?,?,?,?,?,?,?)','iissssss',[$quiz,$bank,$r['prompt'],$r['option_a'],$r['option_b'],$r['option_c'],$r['option_d'],$r['correct_option']]);
                }elseif($action==='remove'){
                    $qid=bl_quiz_id($post['question_id']??null);bl_quiz_write($db,'DELETE FROM quiz_questions WHERE id=? AND quiz_id=?','ii',[$qid,$quiz]);
                }elseif($action==='publish'){
                    if(!$questions||($post['confirm_publish']??null)!=='1')throw new DomainException('Add questions and confirm publication.');
                    bl_quiz_write($db,'UPDATE quizzes SET published_at=NOW() WHERE id=? AND course_id=? AND published_at IS NULL','ii',[$quiz,$course]);
                }else throw new DomainException('Unknown quiz action.');
                bl_content_write($db,'UPDATE quizzes SET updated_at=CURRENT_TIMESTAMP WHERE id=? AND course_id=?','ii',[$quiz,$course]);
                bl_content_revision($db,$course,$uid,'quiz',$quiz,$action);
            }elseif($action==='submit'){
                if(($post['confirm_submit']??null)!=='1')throw new DomainException('Confirm your submission.');
                if(bl_quiz_rows($db,'SELECT id FROM quiz_attempts WHERE quiz_id=? AND user_id=?','ii',[$quiz,$uid]))throw new DomainException('You have already submitted this quiz.');
                $answers=bl_quiz_answers(bl_quiz_rows($db,bl_quiz_student_questions_sql(),'i',[$quiz]),$post['answers']??null);
                $attempt=bl_quiz_write($db,'INSERT INTO quiz_attempts(quiz_id,user_id) VALUES(?,?)','ii',[$quiz,$uid]);
                foreach($answers as $id=>$answer)bl_quiz_write($db,'INSERT INTO quiz_answers(attempt_id,question_id,selected_option) VALUES(?,?,?)','iis',[$attempt,$id,$answer]);
            }else throw new DomainException('Unknown quiz action.');
        }
        $db->commit();return $quiz;
    }catch(Throwable $e){$db->rollback();throw $e;}
}
