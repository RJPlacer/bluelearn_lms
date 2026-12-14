# B2 — Administrator dashboard

Uses the B1 components in the existing guarded administrator dashboard. The PHP controller before the original presentation boundary is preserved; no new database queries or write operations are introduced. Account metrics describe only the currently displayed page, not school-wide totals. Existing branding and reporting destinations remain unchanged.

## Local acceptance

- Run `python scripts/check_frontend.py`, `php tests/security_contracts.php` and `python scripts/check_http.py`.
- Open `src/pages/admin_dashboard.php` in a signed-in admin session; check desktop and narrow mobile viewport, visible focus, navigation, and scrolling inside the account table.
- Check search, pagination, block/unblock using disposable test accounts, color save/reset, automatic slideshow, branding management, authorized PDF reports and sign-out. Do not modify real accounts for testing.
- In a signed-out/private browser window, confirm dashboard is not exposed and direct access to `src/app/Views/AdminDashboard.php` is denied.
- Confirm student/teacher sessions cannot access admin features. Confirm public, student, and teacher pages are unchanged.

No database migration, new project directory, new dependency, or Git command is needed. Browser acceptance and credential rotation remain separate.
