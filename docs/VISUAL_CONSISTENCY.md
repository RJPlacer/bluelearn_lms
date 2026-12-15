# BlueLearn — UI consistency pass

This is a presentation-only refinement, separate from C2 feature development. It preserves BlueLearn's navy/blue identity, accepted source workflows, database schema, CSRF tokens, HTTP endpoints, role checks, uploads and reporting. No new runtime package or external font/icon dependency.

## Changes

- Shared teacher/student/administrator navigation with grouped links, active state, compact desktop sidebar and an accessible mobile menu. A C2.1 content link appears only when that route exists.
- A common sign-in layout uses the school's configured logo, visible field labels and password toggle. Existing student/teacher sign-in, registration, recovery and admin sign-in handlers remain unchanged. The public homepage clearly links to all three portals and retains its configurable slideshow.
- Responsive spacing, consistent components, buttons, card borders, content widths, tables and typography applied to modern pages and legacy account, grading, task, announcement and password pages. Legacy color settings are honored where the existing page supplies them.
- The about/contact pages retain their original content and contact form. Registration/recovery forms retain their original fields and validation. Administrator branding and teacher list preferences share the same portal chrome.
- Existing academic actions are not redesigned or moved to different controllers. Legacy forms and upload workflows remain in their original pages, not replaced with mock functionality.

## Installation

Install the design patch matching the local baseline: C1.11 (if no C2.1 source patch) or C2.1 (if `src/pages/teacher_content.php` exists). Do not apply both patches. Back up or commit any current changes before applying. This pass requires **no database migration**; C2.1 separately requires its 010 migration.

```powershell
python -B scripts/check_visual_consistency.py --php E:\xampp\php\php.exe
python -B scripts/check_c1_11.py --php E:\xampp\php\php.exe --history
```

If C2.1 is present also run:

```powershell
python -B scripts/check_c2_1.py --php E:\xampp\php\php.exe
```

## Local visual acceptance

Open the homepage, student login, teacher login and admin login. Test actual sign-in using valid test accounts, and check registration/password-reset navigation (do not enter real secrets in chat). Inspect role overview, course workspace, content workspace if available, learning planner, resource library, calendar, quiz, grades, messages, account settings and admin reports/branding. Try 1440, 768 and 390 CSS px widths. Verify controls remain aligned, all sidebar links are reachable, mobile menu can open/close with keyboard, and wide tables scroll inside containers. Existing branding colors/image uploads should still work. Test an assignment upload, grade view, and report export as a regression spot check.

Cloud checks used PHP 8.4 and disposable MariaDB with synthetic records. The C1.11 and C2.1 baselines passed their existing offline regressions; 53 HTTP page/access checks covered public, registration/recovery, teacher/student workspaces, administrator sign-in/dashboard, branding and reports. C2.1 draft-visibility tests also passed. An actual Chromium render could not launch because the cloud sandbox prohibits the needed Unix socket; no claim of pixel-perfect browser acceptance is made. The static page previews are illustrative renderings based on the actual HTML/CSS, not screenshots of the live Windows site.
