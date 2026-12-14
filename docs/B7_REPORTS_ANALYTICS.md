# B7 — Administrator reports and analytics

New authenticated GET `src/pages/admin_reports.php`. Read-only school-wide aggregate queries; no database migration or new dependency. Existing PDF endpoint and its POST/CSRF controls are unchanged. Course search uses SQL LIKE with bound parameters; `%` and `_` are wildcard characters. Pages show 25 matching courses. Aggregate counts are school-wide, not filtered by the course search; queries are separate, so simultaneous changes can temporarily produce differences across cards.

Submission statistics count existing student/task pairs within existing enrolled courses. Duplicate pairs take precedence over score validity; null scores are pending, out-of-range or unusable maxima are invalid for scored pairs, and valid zero scores count. No final-grade averages, attendance or assignment completion rates are inferred from legacy records. The task PDF still includes its legacy task-level grade field. New reports do not list student names or contact details.

## Acceptance
- Sign in as admin and open Reports & analytics. Check empty and populated datasets, search, pagination, mobile table scrolling, refresh, and PDF selection. Use authorized test data only.
- Signed-out, teacher and student sessions must not see reports; direct access to the app helper/view must be denied. POST to the new read-only page as admin must return 405.
- Verify counts with known test records including duplicate enrollments, duplicate submissions, zero, null and invalid scores; verify legacy PDF requests still require CSRF.
- Run `python scripts/check_frontend.py`, `python scripts/check_http.py`, and `php tests/security_contracts.php` with the local PHP executable. B6 migration 005 is separate and not required for these analytics.
