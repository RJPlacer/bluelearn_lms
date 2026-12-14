#!/usr/bin/env python3
"""C1.10 regression runner. Default is offline. --live enables loopback smoke checks and schema diagnostics."""
import argparse, subprocess, sys, urllib.error, urllib.parse, urllib.request
from pathlib import Path
root=Path(__file__).resolve().parents[1]
p=argparse.ArgumentParser(description=__doc__);p.add_argument('--php',default='php');p.add_argument('--live',action='store_true');p.add_argument('--base',default='http://localhost/bluelearnlms');p.add_argument('--from-phase',type=int,choices=range(1,10),default=1,help='Partial offline run; does not establish full C1 regression acceptance');a=p.parse_args()
if a.live:
    u=urllib.parse.urlsplit(a.base)
    if u.scheme not in ('http','https') or u.hostname not in ('localhost','127.0.0.1','::1') or u.username or u.password or u.query or u.fragment:p.error('--base must be a loopback URL without credentials')
failed=[]
def run(label,cmd):
    print('\nRUN:',label,flush=True)
    try:ok=subprocess.run(cmd,cwd=root).returncode==0
    except OSError:ok=False
    print(('PASS: ' if ok else 'FAIL: ')+label,flush=True)
    if not ok:failed.append(label)
if a.from_phase==1:
    for test in ['security_contracts','frontend_contracts']:
        run(test,[a.php,str(root/'tests'/f'{test}.php')])
else:print('PARTIAL: earlier contracts and feature checks omitted by explicit --from-phase.',flush=True)
for i in range(a.from_phase,10):run(f'C1.{i}',[sys.executable,str(root/'scripts'/f'check_c1_{i}.py'),'--php',a.php])
# Check links and source integration without making an HTTP request.
try:
    for role in ('student','teacher'):
        for page in ('calendar','resources','modules','notifications'):
            name=f'{role}_{page}.php'
            assert (root/'src/pages'/name).is_file(),name
            assert name in (root/'src/app/Views/PortalOverview.php').read_text(encoding='utf-8'),name
    for rel in ('src/app/Views/AcademicCalendar.php','src/app/Views/ResourceLibrary.php'):
        t=(root/rel).read_text(encoding='utf-8');assert all(f'{role}_{page}.php' in t for role in ('student','teacher') for page in ('modules','notifications')),rel
    print('PASS: dashboard/calendar/library route integration')
except (AssertionError,OSError) as e:print('FAIL: route integration',e);failed.append('route integration')
if a.live:
    run('environment',[a.php,str(root/'scripts/check_environment.php'),'--db'])
    run('learning schema',[a.php,str(root/'scripts/check_learning_schema.php')])
    run('public frontend',[sys.executable,str(root/'scripts/check_frontend.py'),'--base',a.base])
    run('private storage HTTP',[sys.executable,str(root/'scripts/check_http.py'),'--base',a.base])
    run('frontend media',[a.php,str(root/'scripts/check_frontend_media.php')])
    class NoRedirect(urllib.request.HTTPRedirectHandler):
        def redirect_request(self,*args,**kwargs):return None
    opener=urllib.request.build_opener(urllib.request.ProxyHandler({}),NoRedirect())
    for path in ['student_planner.php','student_progress.php','student_quizzes.php','teacher_quizzes.php','student_feedback.php','teacher_feedback.php','student_calendar.php','teacher_calendar.php','student_resources.php','teacher_resources.php','student_modules.php','teacher_modules.php','student_notifications.php','teacher_notifications.php','../app/Learning/Modules.php','../app/Learning/Notifications.php']:
        url=a.base.rstrip('/')+('/src/'+path[3:] if path.startswith('../') else '/src/pages/'+path)
        try:
            with opener.open(url,timeout=10) as response:status=response.status
        except urllib.error.HTTPError as e:status=e.code;e.close()
        except OSError:status=None
        ok=status==403;print(('PASS: ' if ok else 'FAIL: ')+path+' anonymous HTTP '+str(status))
        if not ok:failed.append(path)
else:print('SKIP: live MySQL and loopback HTTP checks (use --live).')
print('Manual authenticated and mobile acceptance remains required. See docs/C1_10_INTEGRATION_ACCEPTANCE.md.')
print('COMPLETE: '+str(len(failed))+' failed checks'+(' (partial run)' if a.from_phase!=1 else '')+'.')
if failed:print('Failures: '+', '.join(failed))
sys.exit(bool(failed))
