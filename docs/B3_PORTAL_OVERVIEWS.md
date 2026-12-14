# B3 — Student and teacher overview refresh

Scope: home.php, teacher_home.php, student_enrolled_courses.php. Other workflows remain on their existing pages until B4–B8. Uses B1 navy theme rather than legacy per-page colors on these three screens; administrator settings elsewhere are unchanged. The teacher view does not link to administrator-only reports or account restrictions. Existing teacher preferences remain available. Sign out links to the existing confirmation page, which enforces POST/CSRF for logout. Student enrollment uses existing enroll_course.php with CSRF. Queries use the authenticated student ID only, existing enrollment rows and school-wide announcements. Course directory now paginates 12 records; overview retains three. No migrations or Git operations.

## Acceptance

- Sign in as a student; verify overview, course counts, three-course pagination, full directory (12 per page), enrollment with valid/invalid codes, course links, grade/message/settings links, sign-out confirmation.
- Sign in as a teacher; verify course/student/grade/criteria/messages/announcements/preferences links, and that administrator-only actions are not presented.
- Check both dashboards with empty data and long names, narrow mobile widths, keyboard focus and branding/profile images. Use actual accounts only locally.
- Run tests/security_contracts.php, scripts/check_http.py and scripts/check_frontend.py; these do not replace authenticated browser checks.
- Do not publish until remaining data-privacy concerns are addressed. No changes to database records or private storage during install.
