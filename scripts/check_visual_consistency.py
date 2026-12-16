#!/usr/bin/env python3
"""Check shared navigation and sign-in markup; no database or network access."""
import argparse, json, re, subprocess
from html.parser import HTMLParser
from pathlib import Path
from xml.etree import ElementTree

ROOT = Path(__file__).resolve().parents[1]
p = argparse.ArgumentParser(description=__doc__)
p.add_argument("--php", default="php")
a = p.parse_args()

def php(code):
    return subprocess.check_output([a.php, "-r", code], cwd=ROOT, encoding="utf-8")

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
assert "review_submissions.php" in by_role[0] and "teacher_content.php" not in by_role[0]
assert "student_enrolled_courses.php" not in by_role[0] and "teacher_courses.php" not in by_role[1]
icons = ElementTree.parse(ROOT/"src/images/portal-icons.svg")
icon_ids = {icon.get("id") for icon in icons.findall("{http://www.w3.org/2000/svg}symbol")}
expected_badges = {
    "teacher": {"messages", "notifications", "students", "announcements", "reviews"},
    "student": {"messages", "notifications"},
    "admin": {"accounts"},
}
role_routes = (("teacher","teacher_courses.php"),("student","home.php"),("admin","admin_dashboard.php"))
for (role,route), role_groups in zip(role_routes, groups, strict=True):
    source=php("require 'src/app/Views/PortalChrome.php'; bl_visual_sidebar("+json.dumps(role)+","+json.dumps(route)+");")
    nav=Markup(source)
    active=[d for d in nav.attrs("a") if d.get("aria-current")=="page"]
    assert len(active)==1 and active[0]["href"]==route
    assert any(d.get("class")=="bl-v-nav-toggle" for d in nav.attrs("button"))
    assert {d.get("data-bl-nav-section") for d in nav.attrs("details")} == set(role_groups)
    assert {d["data-bl-count"] for d in nav.attrs("span") if "data-bl-count" in d} == expected_badges[role]
    assert all(use["href"].split("#")[-1] in icon_ids for use in nav.attrs("use"))
print("PASS: role-specific navigation, active links, disclosures, count badges and local icons")

dashboard = php(
    "function bl_auth_csrf(){return 'fixture-token';} "
    "$me=['role'=>'teacher','username'=>'Teacher']; $portalRole='teacher'; $portalDirectory=false; "
    "$portalCourses=$portalAnnouncements=[]; $totalCourses=0; $currentPage=$totalPages=1; "
    "require 'src/app/Views/PortalOverview.php';"
)
tool_cards = dict(re.findall(r'<a class="bl-card bl-tool-card" href="([^"]+)">(.*?)</a>', dashboard, re.S))
expected_tool_icons = {
    "teacher_courses.php": "book-open", "view_students.php": "users",
    "teacher_grade_courses.php": "graduation-cap", "review_submissions.php": "clipboard-list",
    "teacher_message.php": "message-square", "announcements.php": "megaphone",
}
assert tool_cards.keys() == expected_tool_icons.keys()
for route, icon in expected_tool_icons.items():
    card = Markup(tool_cards[route])
    assert icon in icon_ids and card.attrs("use") == [{"href": "../images/portal-icons.svg#" + icon}]
    assert not card.attrs("img"), route
print("PASS: all teaching tools use the shared portal symbols")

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

homepage = Markup((ROOT/"src/pages/index.php").read_text(encoding="utf-8"))
home_header = Markup(php("require 'src/app/Views/PortalChrome.php'; bl_visual_public_header('index.php');"))
destination_links = [link.get("href") for link in homepage.attrs("a") + home_header.attrs("a")]
for login_route in ("login.php", "teacher_login.php", "admin_login.php"):
    assert destination_links.count(login_route) == 1, login_route
assert destination_links.count("#portals") == 1
assert any(heading.get("id") == "portals" for heading in homepage.attrs("h2"))
print("PASS: homepage portal chooser and one sign-in link per role")

for role, landing in (("student", "registration.php"), ("teacher", "teacher_registration.php")):
    source = php("require 'src/pages/registration_security.php'; $_SESSION=['bl_auth_csrf'=>'fixture-token']; $registrationRole="+json.dumps(role)+"; require 'src/app/Views/Registration.php';")
    doc = Markup(source)
    assert doc.attrs("form")[0]["action"] == "send_verification_code.php"
    fields = {field["name"]: field for field in doc.attrs("input") + doc.attrs("select") if "name" in field}
    assert fields["select_role"]["value"] == role and fields["csrf_token"]["value"] == "fixture-token"
    expected = {"username", "email", "password", "c_password", "select_role", "csrf_token"}
    if role == "teacher":
        expected |= {"fname", "mname", "lname", "gender", "birth_date", "phone"}
        age, = (field for field in doc.attrs("input") if field.get("id") == "age")
        assert "readonly" in age and "name" not in age and "data-bl-age" in age
        assert any(label.get("for") == "age" for label in doc.attrs("label"))
        assert any(script.get("src") == "../js/birth-date-age.js" for script in doc.attrs("script"))
    else:
        assert not any(field.get("id") == "age" for field in doc.attrs("input"))
    assert fields.keys() == expected
    assert all(field["id"] in {label.get("for") for label in doc.attrs("label")} for field in fields.values() if field.get("type") != "hidden")
    assert "Registration.php" in (ROOT/"src/pages"/landing).read_text(encoding="utf-8")
print("PASS: registration field names, role, CSRF and visible input labels")

for name in ("PortalOverview","CourseWorkspace","Assessment","Messaging","AcademicCalendar","MyGrades","ResourceLibrary","Quizzes","StudentPlanner","StudentProgress","StudentTasks","AdminDashboard","ReportsAnalytics","CourseModules","LearningNotifications","ContentWorkspace","AccountSettings","TeacherPage"):
    path=ROOT/"src/app/Views"/(name+".php")
    if not path.exists():continue
    text=path.read_text(encoding="utf-8")
    assert "visual-system.css" in text and ("bl_visual_sidebar" in text or "LearningNavigation.php" in text),name
for name in ("index","about","contact_us","forgot_password","student_forgot_password","rst_pass","student_rst_pass","reset_password","student_reset_password","verify_email","create_new_stud_pass","admin_security"):
    assert "visual-system.css" in (ROOT/"src/pages"/(name+".php")).read_text(encoding="utf-8"),name
for name in ("announcements","view_students","create_new_password"):
    source=(ROOT/"src/pages"/(name+".php")).read_text(encoding="utf-8")
    assert "TeacherPage.php" in source and "bl_session_guard" in source and "bl_teacher_page_start" in source,name
for controller, view in (("review_submissions", "SubmissionReview"), ("edit_task", "TaskEditor")):
    route = (ROOT/"src/pages"/(controller+".php")).read_text(encoding="utf-8")
    content = (ROOT/"src/app/Views"/(view+".php")).read_text(encoding="utf-8")
    assert "bl_session_guard" in route and view+".php" in route
    assert "TeacherPage.php" in content and "bl_teacher_page_start" in content
print("PASS: modern, legacy, public, registration and recovery layout coverage")

for role,route,photo,password in (
    ("student","account_settings.php","myfile","create_new_stud_pass.php"),
    ("teacher","teacher_account_settings.php","custom-file-input","create_new_password.php"),
):
    controller=(ROOT/"src/pages"/route).read_text(encoding="utf-8")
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
    assert all(any(i.get("name")==key and "disabled" in i for i in inputs) for key in ("fname","mname","lname","number","birth_date"))
    age, = (field for field in inputs if field.get("id") == "age")
    assert "readonly" in age and "name" not in age and "data-bl-age" in age
    assert any(script.get("src") == "../js/birth-date-age.js" for script in doc.attrs("script"))
    assert not any(i.get("type")=="password" for i in inputs)
    assert any(a.get("href")==password for a in doc.attrs("a"))
    assert "&lt;Fixture&gt;" in source and "<Fixture>" not in source
    active=[a for a in doc.attrs("a") if a.get("aria-current")=="page"]
    assert len(active)==1 and active[0]["href"]==route
print("PASS: shared profile settings, correct role routes, escaped data, protected forms and locked fields")
