#!/usr/bin/env python3
"""A1.6: loopback-only HTTP smoke test. Dummy files only, no credentials or DB writes."""
import argparse, pathlib, uuid, urllib.request, urllib.error, urllib.parse, sys
root=pathlib.Path(__file__).resolve().parents[1]
a=argparse.ArgumentParser(description=__doc__);a.add_argument('--base',default='http://localhost/bluelearnlms');args=a.parse_args()
u=urllib.parse.urlsplit(args.base)
if u.scheme not in ['http','https'] or u.hostname not in ['localhost','127.0.0.1','::1'] or u.username or u.password or u.query or u.fragment:
    sys.exit('ERROR: use a loopback HTTP(S) URL without credentials.')
base=args.base.rstrip('/')
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args,**kw):return None
opener=urllib.request.build_opener(urllib.request.ProxyHandler({}),NoRedirect())
fail=0

def check(rel,expected):
    global fail
    try:
        with opener.open(base+'/'+rel,timeout=10) as res:code=res.status
    except urllib.error.HTTPError as e:code=e.code;e.close()
    except (OSError,urllib.error.URLError):code='unreachable'
    ok=code in expected;fail+=not ok;print(('PASS: ' if ok else 'FAIL: ')+rel+' HTTP '+str(code)+' (expected '+str(expected)+')')

for folder in ['storage/private/student_uploads','uploads/lesson_uploads','uploads/admin_uploads','uploads/student_uploads','src/pages/student_uploads']:
    directory=root/folder
    if not directory.is_dir():
        if folder.startswith('storage/private/'):
            print('FAIL: missing required private storage '+folder);fail+=1
        else:print('SKIP: absent legacy/runtime directory '+folder)
        continue
    if directory.resolve()!=directory or any(p.is_symlink() or getattr(p,'is_junction',lambda:False)() for p in [directory,*directory.parents] if p!=root):print('FAIL: unsafe test path '+folder);fail+=1;continue
    name='bluelearn-smoke-'+uuid.uuid4().hex+'.txt';p=directory/name
    try:
        with p.open('x',encoding='utf-8') as f:f.write('Harmless BlueLearn security smoke test')
        try:check(folder+'/'+name,[403])
        finally:p.unlink(missing_ok=True)
    except OSError:print('FAIL: unable to create/remove dummy file in '+folder);fail+=1
check('src/pages/index.php',[200]);check('src/app/Support/Http.php',[403]);check('tests/security_contracts.php',[403]);check('scripts/check_environment.php',[403]);check('src/pages/download_attachment.php?kind=lesson&id=1',[403]);check('src/pages/checkAccount.php',[405]);check('src/pages/process.php',[410])
print('COMPLETE: '+str(fail)+' HTTP failures; authenticated workflows require manual tests.');sys.exit(1 if fail else 0)
