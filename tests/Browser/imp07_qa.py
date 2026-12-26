"""Run from checkout root: python tests/Browser/imp07_qa.py"""
import base64
from collections import Counter
import http.client
import os
from pathlib import Path
import secrets
import socket
import subprocess
import tempfile
import time
from urllib.parse import unquote, urlsplit

from playwright.sync_api import sync_playwright, Error

SIZES = [(360, 800), (390, 844), (412, 915), (768, 1024), (1024, 768), (1366, 768), (1920, 1080)]
PATHS = {'public': ['/', '/roster', '/recruitment'], 'user': ['/dashboard'],
         'management': ['/dashboard', '/management/accounts'], 'superadmin': ['/dashboard', '/superadmin/logs']}
PUBLIC = Path('public').resolve()
TOKEN = secrets.token_hex(24)
errors = Counter()


def check(page, path, theme, label):
    response = page.goto(origin + path, wait_until='domcontentloaded')
    if response.status != 200 or page.url != origin + path:
        errors[label, 'HTTP', response.status] += 1
        return 0
    page.wait_for_function("document.body.innerText.trim().length > 10")
    if not page.locator('script[src*="/build/"]').count():
        raise RuntimeError('Wrong bundle')
    if path == '/':
        page.keyboard.press('Escape')
    page.evaluate('document.fonts.ready.then(() => true)')
    for width, height in SIZES:
        page.set_viewport_size(dict(width=width, height=height))
        page.evaluate('new Promise(r => requestAnimationFrame(() => requestAnimationFrame(() => r(true))))')
        page.keyboard.press('Tab')
        checks = page.evaluate("""theme => {
            const root = document.documentElement, el = document.activeElement;
            const box = el.getBoundingClientRect();
            return {
                overflow: root.scrollWidth <= root.clientWidth,
                keyboard: el !== document.body && box.width > 0 && box.height > 0 &&
                    box.right > 0 && box.left < innerWidth && box.bottom > 0 && box.top < innerHeight,
                theme: root.classList.contains('dark') === (theme === 'dark') && root.style.colorScheme === theme,
                reduced: matchMedia('(prefers-reduced-motion: reduce)').matches &&
                    !document.getAnimations().some(a => a.playState === 'running' && a.effect.getTiming().iterations === Infinity),
            };
        }""", theme)
        for key, passed in checks.items():
            if not passed:
                errors[label, key, width] += 1
    return len(SIZES)


def intercept(route):
    url = urlsplit(route.request.url)
    if not route.request.url.startswith(origin + '/'):
        return route.abort()
    file = (PUBLIC / unquote(url.path[1:])).resolve()
    if file.is_relative_to(PUBLIC) and file.suffix.lower() in {
        '.js', '.css', '.svg', '.webp', '.png', '.jpeg', '.jpg', '.ico', '.woff2', '.mp4', '.webm', '.avif', '.gif', '.ttf',
    } and file.is_file():
        return route.fulfill(path=file)
    if route.request.method not in ('GET', 'HEAD') and (route.request.method, url.path) not in {
        ('POST', '/login'), ('POST', '/view-as'), ('DELETE', '/view-as'),
    }:
        return route.abort()
    route.continue_(headers={**route.request.headers, 'x-imp07': TOKEN})


def interactions(page, label):
    for width in (360, 1366):
        page.set_viewport_size(dict(width=width, height=800))
        stage = 'log'
        try:
            row = page.get_by_role('button').filter(has_text='QA drawer')
            row.press('Enter')
            drawer = page.locator('dialog[open]').filter(has_text='QA drawer')
            drawer.wait_for()
            page.wait_for_function("new URL(location.href).searchParams.has('selected') && document.activeElement.closest('dialog') !== null")
            stage = 'Escape'
            page.keyboard.press('Escape')
            drawer.wait_for(state='hidden')
            page.wait_for_function("!new URL(location.href).searchParams.has('selected')")
            if not row.evaluate('el => el === document.activeElement'):
                errors[label, 'restore', width] += 1
            if width == 360:
                stage = 'menu'
                menu = page.locator('[aria-controls=lx-mobile-menu]')
                menu.press('Enter')
                page.locator('#lx-mobile-menu[open]').wait_for()
                page.keyboard.press('Escape')
                page.locator('#lx-mobile-menu[open]').wait_for(state='hidden')
                menu.press('Enter')
            stage = 'preview'
            page.locator('[aria-label="View As: User"]:visible').press('Enter')
            leave = page.locator('.lx-view-as [aria-label="Keluar pratinjau"]')
            leave.wait_for()
            if page.locator('nav a[href^="/superadmin"]:visible').count() or page.evaluate('document.documentElement.scrollWidth > innerWidth'):
                errors[label, 'preview nav', width] += 1
            stage = 'exit'
            if page.locator('#lx-mobile-menu[open]').count():
                errors[label, 'preview blocked by drawer', width] += 1
                page.keyboard.press('Escape')
                page.locator('#lx-mobile-menu[open]').wait_for(state='hidden')
            with page.expect_response(lambda res: res.url == origin + '/view-as' and res.request.method == 'DELETE') as result:
                leave.press('Enter')
            if result.value.status not in (302, 303):
                errors[label, 'exit status', width] += 1
            stage = 'redirect'
            page.wait_for_url(origin + '/dashboard')
            leave.wait_for(state='hidden')
            page.goto(origin + '/superadmin/logs')
            row.wait_for()
        except Error:
            errors[label, stage, width] += 1
            page.goto(origin + '/superadmin/logs')


def run(browser):
    count = 0
    for role, paths in PATHS.items():
        for theme in ('dark', 'light'):
            ctx = browser.new_context(service_workers='block', reduced_motion='reduce', color_scheme=theme)
            ctx.route('**/*', intercept)
            ctx.route_web_socket('**/*', lambda ws: ws.close())
            ctx.add_init_script(f"localStorage.setItem('appearance','{theme}')")
            page = ctx.new_page()
            page.set_default_timeout(6000)
            label = role + ':' + theme
            page.on('pageerror', lambda _: errors.update([(label, 'JS')]))
            page.on('response', lambda res: errors.update([(label, 'server')]) if res.status >= 500 else None)
            try:
                if role != 'public':
                    page.goto(origin + paths[0])
                    page.locator('#login').fill('iRzell' if role == 'superadmin' else 'qa-' + role)
                    page.locator('#password').fill(TOKEN)
                    page.locator('[data-test="login-button"]').click()
                    page.wait_for_url(origin + paths[0])
                for path in paths:
                    label = role + ':' + theme + path
                    count += check(page, path, theme, label)
                    if path == '/superadmin/logs':
                        interactions(page, label)
            except Error as exc:
                errors[label, type(exc).__name__] += 1
            finally:
                ctx.close()
            print(label, count, flush=True)
    print('Measured', count, 'of', sum(map(len, PATHS.values())) * 2 * len(SIZES))
    for issue, total in errors.items():
        print(issue, total)


def serve(tmp):
    for folder in ('framework/views', 'framework/sessions', 'framework/cache/data', 'logs'):
        (tmp / 'storage' / folder).mkdir(parents=True)
    (tmp / 'qa.sqlite').touch(exist_ok=False)
    d = tmp.as_posix()
    env = {k: os.environ[k] for k in ('SYSTEMROOT', 'PATH', 'WINDIR') if k in os.environ}
    env.update(APP_ENV='testing', APP_URL=origin, APP_KEY='base64:' + base64.b64encode(os.urandom(32)).decode(),
               DB_URL='', DB_CONNECTION='sqlite', DB_DATABASE=d + '/qa.sqlite', IMP07_DIR=d, IMP07_TOKEN=TOKEN,
               TMP=d, TEMP=d, LOG_CHANNEL='null', SESSION_DRIVER='file', CACHE_STORE='array',
               MAIL_MAILER='array', QUEUE_CONNECTION='null', BCRYPT_ROUNDS='4')
    for key in ('CONFIG', 'ROUTES', 'EVENTS', 'SERVICES', 'PACKAGES'):
        env[f'APP_{key}_CACHE'] = d + '/' + key + '.php'
    router = str(Path(__file__).with_name('imp07_router.php').resolve())
    php = ['php', '-d', 'allow_url_fopen=0', '-d', 'display_errors=0', '-d', 'disable_functions=curl_exec,curl_multi_exec,fsockopen,stream_socket_client,mail']
    args = dict(stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    result = subprocess.run(php + [router], env=env, **args)
    if result.returncode:
        raise RuntimeError(f'Fixture setup: {result.returncode}')
    server = subprocess.Popen(php + ['-S', f'127.0.0.1:{port}', '-t', 'public', router], env=env, stderr=subprocess.DEVNULL)
    try:
        for _ in range(30):
            time.sleep(.1)
            if server.poll() is not None:
                raise RuntimeError('Server exited')
            try:
                conn = http.client.HTTPConnection('127.0.0.1', port, timeout=5)
                conn.request('GET', '/__probe', headers={'X-Imp07': TOKEN})
                resp = conn.getresponse()
                print('probe', resp.status)
                body = resp.read().strip()
                if body != b'isolated':
                    raise RuntimeError('Isolation failed')
                conn.close()
                break
            except ConnectionRefusedError:
                continue
        else:
            raise RuntimeError('No server')
        with sync_playwright() as pw:
            browser = pw.chromium.launch(args=['--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1'])
            run(browser)
            browser.close()
    finally:
        server.terminate()
        server.wait()


if __name__ == '__main__':
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        port = sock.getsockname()[1]
    origin = f'http://127.0.0.1:{port}'
    with tempfile.TemporaryDirectory(dir=os.environ['TMPDIR'], prefix='imp07-') as scratch:
        serve(Path(scratch).resolve())
    if Path(scratch).exists() or errors:
        raise SystemExit(1)
