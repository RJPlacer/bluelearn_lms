# BlueLearn LMS

**A web-based learning management system for students, teachers, and administrators.**

![PHP](https://img.shields.io/badge/PHP-Backend-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Frontend-F7DF1E?logo=javascript&logoColor=black)
![Status](https://img.shields.io/badge/Status-In%20Development-2563EB)

BlueLearn brings course management, learning materials, assessments, communication, and academic reporting together in one platform. It is designed for educational institutions and uses a role-based interface with responsive layouts.

## Features

| Students | Teachers | Administrators |
| --- | --- | --- |
| Browse and enroll in courses | Create and manage courses | Manage accounts and access |
| Access lessons and attachments | Publish lessons and assignments | Block and unblock accounts |
| Submit assignments and view grades | Review submissions and record grades | Manage platform branding and slideshows |
| Plan learning activities and track lesson completion | Create question banks and publish quizzes | View reports and analytics |
| Take quizzes and view scores | Review quiz results and provide assignment feedback | Monitor academic activity |
| Read announcements and exchange messages | Publish announcements and exchange messages | Maintain administrative settings |

Quiz scores are separate from course/final grades. Lesson completion is self-reported. Assignment feedback is append-only.

## Technology stack

- **Backend:** PHP with MySQL/MariaDB (MySQLi)
- **Frontend:** HTML, CSS and JavaScript
- **Web server:** Apache (XAMPP supported)
- **Email and PDF:** PHPMailer and TCPDF
- **Development tooling:** Python 3 and PHP CLI

## Getting started

### Prerequisites

- Apache 2.4 with project `.htaccess` rules enabled
- PHP 8.2+ with MySQLi, cURL, fileinfo, GD, mbstring, ZIP, OpenSSL and session support
- MySQL or MariaDB
- Composer 2
- Python 3.10+ for local setup and validation scripts
- Git

### Local installation (Windows / XAMPP)

1. Clone the project into your XAMPP document root. The folder name below matches the default URLs used by the validation scripts.

   ```powershell
   cd E:\xampp\htdocs
   git clone https://github.com/RJPlacer/bluelearn_lms.git bluelearnlms
   cd bluelearnlms
   composer install --no-interaction --prefer-dist
   python scripts/setup_local.py --apply --create-config
   ```

   Composer installs the locked TCPDF 7 compatibility layer and prepares its font metrics automatically. The first install needs access to Packagist and GitHub. If preparation fails, run `composer pdf-fonts` from the project root before using PDF reports; do not enable direct HTTP access to `dependencies/`.

   Adjust the XAMPP path for your installation. The setup script creates required runtime directories and a private configuration template; it does not change the database.

2. Start Apache and MySQL from the XAMPP Control Panel.

3. Create a development database (for example, `lmsdb`) in phpMyAdmin and import [config/database/schema.sql](config/database/schema.sql) into the empty database. **This is the only SQL file required for a fresh install.** It already includes migrations 001–010.

   For an existing database, back it up and apply only outstanding migrations from [config/database/migrations](config/database/migrations), in numerical order. If an earlier import stopped on a duplicate column, back up that database and retry the affected migration with the updated file. Migrations 003, 004, 005 and 010 add missing columns, indexes and constraints without replacing existing ones.

   Apply migration 011 before deploying the submission review and notification pages to an existing installation. The migration adds four tables and can be rerun. Existing submissions, attachments, feedback, scores and enrollments stay in their original tables. Notices begin with new activity after rollout. Earlier submissions and feedback are available in Review submissions and My grades.

   Apply migration 012 to add quiz deadlines, timed quiz starts, and estimated lesson and task durations. Existing quizzes keep their current availability unless a teacher sets a deadline.

   Apply migration 013 to enable questions written directly in quiz drafts. Existing quiz questions and question bank references are preserved.

4. Edit `config/local.php` using [config/local.example.php](config/local.example.php) as a reference. Set the database host, port, name, user and password. Configure SMTP with your own credentials if email verification and password recovery are required. Never commit the local configuration.

5. Open the application:

   - Home: `http://localhost/bluelearnlms/src/pages/index.php`
   - Student login: `http://localhost/bluelearnlms/src/pages/login.php`
   - Teacher login: `http://localhost/bluelearnlms/src/pages/teacher_login.php`
   - Admin login: `http://localhost/bluelearnlms/src/pages/admin_login.php`

**First-run note:** The schema contains no seeded accounts or sample records. Register test users through the application. Administrator access requires an existing, authorized admin record; the CLI password-reset tool only activates an existing administrator and does not create one. Use a disposable database for development and testing.

## Project structure

```text
bluelearnlms/
├── config/           # Bootstrap, configuration and database schema/migrations
├── docs/             # Development notes and acceptance criteria
├── scripts/          # Local setup, diagnostics and validation
├── src/
│   ├── app/          # Infrastructure, learning, reports, support and views
│   ├── pages/        # Application routes and role-specific workflows
│   ├── css/          # Styles and responsive design system
│   ├── js/           # Client-side behavior
│   └── images/       # Packaged interface assets
├── storage/          # Protected runtime storage (private files ignored)
├── uploads/          # Runtime branding storage
├── tests/            # Security and frontend contract tests
└── dependencies/    # Generated by Composer from composer.lock
```

## Validation

From the project root, with Apache and MySQL running where required:

```powershell
php tests/security_contracts.php
php tests/frontend_contracts.php
php scripts/check_environment.php --db
php scripts/check_frontend_media.php
python scripts/check_http.py
python scripts/check_frontend.py
python -B scripts/check_c1_11.py --history --live
composer audit --locked
composer pdf-fonts
```

For the optional multi-page report content check, install Poppler (including `pdftotext`) and run `python -B scripts/check_c1_11_pdf.py`. The CI regression job runs this check automatically.

If PHP is not on PATH, use the full path to your PHP executable. Run learning-feature checks individually, for example:

```powershell
python scripts/check_c1_1.py --php "E:\xampp\php\php.exe"
python scripts/check_c1_2.py --php "E:\xampp\php\php.exe"
python scripts/check_c1_3.py --php "E:\xampp\php\php.exe"
python scripts/check_c1_4.py --php "E:\xampp\php\php.exe"
python scripts/check_c1_5.py --php "E:\xampp\php\php.exe"
```

Automated checks do not replace authenticated browser testing, live MySQL verification, accessibility review or mobile acceptance.

## Development documentation

| Milestone | Documentation |
| --- | --- |
| Security and architecture | [A1.6–A4](docs/A1_6_TO_A4_ACCEPTANCE.md) |
| Frontend restoration | [A4.1–A4.4](docs/A4_1_TO_A4_4_ACCEPTANCE.md) |
| Unified UI and dashboards | [B1](docs/B1_DESIGN_SYSTEM.md) · [B2](docs/B2_ADMIN_DASHBOARD.md) · [B3](docs/B3_PORTAL_OVERVIEWS.md) |
| Academic workflows | [B4](docs/B4_COURSE_WORKSPACE.md) · [B5](docs/B5_ASSESSMENT.md) |
| Messaging, analytics and accessibility | [B6](docs/B6_MESSAGING.md) · [B7](docs/B7_REPORTS_ANALYTICS.md) · [B8](docs/B8_ACCESSIBILITY.md) |
| Learning planner and progress | [C1.1](docs/C1_1_LEARNING_PLANNER.md) · [C1.2](docs/C1_2_LESSON_PROGRESS.md) |
| Quizzes and scoring | [C1.3](docs/C1_3_QUIZZES.md) · [C1.4](docs/C1_4_QUIZ_SCORING.md) |
| Assignment feedback | [C1.5](docs/C1_5_ASSIGNMENT_FEEDBACK.md) |
| Academic calendar | [C1.6](docs/C1_6_ACADEMIC_CALENDAR.md) |
| Learning resources | [C1.7](docs/C1_7_LEARNING_RESOURCES.md) |
| Course modules and learning paths | [C1.8](docs/C1_8_COURSE_MODULES.md) |
| Notifications and reminders | [C1.9](docs/C1_9_LEARNING_NOTIFICATIONS.md) |
| Integration and regression | [C1.10](docs/C1_10_INTEGRATION_ACCEPTANCE.md) |
| System audit and stabilization | [C1.11](docs/C1_11_SYSTEM_AUDIT.md) |
| Advanced course content management | [C2.1](docs/C2_1_CONTENT_MANAGEMENT.md) |

## Security and privacy

- Keep credentials, private configuration, database exports, student records, and runtime uploads out of version control.
- Preserve Apache access restrictions for configuration, internal modules, scripts, tests and private storage.
- Use dedicated database credentials, HTTPS and secure production configuration before deployment.
- Verify role boundaries, course ownership, enrollment, CSRF protection and attachment authorization using disposable test accounts.
- Review remote repository history and rotate any previously exposed credentials before public distribution.

Do not post vulnerabilities containing sensitive information in public issues.

## Project status and licensing

BlueLearn LMS is under active development. Teachers use Review submissions for task scores and feedback, Gradebook for final grades, and course Content for publication and editing. Students use My grades for submission receipts, scores, and feedback. C2.1 adds the teacher content workspace, publication, revisions, safe duplication and course archiving. Existing installations require migration 010 before using the new build. C1.11 adds dependency locking, repository cleanup, access restrictions and regression checks. C1.11 dependency remediation uses the TCPDF 7 compatibility layer backed by tc-lib-pdf. The cloud dependency and synthetic-report checks are recorded in the [C1.11 audit](docs/C1_11_SYSTEM_AUDIT.md); XAMPP acceptance and SMTP delivery remain manual release gates.

No project-wide license is currently specified. Composer packages retain their published licenses. See [PHPMailer](https://packagist.org/packages/phpmailer/phpmailer) and [TCPDF](https://packagist.org/packages/tecnickcom/tcpdf).

Maintained by [RJPlacer](https://github.com/RJPlacer).
