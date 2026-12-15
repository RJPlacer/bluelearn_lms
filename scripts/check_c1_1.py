#!/usr/bin/env python3
"""Exercise the actual planner query on a synthetic SQLite schema, and check integration."""
import argparse,sqlite3,subprocess
from pathlib import Path
root=Path(__file__).resolve().parents[1]
p=argparse.ArgumentParser();p.add_argument('--php',default='php');a=p.parse_args()
sql=subprocess.check_output([a.php,'-r','require $argv[1]; echo bl_planner_sql();',str(root/'src/app/Learning/Planner.php')],text=True)
db=sqlite3.connect(':memory:');db.create_function('NOW',0,lambda:'2026-12-14 12:00:00')
db.executescript("""
CREATE TABLE courses(id INTEGER,course_name TEXT);
CREATE TABLE enrolled_course(course_id INTEGER,user_id INTEGER);
CREATE TABLE tasks(id INTEGER,course_id INTEGER,task_name TEXT,task_deadline TEXT,status TEXT);
CREATE TABLE task_submissions(task_id INTEGER,user_id INTEGER);
CREATE TABLE lessons(id INTEGER,course_id INTEGER,title TEXT,deadline TEXT);
INSERT INTO courses VALUES(1,'Math'),(2,'Private course');
INSERT INTO enrolled_course VALUES(1,10),(1,10),(2,11);
INSERT INTO tasks VALUES(1,1,'open','2026-12-15 12:00:00','unlocked'),(2,1,'late','2026-12-13 12:00:00','unlocked'),(3,1,'locked',NULL,'locked'),(4,1,'submitted',NULL,'unlocked'),(5,1,'duplicates',NULL,'unlocked'),(6,2,'private',NULL,'unlocked');
INSERT INTO task_submissions VALUES(1,11),(4,10),(5,10),(5,10);
INSERT INTO lessons VALUES(1,1,'lesson',NULL),(2,2,'private lesson',NULL);
""")
db.execute('ALTER TABLE lessons ADD COLUMN published INT DEFAULT 1')
db.execute('ALTER TABLE tasks ADD COLUMN published INT DEFAULT 1')

def rows(f='all',offset=0):return db.execute(sql,(10,10,10,f,f,offset)).fetchall()
r=rows();assert len(r)==6 and all(x[2]==1 for x in r),r
assert {x[4]:x[6] for x in r}=={'open':'open','late':'overdue','locked':'locked','submitted':'submitted','duplicates':'review','lesson':'lesson'},r
assert r[0][4]=='late' and r[1][4]=='open'
for f in ('open','overdue','locked','submitted','review','lesson'):assert len(rows(f))==1 and rows(f)[0][6]==f
assert not rows('all',30)
db.executemany('INSERT INTO tasks(id,course_id,task_name,task_deadline,status) VALUES(?,?,?,?,?)',[(i,1,'extra',None,'unlocked') for i in range(100,140)])
assert len(rows())==31 and len(rows('all',30))==16
controller=(root/'src/pages/student_planner.php').read_text();assert "bl_session_guard($conn,'student')" in controller and "(int)$me['id']" in controller
assert 'student_planner.php' in (root/'src/app/Views/PortalOverview.php').read_text()
assert 'Require all denied' in (root/'src/app/.htaccess').read_text()
print('PASS: planner SQL fixture (enrollment isolation, duplicates, other-student submissions, statuses, sorting, pagination) and static integration')
