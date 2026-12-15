#!/usr/bin/env python3
"""Check shared navigation and sign-in markup; no database or network access."""
import argparse, json, re, subprocess
from html.parser import HTMLParser
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
p = argparse.ArgumentParser(description=__doc__)
p.add_argument("--php", default="php")
a = p.parse_args()

def php(code):
    return subprocess.check_output([a.php, "-r", code], cwd=ROOT, text=True)

class Markup(HTMLParser):
    def __init__(self, source):
        super().__init__()
        self.tags = []
        self.feed(source)
    def handle_starttag(self, tag, attrs):
        self.tags.append((tag, dict(attrs)))
    def attrs(self, tag):
        return [d for name, d in self.tags if name == tag]

groups = json.loads(php("require 'src/app/Views/PortalChrome.php'; echo json_encode(array_map('bl_visual_groups',['teacher','student','admin']));"))
by_role = [set(url for group in data.values() for url in group) for data in groups]
for urls in by_role:
    for url in urls:
        assert (ROOT/"src/pages"/url.split("#")[0]).is_file(), url
assert "teacher_courses.php" in by_role[0] and "student_enrolled_courses.php" in by_role[1]
assert "admin_dashboard.php" in by_role[2] and "admin_dashboard.php" not in by_role[0] | by_role[1]
assert "teacher_content.php" in by_role[0] if (ROOT/"src/pages/teacher_content.php").is_file() else "teacher_content.php" not in by_role[0]
assert "student_enrolled_courses.php" not in by_role[0] and "teacher_courses.php" not in by_role[1]
for role,route in (("teacher","teacher_courses.php"),("student","home.php"),("admin","admin_dashboard.php")):
    source=php("require 'src/app/Views/PortalChrome.php'; bl_visual_sidebar("+json.dumps(role)+","+json.dumps(route)+");")
    nav=Markup(source)
    active=[d for d in nav.attrs("a") if d.get("aria-current")=="page"]
    assert len(active)==1 and active[0]["href"]==route
    assert any(d.get("class")=="bl-v-nav-toggle" for d in nav.attrs("button"))
print("PASS: complete role-specific navigation, real routes and active links")
for role in ("student","teacher","admin"):
    source=php("function bl_auth_csrf(){return 'fixture-token';} $loginRole="+json.dumps(role)+"; require 'src/app/Views/SignIn.php';")
    doc=Markup(source)
    form=doc.attrs("form")
    assert len(form)==1 and form[0]["method"]=="post"
    assert form[0]["action"]==("admin_login.php" if role=="admin" else "checkAccount.php")
    fields={d.get("name"):d for d in doc.attrs("input") if d.get("name")}
    assert fields["csrf_token"]["value"]=="fixture-token"
    assert fields["password"]["type"]=="password" and fields["username"]["autocomplete"]=="username"
    assert "portal" not in fields if role=="admin" else fields["portal"]["value"]==role
    links={d.get("href") for d in doc.attrs("a")}
    assert {"index.php","login.php","teacher_login.php","admin_login.php"}-{form[0]["action"],"login.php" if role=="student" else "teacher_login.php" if role=="teacher" else "admin_login.php"} <= links
    if role=="teacher":assert {"teacher_registration.php","forgot_password.php"}<=links
    if role=="student":assert {"registration.php","student_forgot_password.php"}<=links
print("PASS: role sign-in endpoints, CSRF, field names, recovery and registration links")
for name in ("PortalOverview","CourseWorkspace","Assessment","Messaging","AcademicCalendar","AssignmentFeedback","ResourceLibrary","Quizzes","StudentPlanner","StudentProgress","AdminDashboard","ReportsAnalytics","CourseModules","LearningNotifications","ContentWorkspace","AccountSettings","TeacherPage"):
    path=ROOT/"src/app/Views"/(name+".php")
    if not path.exists():continue
    text=path.read_text(encoding="utf-8")
    assert "visual-system.css" in text and ("bl_visual_sidebar" in text or "LearningNavigation.php" in text),name
for name in ("index","about","contact_us","registration","teacher_registration","forgot_password","student_forgot_password","rst_pass","student_rst_pass","reset_password","student_reset_password","verify_email","student_tasks" ,"create_new_stud_pass","admin_security"):
    assert "visual-system.css" in (ROOT/"src/pages"/(name+".php")).read_text(encoding="utf-8"),name
for name in ("announcements","view_students","teacher_grading","manage_tasks","create_new_password","edit_customer_page"):
    source=(ROOT/"src/pages"/(name+".php")).read_text()
    assert "TeacherPage.php" in source and "bl_session_guard" in source and "bl_teacher_page_start" in source,name
print("PASS: modern, legacy, public, registration and recovery layout coverage")

for role,route,photo,password in (
    ("student","account_settings.php","myfile","create_new_stud_pass.php"),
    ("teacher","teacher_account_settings.php","custom-file-input","create_new_password.php"),
):
    controller=(ROOT/"src/pages"/route).read_text()
    assert "bl_session_guard" in controller and "bl_backend_profile_photo" in controller and "AccountSettings.php" in controller
    source=php("require 'src/pages/backend_security.php'; require_once 'src/app/Support/Frontend.php'; "
        "$profileRole="+json.dumps(role)+"; $profileRoute="+json.dumps(route)+"; $photoField="+json.dumps(photo)+"; "
        "$me=['username'=>'fixture','email'=>'fixture@example.test','fname'=>'<Fixture>','lname'=>'User','gender'=>'N/A']; "
        "$_SESSION=['bl_auth_csrf'=>'fixture-token']; require 'src/app/Views/AccountSettings.php';")
    doc=Markup(source)
    forms=doc.attrs("form")
    assert forms[0]["action"]==route and forms[0]["enctype"]=="multipart/form-data"
    assert forms[1]["action"]=="update_personal_info.php"
    inputs=doc.attrs("input")
    assert any(i.get("name")==photo and i.get("type")=="file" for i in inputs)
    assert sum(i.get("name")=="csrf_token" and i.get("value")=="fixture-token" for i in inputs)==2
    assert all(any(i.get("name")==key and "disabled" in i for i in inputs) for key in ("fname","mname","lname","number","birth_date","age"))
    assert not any(i.get("type")=="password" for i in inputs)
    assert any(a.get("href")==password for a in doc.attrs("a"))
    assert "&lt;Fixture&gt;" in source and "<Fixture>" not in source
    active=[a for a in doc.attrs("a") if a.get("aria-current")=="page"]
    assert len(active)==1 and active[0]["href"]==route
print("PASS: shared profile settings, correct role routes, escaped data, protected forms and locked fields")
