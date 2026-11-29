#!/usr/bin/env python3
"""Compare computed styles of admin templates between two MajorDoMo trees.

Usage: python3 check.py <alpha_dir> <branch_dir> [--chrome /path/to/chrome] [--widths 375,1300]
Needs: pip install playwright && python3 -m playwright install chromium
"""
import argparse, asyncio, glob, html, os, re, sys, tempfile

THEMES = {
    'admin-light': '3rdparty/bootstrap/css/bootstrap.min.css',
    'admin-dark': '3rdparty/bootstrap/css/bootstrap_dark_admin.css',
    'home-dark': '3rdparty/bootstrap/css/bootstrap_dark.min.css',
}
EXTRA_CSS = ['3rdparty/bootstrap-datetimepicker/bootstrap-datetimepicker.min.css',
             '3rdparty/fancybox/jquery.fancybox.min.css', '3rdparty/jquery.toast/jquery.toast.min.css',
             'css/umbra-css2/style.css', 'css/admin.css']
SKIP = {'templates/panel.html', 'templates/common_header.html', 'templates/menu.html', 'templates/pages.html',
        'templates/application.html', 'templates/scenes.html', 'templates/print_all.html'}


def strip(t):
    # Static markup only: no scripts, no external resources, template tags replaced by text.
    t = re.sub(r'<script\b.*?</script>', '', t, flags=re.S | re.I)
    t = re.sub(r'<link\b[^>]*>', '', t, flags=re.I)
    t = re.sub(r'(<(?:img|iframe|audio|video|embed|source|object|input)\b[^>]*?)\s(src|data)=', '\\1 data-x-\\2=', t, flags=re.I)
    t = re.sub(r'url\((?![\'"]?data:)[^)]*\)', 'none', t)
    t = re.sub(r'</?(html|head|body|!DOCTYPE)[^>]*>', '', t, flags=re.I)
    t = re.sub(r'<meta\b[^>]*>|<title>.*?</title>', '', t, flags=re.I | re.S)
    t = re.sub(r'\[#if [^#]*?#\]|\[#else#\]|\[#endif#\]|\[#begin [^#]*#\]|\[#end [^#]*#\]|\[#inc [^#]*#\]|\[#module [^#]*#\]|\[#[A-Za-z_][^#]*#\]', '', t)
    t = re.sub(r'<#LANG_[A-Z0-9_]+#>', 'Text', t)
    t = re.sub(r'<#[^#>]*#>', 'x', t)
    return t


def body(root):
    # Templates always come from the first tree, so both pages share the same DOM.
    parts = []
    for f in sorted(glob.glob(os.path.join(root, 'templates/**/*.html'), recursive=True)):
        rel = os.path.relpath(f, root)
        if rel in SKIP:
            continue
        c = strip(open(f, errors='replace').read())
        parts.append(f'<div class="row"><div class="col-lg-10 col-md-9 col-sm-8 col-xs-12" id="main-content">'
                     f'<section data-tpl="{html.escape(rel)}">{c}</section></div></div>')
    return strip(open(os.path.join(root, 'templates/panel.html'), errors='replace').read()) + '\n'.join(parts), len(parts)


def page(root, theme_css, content):
    root = os.path.abspath(root)
    links = ''.join(f'<link rel="stylesheet" href="{c}">' for c in ['css/devices.css', theme_css] + EXTRA_CSS)
    return f'<!DOCTYPE html><html><head><meta charset="utf-8"><base href="file://{root}/">{links}</head><body>{content}</body></html>'


SNAP = r"""(roots) => { const out = [];
 const h = s => { let x = 2166136261; for (let i = 0; i < s.length; i++) { x ^= s.charCodeAt(i); x = Math.imul(x, 16777619) >>> 0; } return x; };
 for (const e of document.querySelectorAll('body *')) { let s = '';
  for (const pe of [null, '::before', '::after']) { const c = getComputedStyle(e, pe);
   for (let i = 0; i < c.length; i++) { const p = c[i]; if (p.startsWith('transition')) continue;
    let v = c.getPropertyValue(p); for (const r of roots) v = v.split(r).join('ROOT/'); s += p + ':' + v + ';'; }
   s += '|'; }
  const sec = e.closest('[data-tpl]');
  out.push([h(s), sec ? sec.dataset.tpl : '', e.tagName.toLowerCase() + (typeof e.className === 'string' && e.className.trim() ? '.' + e.className.trim().split(/\s+/).join('.') : '')]); }
 return out }"""

DETAIL = r"""([i, roots]) => { const e = document.querySelectorAll('body *')[i]; const r = {};
 for (const pe of [null, '::before', '::after']) { const c = getComputedStyle(e, pe);
  for (let k = 0; k < c.length; k++) { let v = c.getPropertyValue(c[k]); for (const x of roots) v = v.split(x).join('ROOT/'); r[(pe || '') + c[k]] = v; } }
 return r }"""


async def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('alpha'); ap.add_argument('branch')
    ap.add_argument('--chrome', default=None, help='Chrome/Chromium binary (default: Playwright chromium)')
    ap.add_argument('--widths', default='375,1300')
    a = ap.parse_args()
    from playwright.async_api import async_playwright
    content, n = body(a.alpha)
    roots = ['file://' + os.path.abspath(a.alpha) + '/', 'file://' + os.path.abspath(a.branch) + '/']
    tmp = tempfile.mkdtemp(prefix='mj-themes-check-')
    total = 0
    async with async_playwright() as p:
        br = await p.chromium.launch(executable_path=a.chrome, args=['--allow-file-access-from-files'])
        for w in map(int, a.widths.split(',')):
            for theme, css in THEMES.items():
                snaps, pages = [], []
                for i, root in enumerate((a.alpha, a.branch)):
                    fn = os.path.join(tmp, f'{theme}-{i}.html')
                    open(fn, 'w').write(page(root, css, content))
                    pg = await br.new_page(viewport={'width': w, 'height': 900})
                    await pg.goto('file://' + fn, wait_until='domcontentloaded', timeout=180000)
                    await pg.wait_for_timeout(4000)
                    snaps.append(await pg.evaluate(SNAP, roots))
                    pages.append(pg)
                A, B = snaps
                bad = [i for i in range(min(len(A), len(B))) if A[i][0] != B[i][0]]
                if len(A) != len(B):
                    bad.append(-1)
                total += len(bad)
                print(f'{w}px {theme}: templates {n}, elements {len(A)}, differences {len(bad)}')
                for i in bad[:10]:
                    if i < 0:
                        print('    element count differs', len(A), len(B)); continue
                    da, db = [await pg.evaluate(DETAIL, [i, roots]) for pg in pages]
                    d = [(k, da.get(k), db.get(k)) for k in sorted(set(da) | set(db)) if da.get(k) != db.get(k)]
                    print('   ', A[i][1], A[i][2][:60], d[:3])
                for pg in pages:
                    await pg.close()
        await br.close()
    print('OK: no differences' if total == 0 else f'FAIL: {total} differences')
    sys.exit(1 if total else 0)


asyncio.run(main())
