# C1.11 system audit

The C1.11 working tree changes cover repository cleanup, the PHP dependency installation, targeted frontend repairs and additional validation. C2.1 depends on acceptance of this baseline. See the follow-up below for the PDF dependency remediation and its separate verification results.

## Changes

| Area | Changes |
| --- | --- |
| Repository | Removed the stray `tatus` file, a tracked Python cache, the empty `verify_admin`, four unreferenced HTML prototypes and the unused jQuery asset. The documented B1 design preview and existing application assets were retained. |
| Dependencies | Replaced independently bundled mailer and PDF trees, the standalone TCPDF 6.4.4 copy, vendor demos and build utilities with `composer.json` and `composer.lock`. `dependencies/` is the generated Composer directory. |
| Access restrictions | Apache disables directory listing and direct access to Composer metadata, dependencies, internal PHP includes, development output and legacy upload locations. Branding images continue through the existing image routes and public branding directory. |
| Authentication and UI | Teacher sign-in links to teacher registration. Login fields and password visibility controls have accessible names. The homepage slideshow has labeled keyboard-operable controls and honors reduced motion. Both account settings pages share the profile-edit toggle and disable the editable fields again when editing is turned off. |
| Branding and reporting | Pages use the shared image fallback when the database has no logo. The report route keeps its administrator and CSRF checks, renders escaped report data in the shared PDF module and marks the PDF response private and non-cacheable. |
| Checks | Added the C1.11 runner, aggregate read-only SQL diagnostics, a disposable migration comparison, mail/PDF fixtures and GitHub Actions jobs. The public frontend checker now fetches each asset once. |

## Confirmed results

| Check | Result |
| --- | --- |
| Offline and Apache regression | PHP lint passed for 164 application and test files. C1.1–C1.10, the B8 contracts, public asset checks and nine additional Apache denial checks passed. |
| Database diagnostics | All 11 aggregate checks returned zero on the configured local schema. No migration was applied to it. |
| Disposable MariaDB 10.4.32 | Fresh schema and migrations 001–009 produced matching columns, indexes, keys and referential actions. The existing announcement fixture survived the upgrade. |
| Authenticated HTTP fixtures | Two teachers, two students and one administrator exercised login, session renewal, role and course boundaries, enrollment, CSRF, report generation and blocked-session revocation on a disposable database. |
| Dependency checks | The locked libraries loaded, generated three sample report PDFs and prepared a synthetic email. The online Composer audit was unable to reach Packagist. The GitHub Actions jobs have yet to run remotely. |

## Dependencies

| Dependency | Before | C1.11 decision |
| --- | --- | --- |
| PHPMailer | 6.8.0 loaded through the old autoloader, with a separate unused 6.6.5 tree | Locked 7.5.0. The SMTP factory and MIME generation were exercised with synthetic configuration. SMTP delivery requires a configured test mailbox. LGPL-2.1-only. |
| TCPDF | 6.5.0 loaded by the admin report route, with an unused 6.4.4 copy | Originally locked 6.11.4 as an interim upgrade. The follow-up locks 7.0.33, backed by tc-lib-pdf 8.93.0, outside the affected range of GHSA-w76r-cf73-c2vx. The compatibility layer preserves the current report API. LGPL-3.0-or-later. |
| jQuery | 3.7.1 used only by the profile editing toggle | Its two callers now use the shared native browser script. |
| External UI assets | Google Fonts and Font Awesome Kit | Existing font stacks and font fallbacks remain in use. The kit is externally served and its version is not pinned by this checkout. |

Sources [PHPMailer package and version](https://packagist.org/packages/phpmailer/phpmailer), [PHPMailer security policy](https://github.com/PHPMailer/PHPMailer/security), [TCPDF security policy](https://github.com/tecnickcom/TCPDF/security), [TCPDF advisories](https://packagist.org/packages/tecnickcom/tcpdf/advisories), [jQuery supported branches](https://jquery.com/support/).

## Application and database audit

- Review findings were based on the local application routes and Git refs. The local history scan reports paths and categories, and does not print matched values. Older acceptance notes document credential exposure before the sanitized release. Rotate any still-active credentials cited in that earlier review and check remote refs and prior public copies before release. The local scan does not establish remote deletion or rotation status.
- Login, recovery, course ownership, enrollment, submission, grading, quiz, messaging, announcements, branding and report routes reuse prepared statements or fixed SQL for their respective workflows. Session fingerprints, session expiry, admin checks and per-course guards remain in their existing entry points.
- Numbered migrations remain 001–009. The diagnostics return counts for duplicate course codes and academic relationships, orphaned submissions, role mismatches and inconsistent assessment links. Legacy duplicate risks remain because several relationships lack a schema-level uniqueness constraint. Existing write paths serialize the relevant operations and read paths handle ambiguous legacy records. The old `final_grades.course_id` foreign key targets a non-unique index, so deployments on MySQL versions that restrict these keys need a separate verified migration.
- No C1.11 schema change is required. This phase did not alter the configured database's schema or academic data. Upgrade parity can be tested using the disposable MariaDB script below.

## PowerShell verification

```powershell
Set-Location E:\xampp\htdocs\bluelearnlms
composer install --no-interaction --prefer-dist
composer validate --no-check-publish
composer pdf-fonts
composer audit --locked
python -B scripts/check_c1_11.py --php E:\xampp\php\php.exe --history
python -B scripts/check_c1_11.py --php E:\xampp\php\php.exe --history --live --base http://127.0.0.1/bluelearnlms
git -c core.safecrlf=false diff --check
```

Run the next command against a separate disposable MariaDB instance on the specified loopback port. The script imports both schema paths into uniquely named schemas that it creates and removes.

```powershell
python -B scripts/check_c1_11_schema.py --mysql E:\xampp\mysql\bin\mysql.exe --port 34119
```

## Manual acceptance

| Area | Check with disposable accounts |
| --- | --- |
| Authentication | Student, teacher and admin sign-in, role-appropriate registration, verification, recovery and sign-out. Confirm blocked accounts lose access and expired sessions are rejected. |
| Courses and assessments | Verify course creation, enrollment, lesson and assignment authoring, uploads, submission, grading, quiz publication and submission, and teacher/student course isolation. |
| Learning tools | Check planner, progress completion and undo, assignment feedback history, calendar filters, resource downloads, module visibility and deadline reminders. |
| Communication and administration | Check messaging, announcements, account management, branding upload, no-logo fallback and all three admin PDF reports. |
| Desktop, tablet and mobile | Review role dashboards and tables at 1440, 768 and 390 CSS pixels. Tab through navigation and forms, use the slideshow with the keyboard and reduced motion, and check browser errors and horizontal overflow. |
| Production acceptance | Verify SMTP delivery, install and audit the locked PDF dependency, check hosting access restrictions and record credential rotation and remote history review. |

Recommended commit message

```text
Stabilize BlueLearn C1.11 with locked dependencies and regression checks
```

## C1.11 follow-up: PDF dependency remediation (2026-12-15)

The published [TCPDF advisory GHSA-w76r-cf73-c2vx](https://github.com/tecnickcom/TCPDF/security/advisories/GHSA-w76r-cf73-c2vx) affects versions before 7.0.0. Composer confirmed one advisory against the old lock, then resolved TCPDF 7.0.33 and its maintained tc-lib-pdf 8.93.0 engine with PHP 8.2 as the resolution platform. The compatibility layer is a transitional choice to preserve the existing report API; it is not a claim that the legacy TCPDF package is independently maintained.

- Composer's install/update hooks prepare core font metrics with the upstream [font builder](https://github.com/tecnickcom/tc-lib-pdf-font/blob/4.13.0/README.md#bulk-conversion). The builder pins its font mirror to 2.5.0 and verifies font-family license terms. The generated fonts and nested tools stay under the ignored, HTTP-denied `dependencies/` directory. No runtime network download or font generation occurs during report requests.
- The report HTML now specifies equal column widths to retain the original layout instead of allowing the new engine to shrink columns to their contents. Existing escaping, admin/CSRF guards, filename and private cache headers remain intact.
- The new Poppler-based test checks blank and multi-page reports for all three types. It validates every one of 65 synthetic rows, accented names, literal escaped markup, and pagination. This supplements the PDF signature and synthetic email checks.
- The project still requires PHP 8.2+; the runtime checks now include cURL and mbstring. The cloud test environment used PHP 8.4.28 and Composer 2.11.4, not the deployed XAMPP runtime.

| Follow-up verification | Result |
| --- | --- |
| Composer validate and locked install | PASS (existing no project license metadata warning); the install hook rebuilt 71 fonts, zero conversion errors or skipped families. |
| Composer audit --locked | PASS, no known security vulnerability advisories reported on 2026-12-15. |
| C1.11 offline regression | PASS, 166 PHP files linted, repository hygiene clean for the shallow sanitized checkout; C1.1–C1.10 and B8 contracts passed. This is not a complete remote history audit. |
| PDF text and page checks | PASS, 15 checks across students/courses/tasks with all 65 synthetic rows in each and blank reports. Visual comparison showed the original table layout was retained after fixing widths. |
| SMTP | Synthetic MIME preparation and certificate-validation contract passed; real delivery remains unverified. |
| Local XAMPP | Pending manual acceptance on Windows, including real SMTP delivery and authenticated browser workflows against a disposable database. The cloud MariaDB server could not start its Unix socket (operation not permitted), so the earlier disposable MariaDB/HTTP results were not independently rerun. |

For a developer workstation, run `composer install --no-interaction --prefer-dist`, `composer audit --locked` and the C1.11 checks above. The optional additional text test requires Poppler on PATH:

```powershell
python -B scripts/check_c1_11_pdf.py --php E:\xampp\php\php.exe
```

No schema change, live migration, automatic credential rotation, Git commit or push is needed for this follow-up.
