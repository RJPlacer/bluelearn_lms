# C2.1 — Advanced Course Content Management

## Scope and safety

A unified teacher workspace is available from Courses → Manage content, the teacher portal navigation, or `src/pages/teacher_content.php`. It includes a course directory (active/archived/all), searchable content inventory, draft/publication filters, sorting by title/order/updated timestamp, pagination, keyboard-accessible order fields, teacher-only previews, revision snapshots and course metadata (description, objectives, learning outcomes).

- **Migration 010 is required.** Existing lessons and assignments retain published visibility. New lessons/assignments created through the existing forms default to draft; select Published explicitly to make them available immediately. Copies start as drafts. An individual module copy creates an empty draft module (activity membership is unique within a course); a full course copy preserves module membership. Module publication remains organizational only, matching C1.8. Published quizzes stay immutable, matching C1.3; duplicate one to edit a new draft, then publish through the quiz workspace.
- Students cannot access draft lesson/assignment content in course lists, grades, progress, the planner, calendars, resource library, learning paths, reminders, private attachment routes, or submission/progress mutation routes. Teacher access remains course-owned. Returning a lesson or assignment with submission, completion or grade history to draft is rejected. Students in active courses can submit published assignments through the deadline. Existing publication settings carry forward when manual task locking is retired. The legacy database column is retained for compatibility.
- Existing enrolled students retain access to published historical materials and academic results in archived courses. New enrollments, assignment submissions, quiz attempts and progress changes are closed until restoration. The main content workspace is read-only while archived; restore before editing. The legacy course list labels archived courses. The new course directory defaults to active courses.
- Copy lessons and assignments independently; attachments receive fresh private randomized paths and byte-for-byte copies after source ownership, ambiguity, type and size checks. Course copies get a distinct name and enrollment code, plus draft lessons, tasks, quizzes and module membership/order. Question bank and grading criteria are copied as authored content. No student enrollments, submissions, completion marks, grades, answers or attempts are copied. A pre-existing invalid attachment aborts copying rather than silently losing a file. Copies are limited to 500 items per content type, 50 modules, 100 quizzes/bank questions, 500 module associations and 100 MB of attachment data per request. Review copied deadlines before publication.
- Append-only revision snapshots begin with C2.1 changes. They capture authored metadata, publication state, order, quiz question text/options and module references, not answer keys, attachment paths, or student data. No rollback/reversion of individual revisions is included in this phase. All revisions are accessed through an owned course and protected against cross-course IDs.
- Legacy destructive actions are retained only where compatible with existing accepted behavior; lessons with completion history cannot be removed. Course deletion remains limited to empty courses, and archiving is the preferred alternative.

## Installation

1. Back up your existing XAMPP database and source changes.
2. Apply the supplied source patch from the accepted C1.11 baseline (including the PDF dependency remediation).
3. Verify migrations 001–009 are installed. Import only `config/database/migrations/010_c2_1_content_management.sql` into the existing development database using phpMyAdmin. It uses additive schema operations, preserves existing records, and must be run once. Do not import the consolidated schema over existing data. Fresh empty databases use `config/database/schema.sql`.
4. Start Apache and MySQL, sign in as a teacher, then open `http://localhost/bluelearnlms/src/pages/teacher_content.php`.

## Testing

```powershell
cd E:\xampp\htdocs\bluelearnlms
python -B scripts/check_c1_11.py --php E:\xampp\php\php.exe --history
python -B scripts/check_c2_1.py --php E:\xampp\php\php.exe
```

For actual database and authenticated HTTP testing, use a disposable local MariaDB instance (the runner creates and drops its own uniquely named schema, never imports or modifies the live LMS database). The database user requires create/drop schema permissions. Set BLUELEARN_CI_DB_PASSWORD in your shell privately if needed; the default is blank for local test servers. Never share credentials or run against production.

```powershell
python -B scripts/check_c2_1.py --php E:\xampp\php\php.exe --mysql E:\xampp\mysql\bin\mysql.exe --port 3306 --http
python -B scripts/check_c1_11_schema.py --mysql E:\xampp\mysql\bin\mysql.exe --port 3306
```

The HTTP fixture uses a temporary loopback PHP development server, not Apache. It cannot verify Apache's .htaccess restrictions. Stop the test server and use actual XAMPP for manual acceptance.

### Cloud results

- PHP 8.4.28 with MariaDB 11.8.9, isolated synthetic schemas. All C1.1–C1.10 and C1.11 offline contracts passed; PDFs and synthetic SMTP remain on the already accepted C1.11 implementation.
- Actual MariaDB comparisons of fresh schema versus migrations 001–010 passed, including preservation of a prior announcement record.
- C2.1 synthetic transaction tests passed ownership denial, state transitions, direct attachment authorization, draft completion denial, protection of academic history, independent attachment copying, course structure/question bank/module duplication, no copied learning records, revision history, archiving and restoration.
- Authenticated HTTP tests passed teacher workspace and draft filter, other teacher/student access denial, foreign preview rejection, missing-CSRF rejection, student course and grade listing draft exclusion, revision history, and the archive/restore POST workflow. No production data or XAMPP database modified.
- Full visual desktop/mobile acceptance remains local: headless Chromium was unavailable in the cloud environment. Run the checks below before accepting the phase.

## Manual acceptance

1. Create a test course and edit its name, description, objectives and learning outcomes. Confirm current students see the updated metadata.
2. Create a draft lesson and assignment through the existing content forms. Preview and download their attachments as the teacher. Confirm another teacher and an enrolled student cannot access drafts, including via direct URLs or the resource/planner/calendar paths.
3. Publish both. Verify the student can now see and download them. Complete the lesson and submit the assignment as a test student, then verify that returning either to draft is refused.
4. Duplicate a lesson, an assignment and an entire course. Inspect draft status, unique files, criteria, question bank, quizzes, module order, distinct code and absence of copied academic records. Create a published quiz through its existing workflow and duplicate it to a new draft.
5. Search/filter/paginate, assign/reorder existing content in modules, set position via the accessible numeric control, inspect revision history, and test confirmation on state changes.
6. Archive a test course, verify historical records remain readable and new enrollment/submissions are closed; restore the course and verify the existing code/enrollment/content still works.
7. Review mobile and keyboard interaction, existing frontend appearance, grade totals and PDF/SMTP regressions. Check that migration 010 applies cleanly on your backed-up XAMPP development database.

Suggested commit message: `Complete C2.1: advanced course content management, publication controls, revisions and course organization`.
