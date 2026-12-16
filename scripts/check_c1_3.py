import argparse, sqlite3, subprocess
from pathlib import Path
p=argparse.ArgumentParser();p.add_argument('--php',default='php');a=p.parse_args();root=Path(__file__).resolve().parents[1]
helper=root/'src/app/Learning/Quizzes.php'; view=root/'src/app/Views/Quizzes.php'
def php(code,*args):return subprocess.check_output([a.php,'-r',code,*map(str,args)],text=True)
assert php('require $argv[1]; echo json_encode(bl_quiz_answers([["id"=>3],["id"=>8]],[3=>"A",8=>"D"]));',helper)=='{"3":"A","8":"D"}'
assert php('require $argv[1]; $cases=[[3=>"X"],[4=>"A"],[3=>["A"]],[],[3=>"A",4=>"B"]]; foreach($cases as $r){try{bl_quiz_answers([["id"=>3]],$r);exit(1);}catch(DomainException $e){echo "1";}}',helper)=='11111'
assert php('require $argv[1]; try{bl_quiz_text(" ",10);exit(1);}catch(DomainException $e){echo "1";}try{bl_quiz_text("abc",2);exit(1);}catch(DomainException $e){echo "1";}',helper)=='11'
db=sqlite3.connect(':memory:');db.executescript('''CREATE TABLE quizzes(id INT,course_id INT,title TEXT,published_at TEXT);CREATE TABLE enrolled_course(course_id INT,user_id INT);CREATE TABLE quiz_attempts(quiz_id INT,user_id INT,submitted_at TEXT,UNIQUE(quiz_id,user_id));CREATE TABLE quiz_questions(id INT,quiz_id INT,prompt TEXT,option_a TEXT,option_b TEXT,option_c TEXT,option_d TEXT,correct_option TEXT);INSERT INTO quizzes VALUES(1,1,'Published','2026-01-01'),(2,1,'Draft',NULL),(3,2,'Other','2026-01-01');INSERT INTO enrolled_course VALUES(1,10),(1,10),(2,11);INSERT INTO quiz_attempts VALUES(1,11,'other');INSERT INTO quiz_questions VALUES(1,1,'Q','a','b','c','d','D');''')
db.execute('ALTER TABLE quizzes ADD COLUMN content_position INT DEFAULT 0')
db.execute('ALTER TABLE quizzes ADD COLUMN deadline TEXT')
db.execute('ALTER TABLE quizzes ADD COLUMN duration_minutes INT')
assert php("require $argv[1]; echo bl_activity_deadline('2028-02-29T16:30').'/'.bl_activity_minutes('45');",helper)=='2028-02-29 16:30:00/45'
assert php('require $argv[1];try{bl_activity_deadline("2026-02-29T10:00");exit(1);}catch(DomainException $e){} try{bl_activity_minutes("1441");exit(2);}catch(DomainException $e){echo "OK";}',helper)=='OK'

sql=php('require $argv[1];echo bl_quiz_student_list_sql();',helper);assert db.execute(sql,(10,1,10)).fetchall()==[(1,'Published','2026-01-01',None,None,None,None)];assert not db.execute(sql,(10,2,10)).fetchall()
q=php('require $argv[1];echo bl_quiz_student_questions_sql();',helper);assert db.execute(q,(1,)).fetchall()==[(1,'Q','a','b','c','d')]
db.execute("INSERT INTO quiz_attempts VALUES(1,10,'mine')");assert db.execute(sql,(10,1,10)).fetchall()[0][-1]=='mine'
try:db.execute("INSERT INTO quiz_attempts VALUES(1,10,'again')");raise AssertionError('Duplicate attempt')
except sqlite3.IntegrityError:pass
fixture='''function bl_auth_csrf(){return 'test-token';} function bl_course_notice_html(){} $quizRole=$argv[2];$teacher=$quizRole==='teacher';$me=['role'=>$quizRole,'username'=>'<script>bad</script>'];$route=$teacher?'teacher_quizzes.php':'student_quizzes.php';$course=1;$quiz=2;$courseRow=['course_name'=>'Demo'];$selected=['title'=>'Quiz','published_at'=>$teacher?null:'2026-01-01'];$quizzes=[];$bank=[];$questions=[['id'=>1,'bank_id'=>3,'prompt'=>'<script>test</script>','option_a'=>'First','option_b'=>'Second','option_c'=>'Third','option_d'=>'Fourth','correct_option'=>$teacher?'B':'SECRET-KEY']];$attempt=$argv[3]==='submitted'?['submitted_at'=>'2026-01-01']:null;$submittedCount=0;require $argv[1];'''
student=php(fixture,view,'student','open');assert 'SECRET-KEY' not in student and 'name="correct_option"' not in student and 'name="answers[1]"' in student and '&lt;script&gt;test&lt;/script&gt;' in student and 'test-token' in student
submitted=php(fixture,view,'student','submitted');assert 'name="answers[1]"' not in submitted and 'Submitted on' in submitted
teacher=php(fixture,view,'teacher','open');assert 'name="confirm_publish"' in teacher and 'name="correct_option" value="B" required checked' in teacher
assert 'value="add_question"' in teacher and 'value="edit_question"' in teacher
controller=(root/'src/app/Learning/QuizController.php').read_text();code=helper.read_text();migration=(root/'config/database/migrations/007_c1_3_quizzes.sql').read_text();assert 'bl_session_guard($conn,$quizRole)' in controller and 'bl_course_post();' in controller and 'bl_quiz_access($db,$role,$uid,$course,true)' in code and 'UNIQUE KEY bl_qa_unique (quiz_id,user_id)' in migration and 'FOR UPDATE' in code and 'Require all denied' in (root/'src/app/.htaccess').read_text()
print('PASS: answer validation, text validation, student query isolation, draft exclusion, duplicate attempt fixture, answer-key exclusion, escaped rendering, submitted/teacher rendering, and static security contracts')
