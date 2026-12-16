#!/usr/bin/env python3
"""Static B8 checks; does not authenticate or make database requests."""
from pathlib import Path
import sys
root=Path(__file__).resolve().parents[1]
errors=[]
shared_portal_views={'account_settings.php':'AccountSettings.php', 'teacher_account_settings.php':'AccountSettings.php', 'student_tasks.php':'StudentTasks.php', 'review_submissions.php':'TeacherPage.php'}
for name in ['account_settings.php', 'teacher_account_settings.php', 'announcements.php', 'view_students.php', 'review_submissions.php', 'student_tasks.php', 'index.php', 'about.php', 'contact_us.php', 'login.php', 'teacher_login.php', 'registration.php', 'teacher_registration.php', 'verify_email.php', 'admin_security.php']:
    p=root/'src/pages'/name
    s=p.read_text(encoding='utf-8-sig')
    if name in ('login.php','teacher_login.php'):
        assert 'SignIn.php' in s
        s=(root/'src/app/Views/SignIn.php').read_text(encoding='utf-8')
    if name in shared_portal_views:
        assert shared_portal_views[name] in s or (name=='review_submissions.php' and 'SubmissionReview.php' in s)
        view=(root/'src/app/Views'/shared_portal_views[name]).read_text(encoding='utf-8')
        if not all(marker in view for marker in ('visual-system.css','bl-ui bl-portal','bl-portal-content')):
            errors.append(name+': shared portal layout missing')
        continue
    if name in ('registration.php','teacher_registration.php','verify_email.php'):
        if name != 'verify_email.php':
            assert 'Registration.php' in s
            s=(root/'src/app/Views/Registration.php').read_text(encoding='utf-8')
        if not all(marker in s for marker in ('registration.css','visual-system.css','bl-account-entry','bl-skip')):
            errors.append(name+': responsive account entry layout missing')
        continue
    if 'TeacherPage.php' in s:
        s=(root/'src/app/Views/TeacherPage.php').read_text(encoding='utf-8')
    if 'b8-responsive.css' not in s or not any(marker in s for marker in ('bl-b8-', 'bl-account-settings', 'bl-teacher-page')):errors.append(name+': missing B8 stylesheet or marker')
for name in ['account_settings.php', 'teacher_account_settings.php', 'announcements.php', 'view_students.php', 'review_submissions.php', 'student_tasks.php']:
    s=(root/'src/pages'/name).read_text(encoding='utf-8-sig')
    if name in shared_portal_views:
        view=(root/'src/app/Views'/shared_portal_views[name]).read_text(encoding='utf-8')
        if 'bl_session_guard' not in s or 'bl_visual_sidebar' not in view or 'visual-system.js' not in view or 'bl-skip' not in view:errors.append(name+': role or accessibility contract missing')
    elif 'TeacherPage.php' in s:
        view=(root/'src/app/Views/TeacherPage.php').read_text(encoding='utf-8')
        if 'bl_session_guard' not in s or 'bl_visual_sidebar' not in view or 'visual-system.js' not in view or 'bl-skip' not in view:errors.append(name+': role or accessibility contract missing')
    elif 'bl_session_guard' not in s or 'b8-accessibility.js' not in s:errors.append(name+': role or accessibility contract missing')
for rel in ('src/app/.htaccess','storage/.htaccess'):
    if 'Require all denied' not in (root/rel).read_text():errors.append(rel+': private guard missing')
for rel in ('src/css/b8-responsive.css','src/js/b8-accessibility.js'):
    if not (root/rel).is_file():errors.append(rel+': missing')
if 'BlueLearn B8: unified component hardening' not in (root/'src/css/bluelearn-ui.css').read_text():errors.append('Unified CSS marker missing')
for e in errors:print('FAIL:',e)
print('B8 static contracts:', 'PASS' if not errors else 'FAIL', '; browser acceptance still required')
sys.exit(bool(errors))
