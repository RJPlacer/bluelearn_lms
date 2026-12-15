#!/usr/bin/env python3
import argparse, json, sqlite3, subprocess
from pathlib import Path
p=argparse.ArgumentParser();p.add_argument('--php',default='php');a=p.parse_args();root=Path(__file__).resolve().parents[1]
for f in ['src/app/Learning/Resources.php','src/app/Learning/ResourcesController.php','src/app/Views/ResourceLibrary.php','src/pages/student_resources.php','src/pages/teacher_resources.php','src/app/Views/PortalOverview.php','src/app/Views/AcademicCalendar.php']:
    subprocess.run([a.php,'-l',str(root/f)],check=True)
helper=str(root/'src/app/Learning/Resources.php')
code='''require $argv[1]; $out=[];foreach(['student','teacher'] as $role)foreach(['all','lesson','task'] as $kind)$out[$role.'-'.$kind]=bl_resources_sql($role,$kind);echo json_encode($out);'''
queries=json.loads(subprocess.check_output([a.php,'-r',code,helper],text=True))
code='''require $argv[1]; if(bl_resources_pattern('a%_!')!=='%a!%!_!!%'||bl_resources_search(['x'])!==''||bl_resources_search("a\\0b")!==''||bl_resources_kind('submission')!=='all'||bl_resources_page('999999')!==10000||bl_resources_page('0')!==1)exit(1);'''
subprocess.run([a.php,'-r',code,helper],check=True)
db=sqlite3.connect(':memory:');db.executescript('''CREATE TABLE courses(id,course_name,teacher_id); CREATE TABLE enrolled_course(course_id,user_id); CREATE TABLE lessons(id,course_id,title,created_at,file_path); CREATE TABLE tasks(id,course_id,task_name,created_at,file_path,status); INSERT INTO courses VALUES(1,'Math',10),(2,'Science',20); INSERT INTO enrolled_course VALUES(1,1),(1,1),(2,2); INSERT INTO lessons VALUES(1,1,'A 100%','2026-01-01','private/a'),(2,1,'No file','2026-01-01',NULL),(3,2,'Foreign','2026-01-01','private/b'),(4,1,'Blank','2026-01-01',' '); INSERT INTO tasks VALUES(1,1,'Homework','2026-01-02','private/c','locked'),(2,2,'Other','2026-01-02','private/d','unlocked');''')
db.execute('ALTER TABLE lessons ADD COLUMN published INT DEFAULT 1')
db.execute('ALTER TABLE tasks ADD COLUMN published INT DEFAULT 1')

def query(role,kind,uid,pattern='%',offset=0):
    return db.execute(queries[role+'-'+kind],[uid]*(2 if kind=='all' else 1)+[pattern,pattern,offset]).fetchall()
for role,uid in [('student',1),('teacher',10)]:
    rows=query(role,'all',uid);assert len(rows)==2 and rows[0][0]=='task' and rows[0][-1]=='locked' and all(r[2]==1 and len(r)==7 for r in rows)
    assert len(query(role,'lesson',uid))==1 and len(query(role,'task',uid))==1
    assert len(query(role,'all',uid,'%100!%%'))==1 and len(query(role,'all',uid,'%Math%'))==2
    assert not query(role,'all',999)
assert all(r[2]==2 for r in query('student','all',2)) and all(r[2]==2 for r in query('teacher','all',20))
db.executemany('INSERT INTO lessons(id,course_id,title,created_at,file_path) VALUES(?,?,?,?,?)',[(i,1,'More','2026-01-03','private/x') for i in range(10,40)])
first=query('student','all',1);second=query('student','all',1,offset=24);assert len(first)==25 and len(second)==8 and not set(first[:24])&set(second)
assert 'file_path' not in [d[0] for d in db.execute(queries['student-all'],[1,1,'%','%',0]).description]
print('PASS: scoped resource queries, filters, literal search, duplicate enrollment, paging, no storage paths in result')
view=str(root/'src/app/Views/ResourceLibrary.php')
render='''$resourceRole='student';$me=['role'=>'student','username'=>'<script>x</script>'];$kind='all';$search='"<x>'; $page=1;$resources=['rows'=>[['kind'=>'lesson','item_id'=>7,'course_id'=>1,'course_name'=>'<img src=x>','title'=>'<script>alert(1)</script>','created_at'=>'2026-01-01','task_status'=>null]],'more'=>true];require $argv[1];'''
html=subprocess.check_output([a.php,'-r',render,view],text=True)
assert '<script>alert(1)</script>' not in html and '&lt;script&gt;alert(1)&lt;/script&gt;' in html and 'download_attachment.php?kind=lesson&amp;id=7' in html and 'teacher_resources.php' not in html and 'page=2' in html
print('PASS: escaped resource rendering, authorized-route link shape and pagination link')
