#!/usr/bin/env python3
"""Offline C2.1 content tests; optional live tests run only against newly created disposable schema."""
import argparse, json, os, re, sqlite3, subprocess, uuid, socket, tempfile, time
from http.cookiejar import CookieJar
from urllib.parse import urlencode
from urllib.request import build_opener, HTTPCookieProcessor, ProxyHandler
from urllib.error import HTTPError
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]
p=argparse.ArgumentParser(description=__doc__)
p.add_argument('--php',default='php')
p.add_argument('--mysql',help='MySQL CLI executable; enables disposable database tests')
p.add_argument('--port',type=int,default=3306)
p.add_argument('--db-user',default='root')
p.add_argument('--http',action='store_true',help='Also exercise authenticated HTTP entry points on the disposable DB')
a=p.parse_args()
if a.http and not a.mysql:p.error('--http requires --mysql')
def php(code):
    return subprocess.check_output([a.php,'-r',code],cwd=ROOT,text=True)
q=json.loads(php("""require 'src/app/Learning/Content.php';require 'src/app/Learning/Planner.php';require 'src/app/Learning/Progress.php';require 'src/app/Learning/Calendar.php';require 'src/app/Learning/Resources.php';require 'src/app/Learning/Notifications.php';require_once 'src/app/Learning/Modules.php';require 'src/app/Learning/Quizzes.php';
$r=['list'=>bl_content_list_sql('all','all','position'),'draft'=>bl_content_list_sql('all','draft','title'),'planner'=>bl_planner_sql(),'progress'=>bl_progress_lessons_sql(),'counts'=>bl_progress_courses_sql(),'calendar'=>bl_calendar_sql('student','all',false),'resources'=>bl_resources_sql('student','all'),'teacher_resources'=>bl_resources_sql('teacher','all'),'items'=>bl_modules_items_sql('student'),'candidates'=>bl_modules_candidates_sql('student'),'quiz'=>bl_quiz_student_list_sql()];echo json_encode($r);"""))
db=sqlite3.connect(':memory:');db.row_factory=sqlite3.Row
db.create_function('NOW',0,lambda:'2026-12-14 12:00:00')
db.executescript("""
CREATE TABLE courses(id,course_name,teacher_id,archived_at);
CREATE TABLE enrolled_course(course_id,user_id);
CREATE TABLE lessons(id,course_id,title,deadline,created_at,file_path,published,content_position,updated_at);
CREATE TABLE tasks(id,course_id,task_name,task_deadline,status,created_at,file_path,published,content_position,updated_at);
CREATE TABLE quizzes(id,course_id,title,published_at,content_position,updated_at);
CREATE TABLE course_modules(id,course_id,title,position,published,updated_at);
CREATE TABLE course_module_items(id,module_id,lesson_id,task_id,quiz_id,position);
CREATE TABLE lesson_completion(lesson_id,user_id,completed_at);
CREATE TABLE task_submissions(id,task_id,user_id);
CREATE TABLE quiz_attempts(quiz_id,user_id,submitted_at);
CREATE TABLE assignment_feedback(submission_id,created_at);
INSERT INTO courses VALUES(1,'Mine',10,NULL),(2,'Other',20,NULL);
INSERT INTO enrolled_course VALUES(1,1),(1,1),(2,2);
INSERT INTO lessons VALUES(1,1,'Public lesson','2026-12-15','2026-12-01','file',1,2,'2026-12-01'),(2,1,'Draft lesson','2026-12-15','2026-12-01','file',0,1,'2026-12-01'),(3,2,'Foreign lesson','2026-12-15','2026-12-01','file',1,1,'2026-12-01');
INSERT INTO tasks VALUES(1,1,'Public task','2026-12-15','unlocked','2026-12-01','file',1,3,'2026-12-01'),(2,1,'Draft task','2026-12-15','unlocked','2026-12-01','file',0,2,'2026-12-01');
INSERT INTO quizzes VALUES(1,1,'Public quiz','2026-12-13',4,'2026-12-13'),(2,1,'Draft quiz',NULL,4,'2026-12-13');
ALTER TABLE lessons ADD COLUMN duration_minutes INT;
ALTER TABLE tasks ADD COLUMN duration_minutes INT;
ALTER TABLE quizzes ADD COLUMN deadline TEXT;
ALTER TABLE quizzes ADD COLUMN duration_minutes INT;
CREATE TABLE quiz_timed_starts(quiz_id,user_id,expires_at);
INSERT INTO course_modules VALUES(1,1,'Public module',1,1,'2026-12-01'),(2,1,'Draft module',2,0,'2026-12-01');
INSERT INTO course_module_items VALUES(1,1,1,NULL,NULL,1),(2,1,2,NULL,NULL,2),(3,1,NULL,2,NULL,3),(4,1,NULL,NULL,2,4);
""")
def rows(key,args):return [dict(x) for x in db.execute(q[key],args)]
def titles(key,args):return {r['title'] for r in rows(key,args)}
all_args=[1,10]*4+['%',0]
assert len(rows('list',all_args))==8
assert not rows('list',[1,20]*4+['%',0])
assert titles('draft',all_args)=={'Draft lesson','Draft task','Draft quiz','Draft module'}
assert titles('list',[1,10]*4+['%lesson%',0])=={'Public lesson','Draft lesson'}
assert not rows('list',[1,10]*4+['%!%%',0])
assert titles('planner',[1]*6+['all','all','all',0])=={'Public lesson','Public task','Public quiz'}
assert titles('progress',[1,1,1,0])=={'Public lesson'}
assert rows('counts',[1,1,0])[0]['lesson_count']==1
assert titles('calendar',[1,'2026-12-01','2027-01-01']*3+[0])=={'Public lesson','Public task'}
assert titles('resources',[1,1,'%','%',0])=={'Public lesson','Public task'}
assert titles('teacher_resources',[10,10,'%','%',0])=={'Public lesson','Public task','Draft lesson','Draft task'}
assert titles('items',[1,1,1,1,1,1,1,1,1,1])=={'Public lesson'}
assert titles('candidates',[1,1]*3+[0])=={'Public task','Public quiz'}
assert titles('quiz',[1,1,1])=={'Public quiz'}
db.execute("UPDATE courses SET archived_at='2026-12-14' WHERE id=1")
assert titles('resources',[1,1,'%','%',0])=={'Public lesson','Public task'}
assert 'AND published=1' in (ROOT/'src/pages/task_security.php').read_text()
assert "['published']!==1" in (ROOT/'src/pages/attachment_security.php').read_text()
assert 't.published=1' in (ROOT/'src/pages/backend_review.php').read_text()
assert 'l.published=1' in (ROOT/'src/pages/student_progress.php').read_text()
assert 'bl_course_post();' in (ROOT/'src/pages/teacher_content.php').read_text()
assert php("require 'src/app/Learning/Content.php';echo json_encode(bl_content_snapshot(['title'=>'<test>','file_path'=>'private/x','correct_option'=>'D']));")=='{"title":"<test>","has_attachment":true}'
php("require 'src/app/Learning/Content.php';foreach([-1,10000,[], 'x'] as $v){try{bl_content_position($v);exit(1);}catch(DomainException $e){}}")
print('PASS: scoped content search, filters, draft exclusion, student planner/progress/calendar/library/modules/quiz visibility, archive behavior, and revision redaction')
def check_http(env):
    # Bind a temporary PHP development server to loopback only. This is not an Apache access-rule test.
    with socket.socket() as sock:
        sock.bind(("127.0.0.1",0))
        port=sock.getsockname()[1]
    env=env.copy()
    env.update(BLUELEARN_DB_HOST="127.0.0.1",BLUELEARN_DB_PORT=env["BL_C21_PORT"],
               BLUELEARN_DB_NAME=env["BL_C21_DB"],BLUELEARN_DB_USER=env["BL_C21_USER"],
               BLUELEARN_DB_PASSWORD=env.get("MYSQL_PWD",""))
    with tempfile.TemporaryDirectory(prefix="bl-c21-http-") as temp:
        with open(Path(temp)/"server.log","w+",encoding="utf-8") as log:
            srv=subprocess.Popen([a.php,"-d","session.save_path="+temp,"-S",f"127.0.0.1:{port}","-t",str(ROOT)],cwd=ROOT,env=env,stdout=log,stderr=log)
            base=f"http://127.0.0.1:{port}/src/pages/"
            def browser():return build_opener(ProxyHandler({}),HTTPCookieProcessor(CookieJar()))
            def fetch(op,route,data=None):
                try:
                    with op.open(base+route,data=urlencode(data).encode() if data is not None else None,timeout=5) as res:
                        return res.status,res.read().decode("utf-8",errors="replace"),res.url
                except HTTPError as e:return e.code,e.read().decode("utf-8",errors="replace"),e.url
            def csrf(html):
                match=re.search(r'name="csrf_token" value="([a-f0-9]{64})"',html)
                assert match,"No CSRF token in form"
                return match.group(1)
            def login(user,role):
                op=browser();status,html,_=fetch(op,"teacher_login.php" if role=="teacher" else "login.php")
                assert status==200
                status,_,url=fetch(op,"checkAccount.php",{"csrf_token":csrf(html),"portal":role,"username":user,"password":"C21FixtureOnly123"})
                assert status==200 and url.endswith("teacher_home.php" if role=="teacher" else "home.php"),(status,url)
                return op
            try:
                for _ in range(30):
                    try:fetch(browser(),"login.php");break
                    except OSError:time.sleep(.2)
                owner=login("teacher","teacher");other=login("other","teacher");student=login("student","student")
                endpoint="teacher_content.php?course_id=1"
                status,html,_=fetch(owner,endpoint)
                assert status==200 and "Course materials" in html and "Assignment fixture" in html
                assert fetch(other,endpoint)[0]==403
                assert fetch(student,endpoint)[0]==403
                assert fetch(owner,endpoint+"&preview_kind=lesson&preview=3")[0]==403
                assert fetch(owner,endpoint,{"action":"archive","confirm":"1"})[0]==403
                status,html,_=fetch(owner,endpoint+"&state=draft")
                assert status==200 and "Assignment fixture (copy)" in html
                assert "Published lesson" not in html
                status,html,_=fetch(student,"student_tasks.php?course_id=1")
                assert status==200 and "Assignment fixture" in html and "Assignment fixture (copy)" not in html
                status,html,_=fetch(student,"student_view_score.php")
                assert status==200 and "Assignment fixture (copy)" not in html
                status,html,_=fetch(owner,endpoint)
                status,html,_=fetch(owner,endpoint,{"csrf_token":csrf(html),"action":"archive","confirm":"1"})
                assert status==200 and "Archived · new enrollment" in html
                status,html,_=fetch(owner,endpoint,{"csrf_token":csrf(html),"action":"restore","confirm":"1"})
                assert status==200 and "Active course" in html
                status,html,_=fetch(owner,endpoint+"&history=1")
                assert status==200 and "Revision history" in html and "metadata" in html
                print("PASS: authenticated HTTP workspace, other-role/teacher isolation, invalid CSRF rejection, draft search, student course/grade exclusion, revision history")
                quizzes = "teacher_quizzes.php?course_id=1"
                status, html, _ = fetch(owner, quizzes)
                assert status == 200 and "Create a quiz" in html
                status, html, draft_url = fetch(owner, quizzes, {
                    "csrf_token": csrf(html), "action": "create", "title": "HTTP quiz draft",
                })
                assert status == 200 and "Add a question" in html and "HTTP quiz draft" in html
                draft = draft_url.removeprefix(base)
                assert fetch(other, draft)[0] == 403
                form = {"csrf_token": csrf(html), "action": "add_question", "prompt": "Review this prompt",
                        "option_a": "One", "option_b": "One", "option_c": "Three", "option_d": "Four",
                        "correct_option": "A"}
                status, html, _ = fetch(owner, draft, form)
                assert status == 422 and "four different" in html and "Review this prompt" in html
                form["option_b"] = "Two"
                status, html, _ = fetch(owner, draft, form)
                assert status == 200 and "Question added." in html and "1 / 30 questions" in html
                assert fetch(student, draft.replace("teacher_", "student_"))[0] == 403
                status, html, _ = fetch(owner, draft, {
                    "csrf_token": csrf(html), "action": "publish", "confirm_publish": "1",
                })
                assert status == 200 and "Quiz published." in html and "Submitted results" in html
                status, html, _ = fetch(student, draft.replace("teacher_", "student_"))
                assert status == 200 and "Review this prompt" in html and 'name="correct_option"' not in html
                print("PASS: teacher quiz creation, validation with input preserved, publishing, and student quiz access")
            finally:
                srv.terminate()
                try:srv.wait(timeout=5)
                except subprocess.TimeoutExpired:srv.kill();srv.wait()
                if srv.returncode not in (0,-15,1):print("PHP development server stopped:",srv.returncode)
if a.mysql:
    if not 1<=a.port<=65535:raise SystemExit('Invalid port')
    name='bluelearn_c21_'+uuid.uuid4().hex
    env=os.environ.copy()
    env['MYSQL_PWD']=env.get('BLUELEARN_CI_DB_PASSWORD','')
    args=[a.mysql,'--no-defaults','--protocol=tcp','--host=127.0.0.1',f'--port={a.port}',f'--user={a.db_user}','--default-character-set=utf8mb4']
    def mysql(sql,db_name=None):subprocess.run(args+([db_name] if db_name else []),input=sql.encode('utf-8'),env=env,check=True)
    created=False
    try:
        mysql(f'CREATE DATABASE `{name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci')
        created=True
        mysql((ROOT/'config/database/schema.sql').read_text(encoding='utf-8'),name)
        mysql("ALTER TABLE quiz_questions MODIFY COLUMN bank_id INT NOT NULL", name)
        quiz_migration = (ROOT/'config/database/migrations/013_quiz_draft_questions.sql').read_text(encoding='utf-8')
        mysql(quiz_migration, name)
        mysql(quiz_migration, name)
        env.update(BL_C21_DB=name,BL_C21_PORT=str(a.port),BL_C21_USER=a.db_user)
        subprocess.run([a.php,'tests/c2_1_database.php'],cwd=ROOT,env=env,check=True)
        if a.http:check_http(env)
    finally:
        if created:mysql(f'DROP DATABASE `{name}`')
else:
    print('SKIP: MySQL transactions (run with --mysql pointing to a disposable loopback test server).')
