# C1.6 — Academic calendar

Read-only month calendar and paginated daily agenda for students and teachers. Existing lesson deadlines and task deadlines are the sole event sources. Student queries use enrollment checks; teacher queries use course ownership. Duplicate enrollment records do not multiply deadlines. Calendar dates follow the database server; navigation supports 1900–2100. Undated activities and quizzes (which currently have no deadlines) are excluded. Locked tasks are labeled. No custom school events, new deadline fields, notifications, grades, submission changes or database migration are introduced. The calendar does not change the planner or deadline semantics.

## Validation

Run `python scripts/check_c1_6.py --php <php executable>` and the existing frontend/security checks. The supplied fixture tests use SQLite for SELECT queries and PHP for input validation/lint; they do not prove live MySQL behavior.

Manual acceptance on a disposable local database:
- Sign in as a student and teacher, navigate from both dashboards and from the student planner. Confirm month navigation, today, leap year, empty days, activity filters, multiple events, and 31+ events on a single day.
- Use two teachers and two students with distinct courses; confirm that neither role sees another user's unauthorized course deadlines. Duplicate enrollments must not duplicate calendar entries. Direct access to the other role's calendar or anonymous access must fail. POST must not modify data.
- Compare exact deadline times, midnight boundaries, locked tasks, undated records and live changes made through existing course pages. Confirm the course links lead to authorized workspaces.
- Check keyboard navigation, focus, selected date, mobile layout, readable event counts and escaped event titles. Verify existing planner, quizzes, feedback and grades are unchanged.
- Migrations 005–008 and prior authenticated acceptance remain separate pending verification. No Git or database changes are performed by the installer.
