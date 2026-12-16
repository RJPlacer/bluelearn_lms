#!/usr/bin/env python3
import argparse, json, sqlite3, subprocess
from pathlib import Path
p=argparse.ArgumentParser();p.add_argument('--php',default='php');a=p.parse_args();root=Path(__file__).resolve().parents[1]
for f in ['src/app/Learning/Calendar.php','src/app/Learning/CalendarController.php','src/app/Views/AcademicCalendar.php','src/pages/student_calendar.php','src/pages/teacher_calendar.php','src/app/Views/PortalOverview.php','src/app/Views/StudentPlanner.php']:
    subprocess.run([a.php,'-l',str(root/f)],check=True)
helper=str(root/'src/app/Learning/Calendar.php')
code='''require $argv[1]; $out=[];foreach(['student','teacher'] as $role)foreach(['all','task','lesson','quiz'] as $kind)foreach([true,false] as $counts)$out[$role.'-'.$kind.'-'.(int)$counts]=bl_calendar_sql($role,$kind,$counts);echo json_encode($out);'''
queries=json.loads(subprocess.check_output([a.php,'-r',code,helper],text=True))
code='''require $argv[1]; if(bl_calendar_date('2028-02-29','x')!=='2028-02-29'||bl_calendar_date('2026-02-29','x')!=='x'||bl_calendar_month(['bad'],'2026-12-14')!=='2026-12'||bl_calendar_month('2026-13','2026-12-14')!=='2026-12'||bl_calendar_kind('bad')!=='all'||bl_calendar_page('0')!==1)exit(1); [$start,$end]=bl_calendar_bounds('2026-12');if($end->format('Y-m-d')!=='2027-01-01')exit(2);'''
subprocess.run([a.php,'-r',code,helper],check=True)
db=sqlite3.connect(':memory:');db.executescript('''CREATE TABLE courses(id,course_name,teacher_id); CREATE TABLE enrolled_course(course_id,user_id); CREATE TABLE tasks(id,course_id,task_name,task_deadline,status); CREATE TABLE lessons(id,course_id,title,deadline); INSERT INTO courses VALUES(1,'A',10),(2,'B',20); INSERT INTO enrolled_course VALUES(1,1),(1,1),(2,2); INSERT INTO tasks VALUES(1,1,'Start','2026-12-01 00:00:00','locked'),(2,1,'End','2027-01-01 00:00:00','unlocked'),(3,2,'Foreign','2026-12-01 00:00:00','unlocked'),(4,1,'Undated',NULL,'unlocked'); INSERT INTO lessons VALUES(1,1,'Lesson','2026-12-01 23:59:59'),(2,2,'Foreign','2026-12-01 09:00:00'),(3,1,'Undated',NULL);''')
db.execute('ALTER TABLE lessons ADD COLUMN published INT DEFAULT 1')
db.execute('ALTER TABLE tasks ADD COLUMN published INT DEFAULT 1')
db.executescript("""CREATE TABLE quizzes(id,course_id,title,published_at,deadline);
INSERT INTO quizzes VALUES (1,1,'Quiz','2026-11-25','2026-12-01 15:00:00'),
  (2,1,'Draft',NULL,'2026-12-03'),(3,2,'Foreign','2026-11-25','2026-12-01');""")

def query(role,kind,counts,id,start='2026-12-01',end='2027-01-01',offset=0):
    params=[id,start,end]*(3 if kind=='all' else 1)
    if not counts:params.append(offset)
    return db.execute(queries[f'{role}-{kind}-{int(counts)}'],params).fetchall()
for role,id in [('student',1),('teacher',10)]:
    assert query(role,'all',True,id)==[('2026-12-01',3)]+([('2026-12-03',1)] if role=='teacher' else [])
    assert query(role,'task',True,id)==[('2026-12-01',1)]
    assert query(role,'lesson',True,id)==[('2026-12-01',1)]
    assert [r[0] for r in query(role,'all',False,id,'2026-12-01','2026-12-02')]==['task','quiz','lesson']
    assert not query(role,'all',False,999)
for i in range(10,44):db.execute('INSERT INTO tasks(id,course_id,task_name,task_deadline,status) VALUES(?,?,?,?,?)',(i,1,'Extra','2026-12-01 12:00:00','unlocked'))
assert len(query('student','all',False,1,'2026-12-01','2026-12-02'))==31
assert len(query('student','all',False,1,'2026-12-01','2026-12-02',30))==7
print('PASS: calendar date validation, year rollover, scoped counts, duplicate enrollment, filters, month boundaries, undated exclusion and agenda pagination (SQLite fixtures).')
