# C1.9 — Notifications and deadline reminders

Role-specific, read-only notification center. Teachers see dated lessons and assignments in owned courses. Students see unfinished dated lessons and unsubmitted assignments in enrolled courses, recently published unattempted quizzes, and their own recent assignment feedback. Upcoming deadlines are within the next seven days (inclusive); past deadlines are within the preceding 30 days. Quiz publications and feedback use the preceding 14 days. All windows use the database server clock. Locked assignments are labeled, and dates without deadlines are excluded. Duplicate enrollments cannot duplicate notifications. Multiple feedback entries on a submission yield the latest recent event; feedback itself is accessed through its existing authorization endpoint.

Notifications are calculated when the page is opened, with no scheduled worker, email/push delivery, persistent read/unread/dismissed state or new migration. Completion/submission suppresses the corresponding student's deadline or quiz notice; quiz results and grades remain unchanged. Pages display 30 items, with filters and links to existing course, quiz or feedback workspaces. Requires prior migrations 006–008 for student notifications.

## Acceptance

Run `python scripts/check_c1_9.py --php <php executable>`. In a disposable database verify boundary dates, locked and undated tasks, completion/undo, own versus other students' submissions and feedback, duplicate enrollments, draft and published quizzes, newly submitted quizzes, teacher ownership, empty results, 31+ notifications, anonymous/cross-role/POST rejection, mobile and keyboard use. Verify the feed updates after changes without modifying academic records. No live acceptance is implied by passing SQLite fixtures.
