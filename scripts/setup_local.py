#!/usr/bin/env python3
"""A3: restore local runtime directories and optional config template. No database changes."""
import argparse, pathlib, shutil, sys
root=pathlib.Path(__file__).resolve().parents[1]
a=argparse.ArgumentParser(description=__doc__);a.add_argument('--apply',action='store_true');a.add_argument('--create-config',action='store_true');args=a.parse_args()
try:
    for guard in ['storage/.htaccess','uploads/branding/.htaccess','.htaccess']:
        p=root/guard
        if not p.is_file() or p.is_symlink():raise RuntimeError('Missing or unsafe guard: '+guard)
    if (root/'storage/.htaccess').read_text(encoding='utf-8').strip()!='# BlueLearn A1.4b rev2: no HTTP access to private storage.\nRequire all denied':raise RuntimeError('Private storage guard differs; review first.')
    if 'Require all denied' not in (root/'uploads/branding/.htaccess').read_text(encoding='utf-8'):raise RuntimeError('Branding guard differs; review first.')
    dirs=['storage/private/lesson_uploads','storage/private/admin_uploads','storage/private/student_uploads','uploads/branding']
    for rel in dirs+['config/local.php','config/local.example.php']:
        p=root/rel
        for q in [p,*p.parents]:
            if q==root:break
            if q.is_symlink() or getattr(q,'is_junction',lambda:False)():raise RuntimeError('Unsafe linked path: '+rel)
        if not p.resolve().is_relative_to(root):raise RuntimeError('Unsafe path: '+rel)
    for rel in dirs:
        p=root/rel
        if p.exists() and not p.is_dir():raise RuntimeError('Not a directory: '+rel)
    local=root/'config/local.php';template=root/'config/local.example.php'
    if args.create_config and not local.exists() and not template.is_file():raise RuntimeError('Missing local configuration template')
    for rel in dirs:
        p=root/rel
        if not p.exists():
            print(('CREATE: ' if args.apply else 'WOULD CREATE: ')+rel)
            if args.apply:p.mkdir(parents=True,exist_ok=True)
        else:print('KEEP: '+rel)
    if local.exists():print('KEEP: config/local.php (never overwritten)')
    elif args.create_config:
        print(('CREATE: ' if args.apply else 'WOULD CREATE: ')+'config/local.php from template; configure it privately')
        if args.apply:
            with local.open('xb') as dst,template.open('rb') as src:shutil.copyfileobj(src,dst)
    else:print('INFO: use --create-config if you need a local template.')
    print('COMPLETE: '+('runtime setup' if args.apply else 'dry run')+'; no database changes.')
except (OSError,RuntimeError) as e:
    print('ERROR: '+str(e),file=sys.stderr);sys.exit(1)
