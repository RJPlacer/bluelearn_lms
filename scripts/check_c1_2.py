import argparse,sqlite3,subprocess
from pathlib import Path
p=argparse.ArgumentParser();p.add_argument('--php',default='php');a=p.parse_args();root=Path(__file__).resolve().parents[1]
helper=root/'src/app/Learning/Progress.php'
def call(expr):return subprocess.check_output([a.php,'-r','require $argv[1]; '+expr,str(helper)],text=True)
assert call('echo bl_progress_percent(1,3).",".bl_progress_percent(0,0).",".bl_progress_percent(2,2);')=='33,0,100'
db=sqlite3.connect(':memory:');db.executescript("""
CREATE TABLE courses(id INT,course_name TEXT);
CREATE TABLE enrolled_course(enrolled_id INT,course_id INT,user_id INT);
CREATE TABLE lessons(id INT,course_id INT,title TEXT,deadline TEXT,created_at TEXT);
CREATE TABLE lesson_completion(user_id INT,lesson_id INT,completed_at TEXT,PRIMARY KEY(user_id,lesson_id));
INSERT INTO courses VALUES(1,'A'),(2,'B'),(3,'Empty');
INSERT INTO enrolled_course VALUES(1,1,10),(2,1,10),(3,2,11),(4,3,10);
INSERT INTO lessons VALUES(1,1,'First',NULL,'2026-01-01'),(2,1,'Second',NULL,'2026-01-02'),(3,2,'Private',NULL,'2026-01-01');
INSERT INTO lesson_completion VALUES(10,1,'2026-01-02'),(11,2,'2026-01-02'),(10,3,'2026-01-02');
""")
db.execute('ALTER TABLE lessons ADD COLUMN published INT DEFAULT 1')

c=call('echo bl_progress_courses_sql();');l=call('echo bl_progress_lessons_sql();')
assert db.execute(c,(10,10,0)).fetchall()==[(1,'A',2,1),(3,'Empty',0,0)]
assert db.execute(l,(10,1,10,0)).fetchall()==[(1,'First',None,'2026-01-02'),(2,'Second',None,None)]
assert not db.execute(l,(10,2,10,0)).fetchall()
assert not db.execute(c,(10,10,20)).fetchall()
try:db.execute("INSERT INTO lesson_completion VALUES(10,1,'again')");raise AssertionError('Duplicate accepted')
except sqlite3.IntegrityError:pass
db.execute('DELETE FROM lesson_completion WHERE user_id=10 AND lesson_id=1');assert db.execute(c,(10,10,0)).fetchall()[0][-1]==0
controller=(root/'src/pages/student_progress.php').read_text();sql=helper.read_text();migration=(root/'config/database/migrations/006_c1_2_lesson_progress.sql').read_text()
assert "bl_session_guard($conn,'student')" in controller and 'bl_course_post();' in controller and 'bl_progress_set($conn,$student,$course,$lesson' in controller
assert 'WHERE course_id=? AND user_id=? FOR UPDATE' in sql and 'WHERE id=? AND course_id=? AND published=1 FOR UPDATE' in sql
assert 'PRIMARY KEY (user_id, lesson_id)' in migration and migration.count('ON DELETE CASCADE')==2
assert 'student_progress.php' in (root/'src/app/Views/PortalOverview.php').read_text()
assert 'bl_visual_sidebar' in (root/'src/app/Views/StudentPlanner.php').read_text() and 'student_progress.php' in (root/'src/app/Views/PortalChrome.php').read_text()
assert 'Require all denied' in (root/'src/app/.htaccess').read_text()
print('PASS: percentage, enrollment isolation, duplicate enrollments, empty course, other-student completion, pagination, unique key, undo fixture and static security contracts')
