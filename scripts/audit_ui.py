#!/usr/bin/env python3
"""Read-only source inventory. Findings are review candidates, not proof of defects."""
from pathlib import Path
import argparse, re
from collections import Counter

def main():
    ap=argparse.ArgumentParser(); ap.add_argument('--repo',type=Path,default=Path(__file__).resolve().parents[1]); args=ap.parse_args()
    root=args.repo.resolve(); pages=root/'src/pages'; css=root/'src/css'
    if not pages.is_dir() or not css.is_dir(): ap.error('BlueLearn src/pages and src/css required')
    colors=Counter(); findings=[]; count=0
    for f in sorted(pages.glob('*'))+sorted(css.glob('*.css')):
        if f.is_symlink() or not f.is_file() or f.suffix not in ('.php','.html','.css') or f.name in ('bluelearn-ui.css','design_system_preview.html'): continue
        s=f.read_text(encoding='utf-8',errors='replace'); count+=1; rel=f.relative_to(root).as_posix()
        colors.update(c.lower() for c in re.findall(r'(?i)#[0-9a-f]{6}\b',s))
        if not re.search(r'<(?:html|head|body|style|link)\b',s,re.I) and f.suffix!='.css': continue
        flags=[]
        if f.suffix!='.css' and '<html' in s.lower() and not re.search(r'name\s*=\s*[\'\"]viewport[\'\"]',s,re.I): flags.append('missing viewport candidate')
        if re.search(r'(?:width|min-width)\s*:\s*(?:[7-9]\d\d|\d{4,})px\b',s,re.I): flags.append('wide fixed layout candidate')
        if re.search(r'outline\s*:\s*(?:none|0)\b',s,re.I): flags.append('focus outline removal candidate')
        if f.suffix!='.css':
            imgs=re.findall(r'<img\b[^>]*>',s,re.I)
            if any('<?' not in x and not re.search(r'\balt\s*=',x,re.I) for x in imgs): flags.append('static image missing alt candidate')
            if re.search(r'\b(?:src|href)\s*=\s*[\'\"](?:/bluelearnlms/(?!src/)|pics/|(?:home|login|registration)\.css[\'\"])',s,re.I): flags.append('legacy URL candidate')
        if flags: findings.append((rel,flags))
    print(f'INFO: inspected {count} source files (read-only)')
    print('Common literal colors:', ', '.join(f'{c} ({n})' for c,n in colors.most_common(12)) or 'none')
    for path,flags in findings: print('REVIEW:',path,'—', '; '.join(flags))
    print(f'COMPLETE: {len(findings)} files flagged for manual design review; no files or database changed.')
    print('Heuristic scan only; test keyboard access, browser layout, and authenticated workflows manually.')
if __name__=='__main__': main()
