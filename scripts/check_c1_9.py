#!/usr/bin/env python3
"""Check current notification visibility and deep links without a live database."""
import argparse
import json
from pathlib import Path
import sqlite3
import subprocess

parser = argparse.ArgumentParser()
parser.add_argument('--php', default='php')
args = parser.parse_args()
root = Path(__file__).resolve().parents[1]
for name in ['src/app/Learning/PortalNotices.php', 'src/app/Learning/NotificationsController.php',
             'src/app/Views/LearningNotifications.php']:
    subprocess.run([args.php, '-l', str(root / name)], check=True)

php = """
require $argv[1];
echo json_encode([
    bl_notice_scope('student'), bl_notice_scope('teacher'),
    bl_notice_target(['kind'=>'result','item_id'=>21,'course_id'=>1]),
    bl_notice_target(['kind'=>'submission','item_id'=>21,'course_id'=>1]),
    bl_notice_target(['kind'=>'task_due','item_id'=>1,'course_id'=>1]),
]);
"""
student, teacher, result, review, task = json.loads(subprocess.check_output(
    [args.php, '-r', php, str(root / 'src/app/Learning/PortalNotices.php')], text=True
))
assert result == 'student_view_score.php?submission_id=21'
assert review == 'review_submissions.php?submission_id=21'
assert task == 'student_tasks.php?course_id=1#task-1'

db = sqlite3.connect(':memory:')
db.create_function('CONCAT', -1, lambda *parts: ''.join(map(str, parts)))
db.executescript("""
CREATE TABLE portal_notices(id,recipient_id,course_id,kind,item_id,event_key,read_at);
CREATE TABLE courses(id,teacher_id,archived_at);
CREATE TABLE enrolled_course(course_id,user_id);
CREATE TABLE announcements(id);
CREATE TABLE task_submissions(id,task_id,user_id);
CREATE TABLE tasks(id,course_id,published,task_deadline);
CREATE TABLE lessons(id,course_id,published,deadline);
CREATE TABLE quizzes(id,course_id,published_at,deadline);
CREATE TABLE quiz_attempts(quiz_id,user_id);
CREATE TABLE lesson_completion(lesson_id,user_id);
INSERT INTO courses VALUES(1,10,NULL),(2,20,NULL);
INSERT INTO enrolled_course VALUES(1,1),(1,1),(2,2);
INSERT INTO tasks VALUES(1,1,1,'2026-12-20'),(2,2,1,'2026-12-20'),(3,1,0,NULL);
INSERT INTO lessons VALUES(4,1,1,'2026-12-20');
INSERT INTO task_submissions VALUES(21,1,1),(22,2,2);
INSERT INTO announcements VALUES(1);
INSERT INTO quizzes VALUES(1,1,'2026-12-10','2026-12-20'),(2,1,NULL,'2026-12-20');
INSERT INTO portal_notices VALUES
    (1,1,1,'task',1,'task:published:1',NULL),
    (2,1,1,'task_due',1,'task:due:1:2026-12-20',NULL),
    (3,1,2,'task',2,'task:published:2',NULL),
    (4,1,1,'task',3,'task:published:3',NULL),
    (5,1,1,'result',21,'review:21:1','2026-12-16'),
    (6,1,2,'result',22,'review:22:1',NULL),
    (7,10,1,'submission',21,'submission:21',NULL),
    (8,20,1,'submission',21,'submission:21',NULL),
    (9,1,1,'lesson_due',4,'lesson:due:4:2026-12-20',NULL),
    (10,1,NULL,'announcement',1,'announcement:1',NULL),
    (11,1,1,'quiz_due',1,'quiz:due:1:2026-12-20',NULL),
    (12,1,1,'quiz_due',2,'quiz:due:2:2026-12-20',NULL);
""")

def ids(scope, uid, unread=False):
    sql = 'SELECT n.id' + scope + (' AND n.read_at IS NULL' if unread else '') + ' ORDER BY n.id'
    return [row[0] for row in db.execute(sql, (uid,))]

assert ids(student, 1) == [1, 5, 9, 10, 11]
assert ids(student, 1, True) == [1, 9, 10, 11]
assert ids(teacher, 10) == [7]
assert ids(teacher, 20) == []
db.execute('INSERT INTO lesson_completion VALUES (4,1)')
db.execute('INSERT INTO quiz_attempts VALUES (1,1)')
assert ids(student, 1) == [1, 5, 10]
db.execute("UPDATE courses SET archived_at='2026-12-16' WHERE id=1")
assert ids(student, 1) == [5, 10]
db.execute('DELETE FROM enrolled_course WHERE user_id=1')
assert ids(student, 1) == [10]
print('PASS: durable notice scope, unread state, private deep links, draft and archive visibility, and reminder suppression')
