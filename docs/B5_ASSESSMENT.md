# B5 — Assessment and grading interface

Five protected pages adopt the B1–B4 visual system: course gradebook selection, scoped student roster, individual submission grading, rubric editing, and student task scores. Existing controllers, role checks, prepared statements, CSRF, private attachment authorization, score policy, and email validation remain in place. No grades are migrated or recomputed by the installer. The existing points-based policy still requires the teacher's confirmation; no new weighted final-grade policy is introduced. Rubric total feedback is advisory; server validation remains authoritative.

## Acceptance in XAMPP

- Open Grades as a teacher; select an owned course and an enrolled student; verify foreign course/student IDs are rejected.
- Test an empty course, a pending submission, a score of zero, the maximum score, and a score outside the permitted range. Check duplicate submissions and invalid stored scores require review.
- Download a permitted submission; reject a different teacher's submission. Verify stored final grade is unchanged until explicit save; confirm the policy and send email only for an eligible saved grade.
- Open grading criteria; test 100% total, invalid totals, one and multiple criteria, and read-only criteria on tasks with academic records. Do not edit production grades for testing.
- Sign in as a student; ensure only their task results appear and zero is not confused with a missing score.
- At desktop and 375px widths, verify sidebar navigation, visible focus, scrollable tables, and no clipped forms.
- Run existing security_contracts.php and check_http.py; run the corrected check_frontend.py. This batch has no database migration.

Legacy teacher_grading.php is not redesigned here; the current grading flow uses grading_system.php. Browser and live database acceptance remain required.
