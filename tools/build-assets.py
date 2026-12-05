#!/usr/bin/env python3
"""build-assets.py — ساخت بستهٔ CSS/JS هر صفحه (کاهش تعداد درخواست‌ها و حجم).
اجرا (از ریشهٔ پروژه):  python3 tools/build-assets.py
- منبع‌ها همان فایل‌های css/ و js/ هستند؛ فقط فایل‌های css/bundle-<page>.css و js/bundle-<page>.js ساخته می‌شوند. این دو را دستی ویرایش نکنید.
- فهرست فایل‌های هر صفحه در tools/assets-map.json است. js/config.js جدا می‌ماند (از PHP داده می‌شود).
- اگر esbuild نصب باشد (npx esbuild) فایل‌ها minify می‌شوند؛ وگرنه فقط به‌هم‌چسبانده می‌شوند.
- شمارهٔ نسخه خودکار است: اگر محتوای css/js عوض شده باشد، آخرین عدد VERSION بالا می‌رود و در همهٔ فایل‌ها (HTML، sw.js، config.js، bootstrap.php) جایگزین می‌شود.
"""
import json, os, re, shutil, subprocess, sys
R = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
F = os.path.join(R, 'frontend')
mp = os.path.join(R, 'tools', 'assets-map.json')
M = json.load(open(mp, encoding='utf8'))
import hashlib
VF = os.path.join(R, 'VERSION'); HF = os.path.join(R, 'tools', '.assets-hash')
ver = open(VF, encoding='utf8').read().strip()
# هش محتوای منبع‌ها (بدون خود بسته‌ها)
h = hashlib.sha256()
for page in sorted(M):
    for p in M[page]['css'] + M[page]['js']: h.update(open(os.path.join(F, p), 'rb').read())
h = h.hexdigest()
old = open(HF).read().strip() if os.path.exists(HF) else None
if old is not None and old != h:
    a, b, c = ver.split('.'); new = f'{a}.{b}.{int(c) + 1}'
    files = [os.path.join(R, 'backend', 'includes', 'bootstrap.php')]
    for r, _, fs in os.walk(F):
        files += [os.path.join(r, n) for n in fs if n.endswith(('.html', '.js', '.css')) and not n.startswith('bundle-')]
    for f in files:
        try: t = open(f, encoding='utf8').read()
        except Exception: continue
        if ver in t: open(f, 'w', encoding='utf8').write(re.sub(r'(?<![\d.])' + re.escape(ver) + r'(?![\d])', new, t))
    open(VF, 'w', encoding='utf8').write(new + '\n'); print('نسخه', ver, '←', new); ver = new
    h = hashlib.sha256()
    for page in sorted(M):
        for p in M[page]['css'] + M[page]['js']: h.update(open(os.path.join(F, p), 'rb').read())
    h = h.hexdigest()
open(HF, 'w').write(h)
ESB = shutil.which('esbuild') or ('/opt/npm-tools/node_modules/.bin/esbuild' if os.path.exists('/opt/npm-tools/node_modules/.bin/esbuild') else None)

def minify(src, loader):
    if not ESB: return src
    r = subprocess.run([ESB, '--minify', '--charset=utf8', '--loader=' + loader], input=src.encode('utf8'), capture_output=True)
    if r.returncode: print(r.stderr.decode()); sys.exit(1)
    return r.stdout.decode('utf8')

for page, d in M.items():
    css = '\n'.join(open(os.path.join(F, p), encoding='utf8').read() for p in d['css'])
    open(os.path.join(F, 'css', f'bundle-{page}.css'), 'w', encoding='utf8').write(minify(css, 'css'))
    js = '\n;\n'.join(open(os.path.join(F, p), encoding='utf8').read() for p in d['js'])
    open(os.path.join(F, 'js', f'bundle-{page}.js'), 'w', encoding='utf8').write(minify(js, 'js'))
    h = os.path.join(F, page + '.html')
    s = open(h, encoding='utf8').read()
    s = re.sub(r'(bundle-' + re.escape(page) + r'\.(?:css|js))\?v=[\d.]+', r'\1?v=' + ver, s)
    open(h, 'w', encoding='utf8').write(s)
print('ok', len(M), 'pages, esbuild' if ESB else 'pages (بدون minify)')
