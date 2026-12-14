#!/usr/bin/env python3
"""Read-only public frontend smoke test. No credentials or DB writes."""
import argparse, re, sys
from html.parser import HTMLParser
from urllib.parse import urljoin,urlsplit
from urllib.request import urlopen,Request
from urllib.error import HTTPError,URLError
class Page(HTMLParser):
    def __init__(self):super().__init__();self.assets=[];self.routes=[]
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='img':self.assets.append(('image',a.get('src','')))
        if tag=='script' and 'src' in a:self.assets.append(('script',a['src']))
        if tag=='link' and 'stylesheet' in a.get('rel','').split():self.assets.append(('style',a.get('href','')))
        if tag in ('a','form'):
            v=a.get('href' if tag=='a' else 'action','');
            if v:self.routes.append(v)
    handle_startendtag=handle_starttag

def main():
    ap=argparse.ArgumentParser(description=__doc__);ap.add_argument('--base',default='http://localhost/bluelearnlms/');a=ap.parse_args();base=a.base.rstrip('/')+'/';site=urlsplit(base)
    if site.scheme not in ('http','https') or not site.hostname:raise SystemExit('Invalid base URL')
    errors=[];seen=set();routes=set();redirects=0
    def local(url):
        u=urlsplit(url);return (u.scheme,u.netloc)==(site.scheme,site.netloc)
    def read(url):
        with urlopen(Request(url,headers={'User-Agent':'BlueLearn-frontend-check/1.0'}),timeout=12) as r:return r.status,r.headers.get_content_type(),r.read(12*1024*1024),r.geturl()
    def check(url,kind,depth=0):
        if not local(url) or (url,kind) in seen:return
        seen.add((url,kind));label=urlsplit(url).path
        try:
            from urllib.parse import quote, urlunsplit
            parts = urlsplit(url)
            url = urlunsplit((
                parts.scheme,
                parts.netloc,
                quote(parts.path, safe="/%:@!$&'()*+,;=-._~"),
                parts.query,
                parts.fragment
            ))
            status,mime,data,final=read(url)
            status,mime,data,final=read(url)
            ok=status==200 and local(final) and len(data)>0 and {'image':mime.startswith('image/'),'style':mime=='text/css','script':mime in ('application/javascript','text/javascript','application/x-javascript'),'page':mime=='text/html'}.get(kind,False)
            if not ok:raise ValueError(f'HTTP {status}; MIME {mime}')
            print('PASS:',kind,label,mime)
            if kind=='style' and depth<1:
            	for m in re.finditer(r'url\(\s*["\']?([^"\')]+)',data.decode('utf-8','replace'),re.I):
                    v=m[1].strip();
                    if v and not v.startswith(('data:','#')):check(urljoin(final,v),'image',depth+1)
            if kind=='page':
                p=Page();p.feed(data.decode('utf-8','replace'))
                for k,v in p.assets:
                    if not v:errors.append(label+': empty '+k+' URL');continue
                    if not v.startswith(('data:','#')):check(urljoin(final,v),k)
                for v in p.routes:
                    u=urljoin(final,v)
                    if local(u) and urlsplit(u).path.endswith(('.php','.html')):routes.add(urlsplit(u).path)
                for v in re.findall(r'url\(\s*["\']?([^"\')]+)',data.decode('utf-8','replace'),re.I):
                    v=v.strip()
                    if v and not v.startswith(('data:','#')) and re.search(r'\.(?:png|jpe?g|gif|webp|ico)(?:[?#]|$)',v,re.I):check(urljoin(final,v),'image')
        except (HTTPError,URLError,TimeoutError,ValueError,OSError) as e:errors.append(f'{kind} {label}: {e}');print('FAIL:',errors[-1])
    for p in ['index.php','about.php','contact_us.php','login.php','teacher_login.php','registration.php','teacher_registration.php','student_forgot_password.php','forgot_password.php','admin_login.php']:
        check(urljoin(base,'src/pages/'+p),'page')
    # Navigation/form actions are inventoried, never submitted or followed automatically.
    print('Local navigation/form destinations found:',len(routes));print('Assets/public pages checked:',len(seen));print('COMPLETE:',len(errors),'failures. Browser layout, JS behavior and authenticated workflows require manual acceptance.')
    return bool(errors)
if __name__=='__main__':sys.exit(main())
