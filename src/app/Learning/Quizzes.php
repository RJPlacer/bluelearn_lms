<?php
require_once __DIR__.'/Content.php';
require_once __DIR__.'/ActivityTiming.php';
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
function bl_quiz_question_input(array $post): array {
    $question = ['prompt' => bl_quiz_text($post['prompt'] ?? null, 1000)];
    $options = [];
    foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $field) {
        $options[$field] = bl_quiz_text($post[$field] ?? null, 500);
    }
    if (count(array_unique($options)) !== 4) {
        throw new DomainException('Enter four different answer options.');
    }
    return $question + $options + ['correct_option' => bl_quiz_choice($post['correct_option'] ?? null)];
}
function bl_quiz_answers(array $questions,$raw): array {
    if(!is_array($raw)||count($raw)!==count($questions)||!$questions||count($questions)>30)throw new DomainException('Answer every question exactly once.');
    $out=[];foreach($questions as $q){$id=(int)$q['id'];if(!array_key_exists($id,$raw))throw new DomainException('Question set changed.');$out[$id]=bl_quiz_choice($raw[$id]);}return $out;
}
function bl_quiz_student_questions_sql(): string {return 'SELECT id,prompt,option_a,option_b,option_c,option_d FROM quiz_questions WHERE quiz_id=? ORDER BY id LIMIT 31';}
function bl_quiz_student_list_sql(): string {return 'SELECT q.id,q.title,q.published_at,q.deadline,q.duration_minutes,(q.deadline<=CURRENT_TIMESTAMP) AS closed,a.submitted_at FROM quizzes q LEFT JOIN quiz_attempts a ON a.quiz_id=q.id AND a.user_id=? WHERE q.course_id=? AND q.published_at IS NOT NULL AND EXISTS(SELECT 1 FROM enrolled_course e WHERE e.course_id=q.course_id AND e.user_id=?) ORDER BY q.content_position,q.id DESC LIMIT 100';}
function bl_quiz_access(mysqli $db,string $role,int $uid,int $course,bool $lock=false): void {
    $c=bl_quiz_rows($db,'SELECT id,teacher_id FROM courses WHERE id=?'.($lock?' AND archived_at IS NULL FOR UPDATE':''),'i',[$course]);
    if(!$c)throw new DomainException('Course unavailable.');
    if($role==='teacher'){if((int)$c[0]['teacher_id']!==$uid)throw new DomainException('Course unavailable.');}
    elseif($role==='student'){if(!bl_quiz_rows($db,'SELECT enrolled_id FROM enrolled_course WHERE course_id=? AND user_id=?'.($lock?' FOR UPDATE':''),'ii',[$course,$uid]))throw new DomainException('Course unavailable.');}
    else throw new DomainException('Role unavailable.');
}
function bl_quiz_context(mysqli $db,int $course,int $quiz,bool $student,bool $lock=false): array {
    $rows=bl_quiz_rows($db,'SELECT id,title,published_at,deadline,duration_minutes,(deadline<=NOW()) AS closed FROM quizzes WHERE id=? AND course_id=?'.($student?' AND published_at IS NOT NULL':'').($lock?' FOR UPDATE':''),'ii',[$quiz,$course]);
    if(!$rows)throw new DomainException('Quiz unavailable.');return $rows[0];
}
function bl_quiz_change(mysqli $db,string $role,int $uid,int $course,?int $quiz,string $action,array $post): ?int {
    $db->begin_transaction();try{
        bl_quiz_access($db,$role,$uid,$course,true);
        if($role==='teacher' && $action==='bank'){
            $n=bl_quiz_rows($db,'SELECT COUNT(*) n FROM quiz_bank_questions WHERE course_id=?','i',[$course]);if((int)$n[0]['n']>=100)throw new DomainException('Question bank limit reached.');
            $question = bl_quiz_question_input($post);
            bl_quiz_write($db,'INSERT INTO quiz_bank_questions(course_id,prompt,option_a,option_b,option_c,option_d,correct_option) VALUES(?,?,?,?,?,?,?)','issssss',[$course,...array_values($question)]);
        }elseif($role==='teacher'&&$action==='create'){
            $n=bl_quiz_rows($db,'SELECT COUNT(*) n FROM quizzes WHERE course_id=?','i',[$course]);if((int)$n[0]['n']>=100)throw new DomainException('Quiz limit reached.');
            $deadline=bl_activity_deadline($post['deadline']??'');
            $duration=bl_activity_minutes($post['duration_minutes']??'');
            $quiz=bl_quiz_write($db,'INSERT INTO quizzes(course_id,title,deadline,duration_minutes) VALUES(?,?,?,?)',
                'issi',[$course,bl_quiz_text($post['title']??null,150),$deadline,$duration]);
            bl_content_revision($db,$course,$uid,'quiz',$quiz,'create');
        }else{
            if($quiz===null)throw new DomainException('Select a quiz.');$q=bl_quiz_context($db,$course,$quiz,$role==='student',true);
            if($role==='teacher' && $action==='schedule'){
                bl_quiz_schedule($db,$course,$uid,$q,$post);
            }elseif($role==='teacher'){
                if($q['published_at']!==null)throw new DomainException('Published quizzes cannot be modified.');
                $questions=bl_quiz_rows($db,'SELECT id,bank_id FROM quiz_questions WHERE quiz_id=?','i',[$quiz]);
                if ($action === 'add_question') {
                    if (count($questions) >= 30) throw new DomainException('Quiz question limit reached.');
                    $question = bl_quiz_question_input($post);
                    $saved = bl_quiz_rows($db, 'SELECT prompt,option_a,option_b,option_c,option_d,correct_option FROM quiz_questions WHERE quiz_id=? AND bank_id IS NULL', 'i', [$quiz]);
                    if (in_array($question, $saved, true)) throw new DomainException('This question is already in the quiz.');
                    bl_quiz_write($db, 'INSERT INTO quiz_questions(quiz_id,prompt,option_a,option_b,option_c,option_d,correct_option) VALUES(?,?,?,?,?,?,?)', 'issssss', [$quiz,...array_values($question)]);
                } elseif ($action === 'edit_question') {
                    $qid = bl_quiz_id($post['question_id'] ?? null);
                    if (!in_array($qid, array_map('intval', array_column($questions, 'id')), true)) {
                        throw new DomainException('Question is no longer in this quiz.');
                    }
                    $question = bl_quiz_question_input($post);
                    bl_quiz_write($db, 'UPDATE quiz_questions SET prompt=?,option_a=?,option_b=?,option_c=?,option_d=?,correct_option=? WHERE id=? AND quiz_id=?', 'ssssssii', [...array_values($question),$qid,$quiz]);
                } elseif($action==='add'){
                    if(count($questions)>=30)throw new DomainException('Quiz question limit reached.');
                    $bank=bl_quiz_id($post['bank_id']??null);
                    $b=bl_quiz_rows($db,'SELECT id,prompt,option_a,option_b,option_c,option_d,correct_option FROM quiz_bank_questions WHERE id=? AND course_id=?','ii',[$bank,$course]);
                    if(!$b)throw new DomainException('Bank question unavailable.');foreach($questions as $row)if((int)$row['bank_id']===$bank)throw new DomainException('Question already added.');$r=$b[0];
                    bl_quiz_write($db,'INSERT INTO quiz_questions(quiz_id,bank_id,prompt,option_a,option_b,option_c,option_d,correct_option) VALUES(?,?,?,?,?,?,?,?)','iissssss',[$quiz,$bank,$r['prompt'],$r['option_a'],$r['option_b'],$r['option_c'],$r['option_d'],$r['correct_option']]);
                }elseif($action==='remove'){
                    $qid=bl_quiz_id($post['question_id']??null);bl_quiz_write($db,'DELETE FROM quiz_questions WHERE id=? AND quiz_id=?','ii',[$qid,$quiz]);
                }elseif($action==='publish'){
                    if ($q['closed']) throw new DomainException('Set a future deadline or clear it before publishing.');
                    if(!$questions||($post['confirm_publish']??null)!=='1')throw new DomainException('Add questions and confirm publication.');
                    bl_quiz_write($db,'UPDATE quizzes SET published_at=NOW() WHERE id=? AND course_id=? AND published_at IS NULL','ii',[$quiz,$course]);
                    bl_notice_course($db,$course,'quiz',$quiz,'quiz:published:'.$quiz);
                }else throw new DomainException('Unknown quiz action.');
                bl_content_write($db,'UPDATE quizzes SET updated_at=CURRENT_TIMESTAMP WHERE id=? AND course_id=?','ii',[$quiz,$course]);
                bl_content_revision($db,$course,$uid,'quiz',$quiz,$action);
            }elseif($action==='start' || $action==='submit'){
                if ($action==='submit' && ($post['confirm_submit']??null)!=='1')throw new DomainException('Confirm your submission.');
                if(bl_quiz_rows($db,'SELECT id FROM quiz_attempts WHERE quiz_id=? AND user_id=?','ii',[$quiz,$uid]))throw new DomainException('You have already submitted this quiz.');
                if ($q['closed']) throw new DomainException('The quiz deadline has passed.');
                if ($action==='start') {
                    bl_quiz_start($db,$quiz,$uid,$q['duration_minutes']);
                } else {
                    $timing=bl_quiz_timing($db,$quiz,$uid);
                    if ($q['duration_minutes']!==null && $timing['expires_at']===null) {
                        throw new DomainException('Start the timed quiz before submitting.');
                    }
                    if ($timing['seconds_left']!==null && $timing['seconds_left']<=0) {
                        throw new DomainException('Time is up. The quiz can no longer accept answers.');
                    }
                    $answers=bl_quiz_answers(bl_quiz_rows($db,bl_quiz_student_questions_sql(),'i',[$quiz]),$post['answers']??null);
                    $attempt=bl_quiz_write($db,'INSERT INTO quiz_attempts(quiz_id,user_id) VALUES(?,?)','ii',[$quiz,$uid]);
                    foreach($answers as $id=>$answer)bl_quiz_write($db,'INSERT INTO quiz_answers(attempt_id,question_id,selected_option) VALUES(?,?,?)','iis',[$attempt,$id,$answer]);
                }
            }else throw new DomainException('Unknown quiz action.');
        }
        $db->commit();return $quiz;
    }catch(Throwable $e){$db->rollback();throw $e;}
}

function bl_quiz_schedule(mysqli $db, int $course, int $teacher, array $quiz, array $post): void
{
    $id=(int)$quiz['id'];
    $deadline=bl_activity_deadline($post['deadline']??'');
    $duration=$quiz['published_at']===null
        ? bl_activity_minutes($post['duration_minutes']??'') : $quiz['duration_minutes'];
    if ($deadline===$quiz['deadline'] && $duration===$quiz['duration_minutes']) return;
    bl_quiz_write($db,'UPDATE quizzes SET deadline=?,duration_minutes=? WHERE id=? AND course_id=?',
        'siii',[$deadline,$duration,$id,$course]);
    bl_content_revision($db,$course,$teacher,'quiz',$id,'schedule');
    if ($quiz['published_at']!==null && $deadline!==$quiz['deadline']) {
        bl_notice_deadline_change($db,$course,'quiz',$id);
    }
}

function bl_quiz_start(mysqli $db, int $quiz, int $student, ?int $minutes): void
{
    if ($minutes===null) throw new DomainException('This quiz does not need a timer.');
    // The unique key preserves the original end time when Start is retried.
    $db->execute_query(
        'INSERT INTO quiz_timed_starts (quiz_id,user_id,expires_at) VALUES (?,?,TIMESTAMPADD(MINUTE,?,NOW()))
         ON DUPLICATE KEY UPDATE expires_at=quiz_timed_starts.expires_at',
        [$quiz,$student,$minutes]
    );
}

function bl_quiz_timing(mysqli $db, int $quiz, int $student): array
{
    return $db->execute_query(
        'SELECT s.expires_at,
                TIMESTAMPDIFF(SECOND,NOW(),COALESCE(LEAST(q.deadline,s.expires_at),q.deadline,s.expires_at)) AS seconds_left
         FROM quizzes q LEFT JOIN quiz_timed_starts s ON s.quiz_id=q.id AND s.user_id=?
         WHERE q.id=?',
        [$student,$quiz]
    )->fetch_assoc();
}
