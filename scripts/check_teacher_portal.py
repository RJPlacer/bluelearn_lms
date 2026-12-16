#!/usr/bin/env python3
"""Teacher portal design contracts and optional isolated Chromium integration."""
import argparse
import os
from pathlib import Path
import shutil
import socket
import subprocess
import tempfile
import time
import uuid

ROOT = Path(__file__).resolve().parents[1]
REFRESHED = (
    "view_students.php", "announcements.php",
    "create_new_password.php", "edit_task.php", "review_submissions.php",
)
ROUTES = [
    "teacher_home.php", "teacher_courses.php", "teacher_content.php?course_id=1",
    "teacher_modules.php?course_id=1", "teacher_resources.php",
    "teacher_quizzes.php?course_id=1", "review_submissions.php",
    "teacher_grade_courses.php", "edit_task.php?task_id=1", "view_students.php",
    "teacher_calendar.php", "teacher_notifications.php", "teacher_message.php",
    "announcements.php", "teacher_account_settings.php",
    "teacher_courses.php?preferences=1", "create_new_password.php", "teacher_content.php?course_id=1&editors=1",
    "review_submissions.php?student_id=3", "teacher_grade.php?course_id=1",
    "grading_system.php?chosen_id=3&chosen_course=1", "edit_lesson.php?lesson_id=1",
]

def static_checks(php):
    view = (ROOT / "src/app/Views/TeacherPage.php").read_text(encoding='utf-8')
    for contract in ("bl_visual_sidebar", "bl_visual_topbar", "visual-system.css", "bl-skip", "viewport"):
        assert contract in view, contract
    for route in REFRESHED:
        source = (ROOT / "src/pages" / route).read_text(encoding='utf-8')
        assert "bl_session_guard" in source and any(name in source for name in ("TeacherPage.php", "TaskEditor.php", "SubmissionReview.php"))
        subprocess.run([php, "-l", str(ROOT / "src/pages" / route)], check=True)
    subprocess.run([php, "-l", str(ROOT / "src/app/Views/TeacherPage.php")], check=True)
    if shutil.which("node"):
        subprocess.run(["node", "--check", str(ROOT / "src/js/teacher-pages.js")], check=True)
    print("PASS: six teacher routes, shared portal layout, role guards and syntax.")

def browser_checks(php, mysql, port, user, chromium, screenshots):
    from playwright.sync_api import sync_playwright
    env = os.environ.copy()
    env["MYSQL_PWD"] = env.get("BLUELEARN_CI_DB_PASSWORD", "")
    db = "bluelearn_c21_" + uuid.uuid4().hex
    args = [mysql, "--no-defaults", "--protocol=tcp", "--host=127.0.0.1",
            f"--port={port}", f"--user={user}", "--default-character-set=utf8mb4"]
    def sql(query, name=None):
        subprocess.run(args + ([name] if name else []), input=query.encode(), env=env, check=True)
    sql(f"CREATE DATABASE `{db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci")
    try:
        sql((ROOT / "config/database/schema.sql").read_text(encoding='utf-8'), db)
        env.update(BL_C21_DB=db, BL_C21_PORT=str(port), BL_C21_USER=user,
                   BLUELEARN_DB_HOST="127.0.0.1", BLUELEARN_DB_PORT=str(port),
                   BLUELEARN_DB_USER=user, BLUELEARN_DB_NAME=db, BLUELEARN_DB_PASSWORD=env["MYSQL_PWD"])
        subprocess.run([php, "tests/c2_1_database.php"], cwd=ROOT, env=env, check=True)
        sql("INSERT INTO announcements(title,content,author_teacher_id) SELECT 'School update','A synthetic example for the design test.',id FROM users WHERE username='other';", db)
        sql("INSERT INTO announcements(title,content,author_teacher_id) SELECT 'Welcome to class','Our first lesson is now available.',id FROM users WHERE username='teacher';", db)
        sql("".join(
            f"INSERT INTO announcements(title,content,author_teacher_id) SELECT 'Notice {i}','Fixture notice.',id FROM users WHERE username='teacher';"
            for i in range(1, 11)
        ), db)
        sql("".join(
            f"INSERT INTO courses(teacher_id,course_name,course_description,course_code) SELECT id,'Roster {i:02}','Fixture course','R{i:05}' FROM users WHERE username='teacher';"
            for i in range(1, 27)
        ) + """
            INSERT INTO enrolled_course(user_id, teacher_id, course_id, course_name, course_desc, final_grade)
            SELECT u.id, c.teacher_id, c.id, c.course_name, 'Fixture course', 0
            FROM courses c JOIN users u ON u.username = 'student'
            WHERE c.course_code BETWEEN 'R00001' AND 'R00026' AND c.course_name LIKE 'Roster %';
        """, db)
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0)); web_port = sock.getsockname()[1]
        origin = f"http://127.0.0.1:{web_port}"
        base = origin + "/src/pages/"
        with tempfile.TemporaryDirectory(prefix="bl-teacher-") as temp:
            with (Path(temp) / "http.log").open("w+") as log:
                server = subprocess.Popen([php, "-d", "display_errors=0", "-d", "session.save_path="+temp,
                                          "-S", f"127.0.0.1:{web_port}", "-t", str(ROOT)], cwd=ROOT, env=env, stdout=log, stderr=log)
                try:
                    for _ in range(40):
                        try:
                            with socket.create_connection(("127.0.0.1",web_port),timeout=.2): break
                        except OSError: time.sleep(.2)
                    with sync_playwright() as pw:
                        opts = {"headless": True}
                        if chromium: opts["executable_path"] = chromium
                        browser = pw.chromium.launch(**opts)
                        check_count = 0
                        for width in (320, 390, 768, 1440):
                            context = browser.new_context(viewport={"width":width,"height":844}, is_mobile=width<768, has_touch=width<768)
                            page = context.new_page()
                            page.route("**/*", lambda route: route.continue_() if route.request.url.startswith(origin+"/") else route.abort())
                            page.goto(base+"teacher_login.php", wait_until="domcontentloaded")
                            page.locator("#username").fill("teacher")
                            page.locator("#password").fill("C21FixtureOnly123")
                            page.locator("#loginBtn").click()
                            page.wait_for_url("**/teacher_home.php")
                            for route in ROUTES:
                                response=page.goto(base+route,wait_until="domcontentloaded")
                                assert response and response.status==200, (route,response.status if response else None)
                                size=page.evaluate("() => [document.documentElement.clientWidth,Math.max(document.documentElement.scrollWidth,document.body.scrollWidth)]")
                                assert size[1]<=size[0]+2, (width,route,size)
                                if width<=768 and page.locator(".bl-v-sidebar").count():
                                    gap=page.evaluate("() => document.querySelector('.bl-portal-top').getBoundingClientRect().top - document.querySelector('.bl-v-sidebar').getBoundingClientRect().bottom")
                                    assert gap<=2, (route, width, gap)
                                check_count+=1
                                assert page.locator(".bl-portal-person").inner_text().strip()=="teacher", route
                                if route.split("?")[0] in REFRESHED:
                                    assert page.locator(".bl-v-sidebar").count()==1 and page.locator("#main h1").count()==1
                                if screenshots and width in (390,1440):
                                    screenshots.mkdir(parents=True,exist_ok=True)
                                    page.screenshot(path=str(screenshots/f"{route.split('?')[0][:-4]}-{width}.png"),full_page=True)
                            if width==390:
                                page.goto(base+"view_students.php")
                                directory = page.locator("[data-bl-directory-row]")
                                assert directory.count()==25
                                page.get_by_role("navigation",name="Student directory pages").get_by_role("link",name="Next").click()
                                assert directory.count()==2
                                page.locator("#student-search").fill("no-match-123")
                                page.get_by_role("button",name="Search",exact=True).click()
                                assert directory.count()==0
                                page.locator("#student-search").fill("Roster 26")
                                page.get_by_role("button",name="Search",exact=True).click()
                                assert directory.count()==1 and "Roster 26" in directory.inner_text()
                                page.get_by_role("link",name="Clear search").click()
                                assert directory.count()==25
                                page.goto(base+"announcements.php")
                                announcements = page.locator(".bl-teacher-announcement")
                                assert announcements.count()==10
                                page.get_by_role("navigation",name="Announcement pages").get_by_role("link",name="Next").click()
                                assert announcements.count()==2
                                assert page.locator("article").filter(has_text="School update").locator("details").count()==0
                                previous_card=announcements.filter(has_text="Welcome to class")
                                previous_card.locator("summary").click()
                                previous_card.locator('input[name=title]').fill("Updated older announcement")
                                previous_card.get_by_role("button",name="Save changes").click()
                                assert "page=2" in page.url and announcements.filter(has_text="Updated older announcement").count()==1
                                page.locator("#new-title").fill("Test announcement")
                                page.locator("#new-content").fill("Temporary synthetic note.")
                                page.locator("#addAnnouncementBtn").click()
                                assert "page=2" not in page.url
                                card=page.locator("article").filter(has_text="Test announcement")
                                card.locator("summary").click()
                                card.locator('input[name=title]').fill("Edited announcement")
                                card.get_by_role("button",name="Save changes").click()
                                card=page.locator("article").filter(has_text="Edited announcement")
                                card.locator("summary").click()
                                page.once("dialog", lambda d: d.accept())
                                card.get_by_role("button",name="Delete announcement").click()
                                assert page.locator("article").filter(has_text="Edited announcement").count()==0
                                page.goto(base+"edit_customer_page.php")
                                page.locator("#records_per_page").fill("7")
                                page.locator("#sort_order").select_option("DESC")
                                page.get_by_role("button",name="Save preferences").click()
                                assert page.locator("#records_per_page").input_value()=="7"
                                assert page.locator("#sort_order").input_value()=="DESC"
                                page.goto(base+"teacher_content.php?course_id=1&editors=1")
                                page.locator(".update-btn").first.click()
                                assert page.locator("#update_task").is_visible()
                                assert page.locator("#edit_task_name").input_value()
                                page.locator("#cancel-task-edit").click()
                                assert page.locator("#add_task").is_visible()
                                page.locator("#add_criteria").click()
                                assert page.locator('input[name="criteria_name[]"]').count()==2
                                page.goto(base+"create_new_password.php")
                                page.locator("[data-bl-password-visibility]").check()
                                assert page.locator("#new_password").get_attribute("type")=="text"
                                page.locator("[data-bl-password-visibility]").uncheck()
                                assert page.locator("#new_password").get_attribute("type")=="password"
                                page.locator("#new_password").fill("Fixture123")
                                page.locator("#confirm_new_password").fill("Mismatch123")
                                assert not page.locator("#confirm_new_password").evaluate("el => el.validity.valid")
                            context.close()
                        browser.close()
                        print(f"PASS: {check_count} teacher portal browser/viewport checks; directory filter, announcement CRUD and ownership, course preferences, task editor and password form.")
                finally:
                    server.terminate()
                    try:server.wait(timeout=10)
                    except subprocess.TimeoutExpired:server.kill();server.wait()
    finally:
        sql(f"DROP DATABASE `{db}`")

def main():
    p=argparse.ArgumentParser(description=__doc__)
    p.add_argument("--php",default="php")
    p.add_argument("--mysql",help="Optional MySQL CLI for a new disposable fixture schema on loopback")
    p.add_argument("--port",type=int,default=3306)
    p.add_argument("--db-user",default="root")
    p.add_argument("--chromium")
    p.add_argument("--screenshots",type=Path,help="Optional folder for synthetic browser screenshots")
    a=p.parse_args()
    static_checks(a.php)
    if a.mysql: browser_checks(a.php,a.mysql,a.port,a.db_user,a.chromium,a.screenshots)
    else: print("SKIP: optional isolated Chromium tests.")
if __name__=="__main__": main()
