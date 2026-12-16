#!/usr/bin/env python3
"""Mobile layout contracts and optional real Chromium checks in a disposable local LMS."""
import argparse
import os
from pathlib import Path
import shutil
import socket
import subprocess
import tempfile
import time
import uuid
from urllib.parse import urlsplit

ROOT=Path(__file__).resolve().parents[1]
PAGES={
 "public":["index.php","about.php","contact_us.php","teacher_login.php","login.php","admin_login.php","registration.php","teacher_registration.php","forgot_password.php","verify_email.php"],
 "teacher":["teacher_home.php","teacher_courses.php","teacher_content.php?course_id=1","teacher_calendar.php","teacher_resources.php","teacher_modules.php?course_id=1","teacher_quizzes.php?course_id=1","teacher_notifications.php","review_submissions.php","teacher_message.php","teacher_grade_courses.php","view_students.php","announcements.php","teacher_account_settings.php","create_new_password.php","teacher_courses.php?preferences=1","teacher_content.php?course_id=1&editors=1"],
 "student":["home.php","student_enrolled_courses.php","student_planner.php","student_progress.php?course_id=1","student_calendar.php","student_resources.php","student_modules.php?course_id=1","student_quizzes.php?course_id=1","student_notifications.php","student_view_score.php","message.php","account_settings.php","create_new_stud_pass.php","student_tasks.php?course_id=1"],
 "admin":["admin_dashboard.php","admin_branding.php","admin_reports.php"],
}

def static_checks(php):
    css=(ROOT/"src/css/visual-system.css").read_text()
    js=(ROOT/"src/js/visual-system.js").read_text()
    assert "BlueLearn mobile pass" in css and "max-width:56rem" in css and "max-width:42rem" in css
    assert "grid-template-columns:minmax(0,1fr)" in css
    assert "bl-mobile-profile-row" in css
    assert "bl-mobile-rows" in css and "bl-mobile-scroll-hint" in css
    assert "scroll sideways" in js and "aria-describedby" in js and "aria-hidden" in js and "ResizeObserver" in js
    registration_css = (ROOT/"src/css/registration.css").read_text(encoding="utf-8")
    registration_view = (ROOT/"src/app/Views/Registration.php").read_text(encoding="utf-8")
    assert ".bl-entry-fields" in registration_css and "grid-template-columns: minmax(0, 1fr)" in registration_css
    assert "bl-entry-actions" in registration_view and "loginTable" not in registration_view
    for page in ("account_settings.php","teacher_account_settings.php"):
        source=(ROOT/"src/pages"/page).read_text()
        assert "AccountSettings.php" in source and "bl_session_guard" in source
    profile=(ROOT/"src/app/Views/AccountSettings.php").read_text()
    assert "bl-settings-fields" in profile and "update_personal_info.php" in profile and "csrf_token" in profile
    for page in ("registration.php","teacher_registration.php","verify_email.php","account_settings.php","teacher_account_settings.php"):
        subprocess.run([php,"-l",str(ROOT/"src/pages"/page)],check=True)
    subprocess.run([php,"-l",str(ROOT/"src/app/Views/Registration.php")],check=True)
    if shutil.which("node"):
        subprocess.run(["node","--check",str(ROOT/"src/js/visual-system.js")],check=True)
        subprocess.run(["node","--check",str(ROOT/"src/js/account-entry.js")],check=True)
    print("PASS: responsive form, table, accessible menu and scroll contracts.")

def browser_checks(php,mysql,port,user,chromium):
    from playwright.sync_api import sync_playwright
    env=os.environ.copy()
    env["MYSQL_PWD"]=env.get("BLUELEARN_CI_DB_PASSWORD","")
    db="bluelearn_c21_"+uuid.uuid4().hex
    mysql_args=[mysql,"--no-defaults","--protocol=tcp","--host=127.0.0.1",f"--port={port}",f"--user={user}","--default-character-set=utf8mb4"]
    def sql(query,name=None):
        subprocess.run(mysql_args+([name] if name else []),input=query.encode(),env=env,check=True)
    created=False
    try:
        sql(f"CREATE DATABASE `{db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci")
        created=True
        sql((ROOT/"config/database/schema.sql").read_text(),db)
        env.update(BL_C21_DB=db,BL_C21_PORT=str(port),BL_C21_USER=user,
            BLUELEARN_DB_HOST="127.0.0.1",BLUELEARN_DB_PORT=str(port),BLUELEARN_DB_USER=user,
            BLUELEARN_DB_NAME=db,BLUELEARN_DB_PASSWORD=env["MYSQL_PWD"])
        subprocess.run([php,"tests/c2_1_database.php"],cwd=ROOT,env=env,check=True)
        # No real accounts: create only the fixture administrator in the new schema.
        subprocess.run([php,"-r",'''require 'config/bootstrap.php';$db=bluelearn_open_database();$h=password_hash('C21FixtureOnly123',PASSWORD_BCRYPT);$s=$db->prepare("INSERT INTO admin_account(username,email,password,fname,mname,lname,number,login_ready) VALUES(?,?,?,?,?,?,?,1)");$u='mobileadmin';$e='admin@example.test';$f='Fixture';$m='';$l='Admin';$n='00000000000';$s->bind_param('sssssss',$u,$e,$h,$f,$m,$l,$n);$s->execute();'''],cwd=ROOT,env=env,check=True)
        with socket.socket() as sock:
            sock.bind(("127.0.0.1",0)); web_port=sock.getsockname()[1]
        origin=f"http://127.0.0.1:{web_port}"
        base=origin+"/src/pages/"
        with tempfile.TemporaryDirectory(prefix="bluelearn-mobile-") as temp:
            with open(Path(temp)/"http.log","w+",encoding="utf-8") as log:
                server=subprocess.Popen([php,"-d","display_errors=0","-d","session.save_path="+temp,"-S",f"127.0.0.1:{web_port}","-t",str(ROOT)],cwd=ROOT,env=env,stdout=log,stderr=log)
                try:
                    for _ in range(30):
                        try:
                            with socket.create_connection(("127.0.0.1",web_port),timeout=.2):break
                        except OSError:time.sleep(.2)
                    with sync_playwright() as pw:
                        opts={"headless":True}
                        if chromium:opts["executable_path"]=chromium
                        browser=pw.chromium.launch(**opts)
                        count=0;failures=[]
                        for width in (320,390,768,1440):
                            for role,routes in PAGES.items():
                                context=browser.new_context(viewport={"width":width,"height":844},is_mobile=width<768,has_touch=width<768,device_scale_factor=1)
                                page=context.new_page()
                                page.route("**/*",lambda route: route.continue_() if route.request.url.startswith(origin+"/") else route.abort())
                                if role!="public":
                                    page.goto(base+{"teacher":"teacher_login.php","student":"login.php","admin":"admin_login.php"}[role],wait_until="domcontentloaded")
                                    page.locator("#username").fill("mobileadmin" if role=="admin" else role)
                                    page.locator("#password").fill("C21FixtureOnly123")
                                    page.locator("#loginBtn").click()
                                    page.wait_for_url("**/"+{"teacher":"teacher_home.php","student":"home.php","admin":"admin_dashboard.php"}[role])
                                if width==1440:routes=routes[:2]+[route for route in routes if route.endswith("account_settings.php")]
                                for route in routes:
                                    response=page.goto(base+route,wait_until="domcontentloaded")
                                    size=page.evaluate("() => ({w:document.documentElement.clientWidth,scroll:Math.max(document.documentElement.scrollWidth,document.body.scrollWidth)})")
                                    count+=1
                                    if response is None or response.status!=200 or size["scroll"]>size["w"]+2:
                                        failures.append(f"{width}px {route}: HTTP {response.status if response else 'none'}, document width {size['scroll']}")
                                if role in ("student","teacher") and width in (390,1440):
                                    page.goto(base+("teacher_account_settings.php" if role=="teacher" else "account_settings.php"),wait_until="domcontentloaded")
                                    edit=page.locator("#edit_profile_btn")
                                    first=page.locator("#fname")
                                    original=first.input_value()
                                    assert first.is_disabled()
                                    edit.click();assert first.is_enabled()
                                    first.fill("Temporary")
                                    edit.click();assert first.is_disabled() and first.input_value()==original
                                    edit.click();first.fill("Profile Test")
                                    page.locator("#saveBtn").click()
                                    assert page.locator("#fname").input_value()=="Profile Test"
                                    assert page.locator(".bl-notice").inner_text()=="Personal information updated."
                                    page.locator("#photo_zoom").click()
                                    assert page.locator("#photo_dialog").is_visible()
                                    page.locator("#photo_dialog button").click()
                                    assert not page.locator("#photo_dialog").is_visible()
                                if width==390 and role=="teacher":
                                    page.goto(base+"teacher_content.php?course_id=1",wait_until="domcontentloaded")
                                    menu=page.locator(".bl-v-nav-toggle")
                                    assert menu.get_attribute("aria-expanded")=="false"
                                    menu.click();assert menu.get_attribute("aria-expanded")=="true"
                                    menu.press("Escape");assert menu.get_attribute("aria-expanded")=="false"
                                    assert page.locator(".bl-mobile-rows").count()>0
                                    assert page.locator(".bl-mobile-rows").first.evaluate("el=>getComputedStyle(el).display")=="block"
                                    page.goto(base+"teacher_account_settings.php",wait_until="domcontentloaded")
                                    edit=page.locator("#edit_profile_btn");edit.click()
                                    assert page.locator('input[name="fname"]').is_enabled()
                                    edit.click();assert page.locator('input[name="fname"]').is_disabled()
                                    control=page.locator(".bl-v-nav-toggle");control.click()
                                    assert control.get_attribute("aria-expanded")=="true"
                                    control.press("Escape")
                                    assert control.get_attribute("aria-expanded")=="false"
                                if width==1440 and role=="teacher":
                                    page.goto(base+"teacher_content.php?course_id=1",wait_until="domcontentloaded")
                                    assert page.locator(".bl-mobile-rows").first.evaluate("el=>getComputedStyle(el).display")=="table"
                                context.close()
                        browser.close()
                        if failures:raise AssertionError("\n".join(failures))
                        print(f"PASS: {count} real Chromium page/viewport checks, no document overflow, mobile menus, profile editing, mobile cards and unchanged desktop tables.")
                finally:
                    server.terminate()
                    try:server.wait(timeout=10)
                    except subprocess.TimeoutExpired:server.kill();server.wait()
    finally:
        if created:sql(f"DROP DATABASE `{db}`")

def main():
    p=argparse.ArgumentParser(description=__doc__)
    p.add_argument("--php",default="php")
    p.add_argument("--mysql",help="Optional MySQL CLI: run authenticated Chromium tests against a newly created disposable loopback schema")
    p.add_argument("--port",type=int,default=3306)
    p.add_argument("--db-user",default="root")
    p.add_argument("--chromium",help="Optional Chromium executable path; by default use Playwright Chromium")
    a=p.parse_args()
    if not 1<=a.port<=65535:p.error("Invalid DB port")
    static_checks(a.php)
    if a.mysql:browser_checks(a.php,a.mysql,a.port,a.db_user,a.chromium)
    else:print("SKIP: actual Chromium checks (optional --mysql, Playwright and isolated database).")

if __name__=="__main__":main()
