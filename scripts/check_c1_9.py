#!/usr/bin/env python3
import argparse,json,sqlite3,subprocess
from pathlib import Path
p=argparse.ArgumentParser();p.add_argument('--php',default='php');a=p.parse_args();root=Path(__file__).resolve().parents[1]
for rel in ['src/app/Learning/Notifications.php','src/app/Learning/NotificationsController.php','src/app/Views/LearningNotifications.php','src/pages/student_notifications.php','src/pages/teacher_notifications.php']:
    subprocess.run([a.php,'-l',str(root/rel)],check=True)
helper=str(root/'src/app/Learning/Notifications.php')
code='''require $argv[1];$r=[];$bounds=bl_notifications_bounds('2026-12-14 12:00:00');foreach(['student','teacher'] as $role){$id=$role==='student'?1:10;foreach(['all','upcoming','past','updates'] as $f)$r[$role.'-'.$f]=bl_notifications_query($role,$id,$bounds,$f,1);$r[$role.'-count']=bl_notifications_query($role,$id,$bounds,'all',1,true);}$r['page2']=bl_notifications_query('student',1,$bounds,'upcoming',2);echo json_encode($r);'''
q=json.loads(subprocess.check_output([a.php,'-r',code,helper],text=True))
db=sqlite3.connect(':memory:');db.row_factory=sqlite3.Row;db.executescript('''CREATE TABLE courses(id,course_name,teacher_id);CREATE TABLE enrolled_course(course_id,user_id);CREATE TABLE lessons(id,course_id,title,deadline);CREATE TABLE tasks(id,course_id,task_name,task_deadline,status);CREATE TABLE quizzes(id,course_id,title,published_at);CREATE TABLE lesson_completion(lesson_id,user_id);CREATE TABLE task_submissions(id,task_id,user_id);CREATE TABLE quiz_attempts(quiz_id,user_id);CREATE TABLE assignment_feedback(submission_id,created_at);
INSERT INTO courses VALUES(1,'Math',10),(2,'Other',20);INSERT INTO enrolled_course VALUES(1,1),(1,1),(2,2);
INSERT INTO lessons VALUES(1,1,'Upcoming','2026-12-15 00:00:00'),(2,1,'Completed','2026-12-15 00:00:00'),(3,1,'Past','2026-12-10 00:00:00'),(4,1,'Outside','2026-12-23 00:00:00'),(5,2,'Foreign','2026-12-15 00:00:00'),(6,1,'No due',NULL),(7,1,'Boundary','2026-12-21 12:00:00');
INSERT INTO lesson_completion VALUES(2,1),(1,2);INSERT INTO tasks VALUES(1,1,'Submitted','2026-12-15 00:00:00','unlocked'),(2,1,'Locked','2026-12-16 00:00:00','locked'),(3,2,'Other task','2026-12-15 00:00:00','unlocked');
INSERT INTO task_submissions VALUES(1,1,1),(2,1,2),(3,3,1);INSERT INTO quizzes VALUES(1,1,'New quiz','2026-12-13 00:00:00'),(2,1,'Attempted','2026-12-12 00:00:00'),(3,1,'Draft',NULL),(4,2,'Foreign quiz','2026-12-13 00:00:00');INSERT INTO quiz_attempts VALUES(2,1),(1,2);
INSERT INTO assignment_feedback VALUES(1,'2026-12-11 00:00:00'),(1,'2026-12-13 00:00:00'),(2,'2026-12-13 00:00:00'),(3,'2026-12-13 00:00:00');''')
db.execute('ALTER TABLE lessons ADD COLUMN published INT DEFAULT 1')
db.execute('ALTER TABLE tasks ADD COLUMN published INT DEFAULT 1')
db.execute('ALTER TABLE quizzes ADD COLUMN content_position INT DEFAULT 0')
db.execute('ALTER TABLE courses ADD COLUMN archived_at TEXT DEFAULT NULL')

def run(k):
    r=q[k];assert len(r['args'])==len(r['types']);return [dict(x) for x in db.execute(r['sql'],r['args'])] if r['sql'] else []
s=run('student-all');assert len(s)==6,s
assert {r['title'] for r in s}=={'Upcoming','Past','Boundary','Locked','New quiz','Submitted'}
assert all(r['course_id']==1 for r in s)
assert [r['kind'] for r in run('student-updates')]==['feedback','quiz'] # same date, stable kind tie
assert len(run('student-upcoming'))==3 and len(run('student-past'))==1
assert len(run('teacher-all'))==6 and not run('teacher-updates')
assert not any(r['kind'] in ('quiz','feedback') for r in run('teacher-all'))
assert run('teacher-count')==[{'total':6}] and run('student-count')==[{'total':6}]
db.executemany('INSERT INTO lessons(id,course_id,title,deadline) VALUES(?,?,?,?)',[(i,1,'Extra','2026-12-20 00:00:00') for i in range(10,50)])
assert run('teacher-count')==[{'total':46}] and run('student-count')==[{'total':46}]
f=run('student-upcoming');g=run('page2');assert len(f)==31 and len(g)==13 and not {(x['kind'],x['item_id']) for x in f[:30]}&{(x['kind'],x['item_id']) for x in g}
code='''require $argv[1];if(bl_notifications_filter([])!=='all'||bl_notifications_bounds('2024-02-28 00:00:00')[2]!=='2024-03-06 00:00:00')exit(1);try{bl_notifications_bounds('2026-02-30 00:00:00');exit(2);}catch(RuntimeException $e){}'''
subprocess.run([a.php,'-r',code,helper],check=True)
view=str(root/'src/app/Views/LearningNotifications.php');code='''$notificationRole='student';$teacher=false;$route='student_notifications.php';$me=['role'=>'student','username'=>'Test'];$rows=[['kind'=>'quiz','course_id'=>1,'item_id'=>9,'course_name'=>'Math','category'=>'updates','title'=>'<script>x</script>','event_at'=>'2026-12-14','task_status'=>null]];$filter='all';$page=1;$more=true;$now='2026-12-14';require $argv[1];'''
html=subprocess.check_output([a.php,'-r',code,view],text=True);assert '&lt;script&gt;x&lt;/script&gt;' in html and '<script>x</script>' not in html and 'student_quizzes.php?course_id=1&amp;quiz_id=9' in html and 'page=2' in html
print('PASS: deadline windows, completed/submitted suppression, role isolation, feedback grouping, recent quiz updates, pagination and escaped rendering')
