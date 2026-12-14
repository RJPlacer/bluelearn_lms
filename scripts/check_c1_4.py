#!/usr/bin/env python3
import argparse, pathlib, subprocess, json
p=argparse.ArgumentParser();p.add_argument('--php',default='php');a=p.parse_args();root=pathlib.Path(__file__).resolve().parents[1]
helper=root/'src/app/Learning/QuizScoring.php';view=root/'src/app/Views/Quizzes.php';controller=root/'src/app/Learning/QuizController.php'
def php(code,*args):return subprocess.check_output([a.php,'-r',code,*map(str,args)],text=True)
code=r"""require $argv[1];$q=[['id'=>1,'correct_option'=>'A'],['id'=>2,'correct_option'=>'B'],['id'=>3,'correct_option'=>'C']];$a=[['question_id'=>1,'selected_option'=>'A'],['question_id'=>2,'selected_option'=>'D'],['question_id'=>3,'selected_option'=>'C']];$z=$a;foreach($z as &$r)$r['selected_option']='D';unset($r);$dup=$a;$dup[2]=$dup[0];$foreign=$a;$foreign[2]['question_id']=4;$bad=$a;$bad[2]['selected_option']='c';$badkey=$q;$badkey[0]['correct_option']='x';$full=$a;$full[1]['selected_option']='B';echo json_encode([bl_quiz_score($q,$a),bl_quiz_score($q,$z),bl_quiz_score($q,$full),bl_quiz_score($q,[]),bl_quiz_score($q,$dup),bl_quiz_score($q,$foreign),bl_quiz_score($q,$bad),bl_quiz_score($badkey,$a),bl_quiz_score([],[])]);"""
assert json.loads(php(code,helper))==[{'points':2,'total':3,'percent':67},{'points':0,'total':3,'percent':0},{'points':3,'total':3,'percent':100},None,None,None,None,None,None]
fixture=r"""function bl_auth_csrf(){return 'token';}function bl_course_notice_html(){}$quizRole=$argv[2];$teacher=$quizRole==='teacher';$me=['role'=>$quizRole,'username'=>'student'];$route=$teacher?'teacher_quizzes.php':'student_quizzes.php';$course=1;$quiz=2;$courseRow=['course_name'=>'Demo'];$selected=['title'=>'Quiz','published_at'=>'2026-01-01'];$quizzes=$bank=[];$questions=[['id'=>1,'bank_id'=>3,'prompt'=>'Q','option_a'=>'First','option_b'=>'Second','option_c'=>'Third','option_d'=>'Fourth','correct_option'=>'SECRET-KEY']];$attempt=$argv[3]==='open'?null:['submitted_at'=>'2026-01-01'];$submittedCount=2;$quizScore=$argv[3]==='invalid'?null:['points'=>0,'total'=>3,'percent'=>0];$scoreRows=[['username'=>'<script>bad</script>','submitted_at'=>'2026-01-01','score'=>['points'=>2,'total'=>3,'percent'=>67]],['username'=>'other','submitted_at'=>'2026-01-01','score'=>null]];$scorePage=2;$scoreMore=true;require $argv[1];"""
for state in ['open','submitted','invalid']:
    s=php(fixture,view,'student',state);assert 'SECRET-KEY' not in s and 'Submitted results' not in s and '&lt;script&gt;bad' not in s
    if state=='open':assert 'name="answers[1]"' in s
    elif state=='submitted':assert '0 / 3' in s and '0%' in s and 'name="answers[1]"' not in s
    else:assert 'Score unavailable' in s and 'name="answers[1]"' not in s
s=php(fixture,view,'teacher','submitted');assert 'Submitted results' in s and '67%' in s and 'Review required' in s and '&lt;script&gt;bad&lt;/script&gt;' in s and 'score_page=3' in s
h=helper.read_text();c=controller.read_text();assert "bl_quiz_access($db,'student',$uid,$course)" in h and "bl_quiz_access($db,'teacher',$uid,$course)" in h and 'WHERE id=? AND quiz_id=? AND user_id=?' in h and 'WHERE a.quiz_id=? AND b.attempt_id IN' in h and 'bl_session_guard($conn,$quizRole)' in c and 'bl_course_post();' in c
assert not any(x in h.upper() for x in ['INSERT INTO','UPDATE QUIZ','DELETE FROM'])
print('PASS: nine score cases, four rendering cases, no answer-key disclosure, read-only and access-control contracts')
