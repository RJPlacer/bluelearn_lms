# Learning notifications

Since migration 011, the portal bell and Notifications show durable per-person notices. The previous C1.9 design derived reminders and updates from course activity on every request. Historical receipts, scores, and feedback remain available in My grades.

- Saving a submission records the teacher notice and student receipt with the submission.
- Saving a score or feedback records one student notice with the grading transaction. A later score change records a new notice.
- Publishing a lesson, task, or quiz notifies enrolled students. A deadline is optional.
- Updates to published deadlines create notices. Approaching reminders appear within seven days and are recorded when the recipient's portal checks for them. Students who already submitted or completed the activity do not see the reminder.
- Announcements use the existing school-wide audience. The Messages badge keeps its own unread count.

Opening a notice marks it read and goes to the submission, result, or activity. Mark all as read applies to the notices available when the list was rendered. Course and submission access is checked when notices are listed and opened. The bell and live lists refresh on visible tabs every 30 seconds and when the tab becomes visible again. Review submissions offers a manual queue update while a submission is open.

Apply migration 011 after migration 010 on an existing installation. New installations use the consolidated schema. Events feed the inbox after rollout, while previous academic records remain available in the workspaces.

## Prior C1.9 implementation

Role-specific, read-only notification center. Teachers see dated lessons and assignments in owned courses. Students see unfinished dated lessons and unsubmitted assignments in enrolled courses, recently published unattempted quizzes, and their own recent assignment feedback. Upcoming deadlines are within the next seven days (inclusive); past deadlines are within the preceding 30 days. Quiz publications and feedback use the preceding 14 days. All windows use the database server clock. Activities without deadlines are excluded from deadline notifications. Duplicate enrollments cannot duplicate notifications. Multiple feedback entries on a submission yield the latest recent event; feedback itself is accessed through its existing authorization endpoint.

Notifications are calculated when the page is opened, with no scheduled worker, email/push delivery, persistent read/unread/dismissed state or new migration. Completion/submission suppresses the corresponding student's deadline or quiz notice; quiz results and grades remain unchanged. Pages display 30 items, with filters and links to existing course, quiz or feedback workspaces. Requires prior migrations 006–008 for student notifications.

## Acceptance

Run `python scripts/check_c1_9.py --php <php executable>`. In a disposable database verify boundary dates, draft and undated tasks, completion/undo, own versus other students' submissions and feedback, duplicate enrollments, draft and published quizzes, newly submitted quizzes, teacher ownership, empty results, 31+ notifications, anonymous/cross-role/POST rejection, mobile and keyboard use. Verify the feed updates after changes without modifying academic records. No live acceptance is implied by passing SQLite fixtures.