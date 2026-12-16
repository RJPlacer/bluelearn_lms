# BlueLearn A1.6–A4 development and acceptance

## Scope
A1.6 adds offline security contract tests; A2 consolidates seven already-retired routes and removes the form-submission prototype behavior; A3 adds read-only CLI environment/schema diagnostics; A4 extracts configuration/database and HTTP primitives into `src/app` while preserving existing entrypoints. This is an incremental architecture foundation, not a full MVC conversion. Existing business logic, data, uploads and accepted routes remain intact.

## Local installation
Keep `config/local.php` private. On XAMPP, start Apache and MySQL. For an existing database, use the migrations only if they have not already been applied. For an empty development database, use the consolidated `config/database/schema.sql` (includes migrations 001–004); do not import the historical data dump or reapply migrations to that schema. Schema-only setup does not seed accounts, appearance settings or sample data. Use the established local admin password activation procedure for an existing admin record. Never publish credentials or database exports.

From PowerShell at the project root:

```powershell
python scripts/setup_local.py
# Optional on a fresh clone: python scripts/setup_local.py --apply --create-config
& "E:\xampp\php\php.exe" tests/security_contracts.php
& "E:\xampp\php\php.exe" scripts/check_environment.php --db
python scripts/check_http.py
```

CLI diagnostics verify schema column presence only, not all constraints or live authorization. CLI PHP settings can differ from Apache's PHP settings. Ensure fileinfo, gd, zip, mysqli, openssl and session are enabled. For 20 MB attachments, use upload_max_filesize >= 20M and post_max_size > 20M (e.g. 24M); restart Apache after changes. The installer does not change php.ini.

## Manual acceptance (use disposable local test accounts and dummy files)
- Login/logout: teacher, student and administrator; denied role switches, invalid CSRF, expired sessions and blocked users.
- Registration/recovery: verified account, expired/replayed tokens, role separation, no email/username leakage.
- Courses/lessons/tasks: two teachers, two courses, two students with different enrollments; verify ownership, enrollment, task publication, deadlines and duplicate submission prevention.
- Grades: valid scores, out-of-range scores, incomplete and ambiguous results; verify no cross-course or cross-student data.
- Messaging: only eligible peers, cross-role and XSS checks; announcements: owner edit/delete and legacy read-only.
- Files: valid and invalid formats, direct HTTP access denied (403), unauthorized attachment ID rejected, authenticated downloads work, no upload of executable content, storage remains inside project. Test `storage/private` and legacy academic directories with harmless unique dummy files and delete only those test files afterward.
- Admin: separate admin login, block/unblock, reporting, logo and slideshow changes; teachers/students denied admin operations.
- Confirm `src/app`, `tests`, `scripts`, `config`, `.git`, private storage and legacy academic attachment paths are not publicly accessible. Use a harmless test path; expect 403 for a known existing file. No production data in tests.
- A1.5: rotate exposed credentials, make repository private, validate tracked files and all remote refs/history. A local cleanup is not proof of remote removal. Do not publish until reviewed.

## Architecture
`config/bootstrap.php` remains a compatibility entrypoint. `src/app/Infrastructure/Config.php` handles config lookup and `Database.php` handles connection construction. `src/app/Support/Http.php` supplies shared output escaping and abort behavior; existing helper function names remain compatible. `src/app/Support/LegacyRoutes.php` centralizes retired endpoints. Feature-specific security and route modules stay under `src/pages` to avoid breaking file paths. Future refactors can extract services/repositories with per-feature integration tests, not wholesale move or rewrite the application.
