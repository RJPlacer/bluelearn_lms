# C1.10 — Integration and regression testing

Source integration adds Learning paths and Notifications to student/teacher dashboard, calendar and resources navigation and to the student planner, preserving existing routes. The shared learning navigation for the two new workspaces links back to all C1 learning features. This is an integration checkpoint, not a claim of production readiness.

## Installation and regression

1. Confirm C1.6/C1.7 are installed and preserve your local changes. Run the C1.8–C1.10 installer dry run, then install. Review `git diff` and `git status`. No Git writes or DB changes are performed by the installer.
2. Back up the existing development database; verify migrations 005–008 are applied. Import migration 009 only if it has not been applied. New databases use `config/database/schema.sql` (schema only, no sample accounts). Do not import the consolidated schema over an existing database.
3. From the project root run `python scripts/check_c1_10.py --php "E:\xampp\php\php.exe"` to execute existing PHP contract tests and C1.1–C1.9 offline fixtures. Run `python scripts/check_c1_10.py --php "E:\xampp\php\php.exe" --live` with Apache/MySQL running for environment/schema checks, public assets and loopback HTTP denial checks. Use `--base` if the local URL differs. The HTTP storage check briefly creates and removes harmless dummy files. A partial `--from-phase` run is not full regression acceptance.
4. Use the manual checklist below. Record pass/fail, date and environment; do not mark a phase accepted solely from source installation or fixture tests.

## Manual acceptance matrix (disposable accounts/data only)

| Area | Required verification | Status |
| --- | --- | --- |
| Login and security | Student/teacher/admin isolation; blocked and expired sessions; CSRF; anonymous and direct internal paths denied | Pending |
| C1.1 planner | Filters, date order, pagination, correct enrollment and task state | Pending |
| C1.2 progress | Complete/undo, no other user's completion, duplicates, empty course | Pending |
| C1.3–4 quizzes | Bank/draft/publication, immutable published questions, single attempt, scoring and no answer leakage | Pending |
| C1.5 feedback | Teacher ownership, own submissions, append-only history and escaped output | Pending |
| C1.6 calendar | Month boundary/leap dates, activity filter, agenda, teacher/student scoping | Pending |
| C1.7 resources | Search/filter, secure download, missing/ambiguous file, isolation | Pending |
| C1.8 paths | CRUD for metadata, publication, ordering, assign/unassign, CSRF, course boundaries, status integration | Pending |
| C1.9 notifications | Time windows, own feedback, completion suppression, pagination, no other course information | Pending |
| Existing workflows | Course enrollment, lessons/tasks, submissions, grading, messaging, announcements, admin branding/reporting | Pending |
| UI | All new and existing learning pages on desktop and mobile, keyboard navigation, focus, no console/network errors | Pending |
| Database | Verify migrations, FK/unique constraints, transactional rollback and no unintended grade/content changes | Pending |

Automated tests use synthetic SQLite/PHP fixtures, not the live MySQL dataset. The optional live checks verify schema shape and HTTP responses, not all authenticated functionality. Migration application and authenticated browser testing remain unverified until recorded locally. Keep credentials, student data and DB backups out of Git.
