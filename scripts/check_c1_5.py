#!/usr/bin/env python3
import argparse, json, sqlite3, subprocess
from pathlib import Path
p=argparse.ArgumentParser();p.add_argument('--php',default='php');a=p.parse_args();root=Path(__file__).resolve().parents[1]
for f in ['src/app/Learning/Feedback.php','src/app/Learning/FeedbackController.php','src/app/Views/AssignmentFeedback.php','src/pages/student_feedback.php','src/pages/teacher_feedback.php']:
    subprocess.run([a.php,'-l',str(root/f)],check=True)
helper=str(root/'src/app/Learning/Feedback.php')
code="require $argv[1]; echo json_encode([bl_feedback_sql('teacher',false),bl_feedback_sql('student',false),bl_feedback_sql('teacher',true),bl_feedback_sql('student',true)]);"
q=json.loads(subprocess.check_output([a.php,'-r',code,helper],text=True))
db=sqlite3.connect(':memory:');db.executescript("""CREATE TABLE task_submissions(id,task_id,user_id,submitted_at,grade); CREATE TABLE tasks(id,task_name,total_score,course_id); CREATE TABLE courses(id,course_name,teacher_id); CREATE TABLE users(id,username,role); CREATE TABLE enrolled_course(course_id,user_id); CREATE TABLE assignment_feedback(id,submission_id,teacher_id,feedback_text,created_at); INSERT INTO courses VALUES(1,'A',10),(2,'B',20); INSERT INTO tasks VALUES(1,'T',100,1),(2,'T2',100,2); INSERT INTO users VALUES(1,'S','student'),(2,'Other','student'); INSERT INTO enrolled_course VALUES(1,1),(1,1),(2,2); INSERT INTO task_submissions VALUES(1,1,1,'2026-01-01',0),(2,1,1,'2026-01-02',NULL),(3,2,2,'2026-01-03',50),(4,1,2,'2026-01-04',5); INSERT INTO assignment_feedback VALUES(1,1,10,'OK','2026-01-02');""")
assert [r[0] for r in db.execute(q[0],(10,0))]==[2,1]
assert [r[0] for r in db.execute(q[1],(1,0))]==[2,1]
assert not db.execute(q[2],(20,1)).fetchall()
assert not db.execute(q[3],(2,1)).fetchall()
r=db.execute(q[3],(1,1)).fetchone();assert r[4]==0 and r[-2:]==(2,1)
code="require $argv[1]; if(bl_feedback_text('  hi  ')!=='hi')exit(1); foreach(['',str_repeat('x',4001),[],chr(0)] as $v){try{bl_feedback_text($v);exit(2);}catch(DomainException $e){}}"
subprocess.run([a.php,'-r',code,helper],check=True)
print('PASS: scoped query fixtures, duplicate enrollment/submission, zero score, feedback count and input validation')
