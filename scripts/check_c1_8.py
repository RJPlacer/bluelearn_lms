#!/usr/bin/env python3
"""Offline SQL fixtures and rendering contracts; not a substitute for MySQL acceptance."""
import argparse, json, sqlite3, subprocess
from pathlib import Path
p=argparse.ArgumentParser();p.add_argument('--php',default='php');a=p.parse_args();root=Path(__file__).resolve().parents[1]
for rel in ['src/app/Learning/Modules.php','src/app/Learning/ModulesController.php','src/app/Views/CourseModules.php','src/app/Views/LearningNavigation.php','src/pages/student_modules.php','src/pages/teacher_modules.php']:
    subprocess.run([a.php,'-l',str(root/rel)],check=True)
helper=str(root/'src/app/Learning/Modules.php')
code='''require $argv[1];$r=[];foreach(['student','teacher'] as $role){$uid=$role==='student'?1:10;$r[$role]=[bl_modules_courses_sql($role),bl_modules_list_sql($role),bl_modules_items_sql($role),bl_modules_candidates_sql($role),bl_modules_item_args($role,1,$uid)];}echo json_encode($r);'''
queries=json.loads(subprocess.check_output([a.php,'-r',code,helper],text=True))
db=sqlite3.connect(':memory:');db.row_factory=sqlite3.Row
db.executescript('''CREATE TABLE courses(id,course_name,teacher_id); CREATE TABLE enrolled_course(course_id,user_id);
CREATE TABLE course_modules(id,course_id,title,position,published); CREATE TABLE course_module_items(id,module_id,lesson_id,task_id,quiz_id,position);
CREATE TABLE lessons(id,course_id,title,deadline); CREATE TABLE tasks(id,course_id,task_name,task_deadline,status); CREATE TABLE quizzes(id,course_id,title,published_at);
CREATE TABLE lesson_completion(lesson_id,user_id);CREATE TABLE task_submissions(task_id,user_id);CREATE TABLE quiz_attempts(quiz_id,user_id);
INSERT INTO courses VALUES(1,'Math',10),(2,'Science',20); INSERT INTO enrolled_course VALUES(1,1),(1,1),(2,2);
INSERT INTO course_modules VALUES(1,1,'Published',10,1),(2,1,'Draft',20,0),(3,2,'Foreign',10,1);
INSERT INTO lessons VALUES(1,1,'Lesson A',NULL),(2,1,'Draft module lesson',NULL),(3,2,'Foreign lesson',NULL),(4,1,'Unassigned',NULL);
INSERT INTO tasks VALUES(1,1,'Task A',NULL,'locked'),(2,1,'Task B',NULL,'unlocked'),(3,2,'Foreign task',NULL,'unlocked');
INSERT INTO quizzes VALUES(1,1,'Quiz A','2026-01-01'),(2,1,'Draft quiz',NULL),(3,2,'Foreign quiz','2026-01-01'),(4,1,'Unassigned quiz','2026-01-01');
INSERT INTO course_module_items VALUES(1,1,1,NULL,NULL,20),(2,1,NULL,1,NULL,10),(3,1,NULL,NULL,1,30),(4,2,2,NULL,NULL,1),(5,1,NULL,NULL,2,40),(6,3,3,NULL,NULL,1),(7,1,NULL,2,NULL,50),(8,1,NULL,NULL,3,60);
INSERT INTO lesson_completion VALUES(1,1),(2,2); INSERT INTO task_submissions VALUES(1,2),(2,1),(2,1); INSERT INTO quiz_attempts VALUES(1,1);''')
db.execute('ALTER TABLE lessons ADD COLUMN published INT DEFAULT 1')
db.execute('ALTER TABLE tasks ADD COLUMN published INT DEFAULT 1')
db.execute('ALTER TABLE quizzes ADD COLUMN content_position INT DEFAULT 0')

def rows(sql,args):return [dict(x) for x in db.execute(sql,args)]
for role,uid in [('student',1),('teacher',10)]:
    courses,modules,items,candidates,args=queries[role]
    assert [x['id'] for x in rows(courses,[uid,0])]==[1]
    assert [x['id'] for x in rows(modules,[1,uid])]==([1] if role=='student' else [1,2])
    assert not rows(modules,[2,uid])
    actual=rows(items,args)
    assert all(x['item_id']!=3 for x in actual)
    if role=='student':
        assert [x['id'] for x in actual]==[2,1,3,7],actual
        assert [x['completion'] for x in actual]==['Not submitted','Complete','Submitted','Review duplicate submissions']
    else:assert [x['id'] for x in actual]==[2,1,3,5,7,4],actual
    candidate=rows(candidates,[1,uid]*3+[0]);names={x['title'] for x in candidate}
    assert names==({'Draft module lesson','Unassigned','Unassigned quiz'} if role=='student' else {'Unassigned','Unassigned quiz'}),names
    assert not rows(candidates,[2,uid]*3+[0])
    foreign_args=[999,1,999,999,999,1,999,999,1,999] if role=='student' else [1,999]*3
    assert not rows(items,foreign_args)
# Invalid position/title and role; no PHP assertions relying on production assert settings.
code='''require $argv[1];foreach(['0','10000','-1','1.2',[],null] as $v){try{bl_modules_position($v);exit(1);}catch(DomainException $e){}}foreach(['',"a\\0b",str_repeat('x',151),[]] as $v){try{bl_modules_title($v);exit(2);}catch(DomainException $e){}}if(bl_modules_position('9999')!==9999||bl_modules_title(' A ')!=='A')exit(3);try{bl_modules_scope('admin');exit(4);}catch(InvalidArgumentException $e){}'''
subprocess.run([a.php,'-r',code,helper],check=True)
view=str(root/'src/app/Views/CourseModules.php')
code='''function bl_auth_csrf(){return 'test-token';}$moduleRole='student';$teacher=false;$route='student_modules.php';$me=['role'=>'student','username'=>'<script>x</script>'];$course=1;$selected=['course_name'=>'Math'];$modules=[['id'=>1,'title'=>'<script>module</script>','position'=>10,'published'=>1]];$items=[1=>[['id'=>1,'kind'=>'quiz','item_id'=>9,'title'=>'<img src=x>','due_at'=>null,'task_status'=>null,'completion'=>'Submitted']]];$candidates=[];$page=1;$more=false;$notice='';require $argv[1];'''
html=subprocess.check_output([a.php,'-r',code,view],text=True)
assert '<script>module</script>' not in html and '&lt;script&gt;module&lt;/script&gt;' in html and 'student_quizzes.php?course_id=1&amp;quiz_id=9' in html and '1 / 1 activities' in html and 'method="post"' not in html
teacher_code='''function bl_auth_csrf(){return 'test-token';}$moduleRole='teacher';$teacher=true;$route='teacher_modules.php';$me=['role'=>'teacher','username'=>'Test'];$course=1;$selected=['course_name'=>'Math'];$modules=[['id'=>1,'title'=>'Module','position'=>10,'published'=>0]];$items=[1=>[['id'=>1,'position'=>10,'kind'=>'task','item_id'=>9,'title'=>'<img src=x>','due_at'=>null,'task_status'=>'locked','completion'=>null]]];$candidates=[['kind'=>'quiz','item_id'=>12,'title'=>'Quiz']];$page=1;$more=false;$notice='';require $argv[1];'''
teacher_html=subprocess.check_output([a.php,'-r',teacher_code,view],text=True)
assert 'value="test-token"' in teacher_html and 'value="quiz:12"' in teacher_html and 'value="visibility"' in teacher_html and 'value="reorder"' in teacher_html and 'value="remove"' in teacher_html and '&lt;img src=x&gt;' in teacher_html
migration=(root/'config/database/migrations/009_c1_8_course_modules.sql').read_text(encoding='utf-8');schema=(root/'config/database/schema.sql').read_text(encoding='utf-8');assert migration.strip() in schema
controller=(root/'src/app/Learning/ModulesController.php').read_text(encoding='utf-8');assert 'bl_session_guard($conn,$moduleRole)' in controller and 'bl_course_post()' in controller and 'bl_course_owner($conn,$course,$uid)' in controller
print('PASS: scoped ordered modules, draft visibility, quiz filtering, progress isolation, unassigned content, input checks, rendering and migration contract')
