<?php
// C1.4: derive scores from immutable published questions and recorded answers.
// No writes to attempts, assignments, or final grades. No answer key in student output.
function bl_quiz_score(array $questions,array $answers): ?array {
    $total=count($questions);
    if($total<1 || $total>30 || count($answers)!==$total)return null;
    $key=[];
    foreach($questions as $q){
        $id=(int)($q['id']??0);$correct=$q['correct_option']??null;
        if($id<1 || isset($key[$id]) || !in_array($correct,['A','B','C','D'],true))return null;
        $key[$id]=$correct;
    }
    $seen=[];$points=0;
    foreach($answers as $a){
        $id=(int)($a['question_id']??0);$choice=$a['selected_option']??null;
        if(!isset($key[$id]) || isset($seen[$id]) || !in_array($choice,['A','B','C','D'],true))return null;
        $seen[$id]=true;if($key[$id]===$choice)$points++;
    }
    return ['points'=>$points,'total'=>$total,'percent'=>(int)round(100*$points/$total)];
}
function bl_quiz_score_keys(mysqli $db,int $quiz): array {
    return bl_quiz_rows($db,'SELECT id,correct_option FROM quiz_questions WHERE quiz_id=? ORDER BY id LIMIT 31','i',[$quiz]);
}
function bl_quiz_score_student(mysqli $db,int $course,int $quiz,int $uid,int $attempt): ?array {
    bl_quiz_access($db,'student',$uid,$course);bl_quiz_context($db,$course,$quiz,true);
    $rows=bl_quiz_rows($db,'SELECT id FROM quiz_attempts WHERE id=? AND quiz_id=? AND user_id=?','iii',[$attempt,$quiz,$uid]);
    if(!$rows)throw new DomainException('Attempt unavailable.');
    $answers=bl_quiz_rows($db,'SELECT question_id,selected_option FROM quiz_answers WHERE attempt_id=? ORDER BY question_id LIMIT 31','i',[$attempt]);
    return bl_quiz_score(bl_quiz_score_keys($db,$quiz),$answers);
}
function bl_quiz_score_teacher(mysqli $db,int $course,int $quiz,int $uid,int $page): array {
    bl_quiz_access($db,'teacher',$uid,$course);bl_quiz_context($db,$course,$quiz,true);
    $page=max(1,min(10000,$page));$offset=($page-1)*30;
    // Include historical attempts for this owned quiz; not other courses or quizzes.
    $attempts=bl_quiz_rows($db,"SELECT a.id,a.submitted_at,u.username FROM quiz_attempts a JOIN users u ON u.id=a.user_id WHERE a.quiz_id=? AND u.role='student' ORDER BY a.id DESC LIMIT 31 OFFSET ?",'ii',[$quiz,$offset]);
    $more=count($attempts)>30;if($more)array_pop($attempts);
    if(!$attempts)return ['rows'=>[],'more'=>$more];
    $ids=array_map(fn($a)=>(int)$a['id'],$attempts);
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $answers=bl_quiz_rows($db,'SELECT b.attempt_id,b.question_id,b.selected_option FROM quiz_answers b JOIN quiz_attempts a ON a.id=b.attempt_id WHERE a.quiz_id=? AND b.attempt_id IN ('.$marks.') ORDER BY b.attempt_id,b.question_id','i'.str_repeat('i',count($ids)),[$quiz,...$ids]);
    $group=[];foreach($answers as $a){$id=(int)$a['attempt_id'];if(count($group[$id]??[])<31)$group[$id][]=$a;}
    $keys=bl_quiz_score_keys($db,$quiz);
    foreach($attempts as &$a){$a['score']=bl_quiz_score($keys,$group[(int)$a['id']]??[]);unset($a['id']);}unset($a);
    return ['rows'=>$attempts,'more'=>$more];
}
