#!/usr/bin/env python3
"""Exercise the actual planner query on a synthetic SQLite schema, and check integration."""
import argparse,sqlite3,subprocess
from pathlib import Path
root=Path(__file__).resolve().parents[1]
p=argparse.ArgumentParser();p.add_argument('--php',default='php');a=p.parse_args()
sql=subprocess.check_output([a.php,'-r','require $argv[1]; echo bl_planner_sql();',str(root/'src/app/Learning/Planner.php')],text=True)
db=sqlite3.connect(':memory:');db.create_function('NOW',0,lambda:'2026-12-14 12:00:00')
db.executescript("""
CREATE TABLE courses(id INTEGER,course_name TEXT,archived_at TEXT);
CREATE TABLE enrolled_course(course_id INTEGER,user_id INTEGER);
CREATE TABLE tasks(id INTEGER,course_id INTEGER,task_name TEXT,task_deadline TEXT,status TEXT);
CREATE TABLE task_submissions(task_id INTEGER,user_id INTEGER);
CREATE TABLE lessons(id INTEGER,course_id INTEGER,title TEXT,deadline TEXT);
INSERT INTO courses VALUES(1,'Math',NULL),(2,'Private course',NULL),(3,'Archived course','2026-12-14');
INSERT INTO enrolled_course VALUES(1,10),(1,10),(2,11);
INSERT INTO tasks VALUES(1,1,'open','2026-12-15 12:00:00','unlocked'),(2,1,'late','2026-12-13 12:00:00','unlocked'),(3,1,'Legacy assignment',NULL,'locked'),(4,1,'submitted',NULL,'unlocked'),(5,1,'duplicates',NULL,'unlocked'),(6,2,'private',NULL,'unlocked');
INSERT INTO task_submissions VALUES(1,11),(4,10),(5,10),(5,10);
INSERT INTO lessons VALUES(1,1,'lesson',NULL),(2,2,'private lesson',NULL);
""")
db.execute('ALTER TABLE lessons ADD COLUMN published INT DEFAULT 1')
db.execute('ALTER TABLE tasks ADD COLUMN published INT DEFAULT 1')
db.execute('ALTER TABLE tasks ADD COLUMN duration_minutes INT')
db.execute('ALTER TABLE lessons ADD COLUMN duration_minutes INT')
db.executescript("""CREATE TABLE quizzes(id,course_id,title,published_at,deadline,duration_minutes);
CREATE TABLE quiz_attempts(quiz_id,user_id);
CREATE TABLE quiz_timed_starts(quiz_id,user_id,expires_at);
INSERT INTO quizzes VALUES (1,1,'Quiz','2026-12-12',NULL,20),(2,1,'Draft',NULL,NULL,15),(3,2,'Foreign','2026-12-12',NULL,30);
INSERT INTO quiz_timed_starts VALUES (1,11,'2026-12-13');""")

def rows(f='all',offset=0):return db.execute(sql,(10,10,10,10,10,10,f,f,f,offset)).fetchall()
r=rows();assert len(r)==7 and all(x[2]==1 for x in r),r
assert {x[4]:x[7] for x in r}=={'open':'open','late':'overdue','Legacy assignment':'open','submitted':'submitted','duplicates':'review','lesson':'lesson','Quiz':'quiz'},r
assert r[0][4]=='late' and r[1][4]=='open'
assert len(rows('open'))==2 and rows('quiz')[0][6:]==(20,'quiz')
for f in ('overdue','submitted','review','lesson'):assert len(rows(f))==1 and rows(f)[0][7]==f
assert not rows('all',30)
db.executemany('INSERT INTO tasks(id,course_id,task_name,task_deadline,status) VALUES(?,?,?,?,?)',[(i,1,'extra',None,'unlocked') for i in range(100,140)])
assert len(rows())==31 and len(rows('all',30))==17
db.execute('INSERT INTO enrolled_course VALUES(3,10)')
db.execute("INSERT INTO tasks (id,course_id,task_name,status) VALUES(200,3,'Archived assignment','unlocked')")
assert [row[7] for row in rows('all',30) if row[1]==200]==['closed']
assert all(row[1]!=200 for row in rows('open',30))
controller=(root/'src/pages/student_planner.php').read_text();assert "bl_session_guard($conn,'student')" in controller and "(int)$me['id']" in controller
assert 'student_planner.php' in (root/'src/app/Views/PortalOverview.php').read_text()
assert 'Require all denied' in (root/'src/app/.htaccess').read_text()
print('PASS: planner SQL fixture (enrollment isolation, duplicates, other-student submissions, statuses, sorting, pagination) and static integration')
