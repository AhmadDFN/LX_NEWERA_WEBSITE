"""Disposable-database browser smoke for the workspace modules and Lobby."""
import os
import re
import subprocess
from pathlib import Path

from playwright.sync_api import expect, sync_playwright

BASE = os.environ.get("LX_QA_BASE", "http://127.0.0.1:8091")
PASSWORD = os.environ["LX_QA_PASSWORD"]
TEMP = Path(os.environ["RUNNER_TEMP"])
OUT = TEMP / "lx-lobby-browser"
OUT.mkdir(exist_ok=True)
SIZES = [(390, 844), (768, 1024), (1024, 768), (1366, 768), (1440, 900)]
USERS = {"iRzell": 8, "qa-calendar-manager": 8, "qa-calendar-member": 5}
OLD_PATHS = {
    "/management/scrims/records?tab=matches": "Scrim Center & RSVP", "/management/players": "Anggota & Tim",
    "/management/staff": "Akun & Profil Pengurus", "/superadmin/accounts": "Akun & Profil Pengurus",
    "/superadmin/content": "Konten Publik", "/management/settings": "Konten Publik",
    "/management/logs": "Sistem", "/superadmin/system": "Sistem",
}
SEED = r"""
$owner = App\Models\User::where('username', 'iRzell')->sole();
$results = app(App\Services\ScrimResults::class);
foreach (['warfare' => ['winner' => 'lx'], 'detonation' => ['lx_rounds' => 9, 'opponent_rounds' => 13], 'operation' => ['placement' => 2, 'points' => 18]] as $slug => $game) {
    $division = App\Models\Division::where('slug', $slug)->sole();
    $team = App\Models\Team::firstOrCreate(['division_id' => $division->id, 'name' => 'QA '.ucfirst($slug)]);
    foreach (range(1, 3) as $i) {
        $player = App\Models\PlayerProfile::create(['ign' => "QA $slug $i", 'pathway' => 'competitive', 'status' => 'active']);
        $player->placements()->create(['division_id' => $division->id, 'team_id' => $team->id, 'slot' => 'starter'] + ($slug === 'warfare' ? ['squad_code' => 'A'] : []));
    }
    $event = App\Models\CalendarEvent::create(['title' => 'QA', 'category' => 'scrim', 'division_id' => $division->id, 'team_id' => $team->id, 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay(), 'status' => 'confirmed']);
    $match = App\Models\ScrimMatch::create(['calendar_event_id' => $event->id, 'division_id' => $division->id, 'team_id' => $team->id, 'status' => 'CONFIRMED', 'series_kind' => 'fixed', 'series_count' => 1, 'opponent' => "QA Lawan $slug"]);
    $results->save($match, 1, [['game_number' => 1] + $game], $owner->id);
    $results->finalize($match, 2, $owner->id);
}
App\Models\PlayerProfile::create(['ign' => 'QA Trial', 'pathway' => 'trial', 'status' => 'active']);
$division = App\Models\Division::where('slug', 'warfare')->sole();
App\Models\ScrimMatch::create(['division_id' => $division->id, 'version' => 1, 'status' => 'BID', 'opponent' => 'QA Negosiasi']);
$team = App\Models\Team::where('name', 'QA Warfare')->sole();
$event = App\Models\CalendarEvent::create(['title' => 'QA', 'category' => 'scrim', 'division_id' => $division->id, 'team_id' => $team->id, 'starts_at' => now()->addHours(2), 'ends_at' => now()->addHours(4), 'status' => 'confirmed']);
App\Models\ScrimMatch::create(['calendar_event_id' => $event->id, 'division_id' => $division->id, 'team_id' => $team->id, 'status' => 'CONFIRMED', 'series_kind' => 'bo', 'series_count' => 3, 'opponent' => 'QA Lawan']);
"""


def tinker(code):
    assert os.environ["DB_CONNECTION"] == "sqlite" and Path(os.environ["DB_DATABASE"]).parent == TEMP
    done = subprocess.run(["php", "artisan", "tinker", "--execute", code], capture_output=True, text=True)
    assert done.returncode == 0 and "Exception" not in done.stdout, done.stdout[-600:] + done.stderr[-600:]


def session(browser, username, theme):
    context = browser.new_context(viewport={"width": 1440, "height": 900}, color_scheme=theme, reduced_motion="reduce")
    context.add_cookies([{"name": "appearance", "value": theme, "url": BASE}])
    context.add_init_script(f"localStorage.setItem('appearance','{theme}')")
    page = context.new_page()
    page.set_default_timeout(12000)
    page.on("pageerror", lambda error: errors.append(f"{username} {theme}: {error}"))
    page.goto(BASE + "/login", wait_until="networkidle")
    page.locator("#login").fill(username)
    page.locator("#password").fill(PASSWORD)
    page.locator('[data-test="login-button"]').click()
    page.wait_for_url("**/dashboard")
    return page


def no_overflow(page, label):
    assert page.evaluate("document.documentElement.scrollWidth <= document.documentElement.clientWidth"), label


def modules(page):
    return page.get_by_role("navigation", name="Navigasi utama LX NEXUS", exact=True)


errors = []
with sync_playwright() as p:
    browser = p.chromium.launch()
    owner = session(browser, "iRzell", "dark")
    for name, size in (("empty-desktop", (1440, 900)), ("empty-mobile", (390, 844))):
        owner.set_viewport_size({"width": size[0], "height": size[1]})
        owner.screenshot(path=str(OUT / f"{name}.png"), full_page=True)
    tinker(SEED)

    for username, count in USERS.items():
        for theme in ("dark", "light"):
            page = session(browser, username, theme)
            expect(page.get_by_role("heading", name="Luxury Elite Tactical Overview", exact=True)).to_be_visible()
            for width, height in SIZES:
                label = (username, theme, width)
                page.set_viewport_size({"width": width, "height": height})
                no_overflow(page, label)
                expect(page.get_by_test_id("countdown").get_by_role("timer")).to_be_visible()
                for name in ("QA Warfare", "QA Lawan"):
                    lines = page.locator(".nx-hero").get_by_text(name, exact=True).evaluate(
                        "el => Math.round(el.getBoundingClientRect().height / parseFloat(getComputedStyle(el).lineHeight))")
                    assert lines == 1, (label, name, lines)
                if width >= 768:
                    expect(page.get_by_text("Developed by iRzell")).to_be_visible()
                    expect(modules(page).get_by_role("link")).to_have_count(count)
                    expect(modules(page).locator('[aria-current="page"]')).to_have_count(1)
                if width == 1366:
                    assert modules(page).locator(".lx-nexus-rail").evaluate("el => el.scrollHeight <= el.clientHeight"), label
                if width in (390, 768, 1440) and username != "qa-calendar-manager":
                    page.screenshot(path=str(OUT / f"{username}-{theme}-{width}.png"), full_page=True)
            admin = username != "qa-calendar-member"
            for locator in (page.get_by_role("link", name="+ Request / Buat Scrim"), page.get_by_role("heading", name="Perlu ditindak")):
                expect(locator).to_have_count(1 if admin else 0)
            operation = page.locator('a[href$="/battle-records?division=operation"]')
            expect(operation).to_contain_text("poin")
            expect(operation).not_to_contain_text("win rate")
            page.context.close()

    owner.set_viewport_size({"width": 1366, "height": 768})
    for path, module in OLD_PATHS.items():
        owner.goto(BASE + path)
        expect(modules(owner).locator('[aria-current="page"]')).to_have_text(re.compile(r"^\s*\d\d\s*" + re.escape(module) + r"\s*$"))
        no_overflow(owner, path)
    for path in ("/management", "/superadmin"):
        owner.goto(BASE + path)
        assert owner.url == BASE + "/dashboard", owner.url

    owner.goto(BASE + "/scrims?tab=all&page=2")
    owner.get_by_role("navigation", name="Filter divisi").get_by_role("link", name="DETONATION").click()
    owner.wait_for_url(BASE + "/scrims?division=detonation&tab=all")
    records = modules(owner).get_by_role("link", name="Battle Records & WR")
    expect(records).to_have_attribute("href", re.compile("division=detonation$"))
    records.click()
    owner.wait_for_url(BASE + "/battle-records?division=detonation")

    owner.goto(BASE + "/dashboard")
    answer = owner.get_by_role("group", name="RSVP Anda").get_by_role("button", name="IN", exact=False).first
    answer.focus()
    owner.keyboard.press("Enter")
    expect(answer).to_have_attribute("aria-pressed", "true")
    recent = owner.get_by_role("tab", name="Mendatang")
    recent.focus()
    owner.keyboard.press("ArrowRight")
    expect(owner.get_by_role("tab", name="7 hari terakhir")).to_have_attribute("aria-selected", "true")

    tinker("App\\Models\\ScrimMatch::where('opponent', 'QA Lawan')->update(['opponent' => str_repeat('W', 80)]);")
    owner.set_viewport_size({"width": 390, "height": 844})
    owner.reload()
    expect(owner.get_by_text("W" * 80).first).to_be_visible()
    expect(owner.get_by_test_id("countdown").get_by_role("timer")).to_be_visible()
    no_overflow(owner, "long opponent")
    small = owner.locator("main a:visible, main button:visible").evaluate_all(
        "els => els.filter(el => el.getBoundingClientRect().height < 44).map(el => el.innerText)")
    assert not small, small

    # A closed deadline must remove the controls on the next refresh without a reload.
    tinker("App\\Models\\ScrimMatch::where('opponent', str_repeat('W', 80))->update(['status' => 'LIVE']);")
    expect(owner.get_by_role("group", name="RSVP Anda")).to_have_count(0, timeout=20000)

    owner.set_viewport_size({"width": 1440, "height": 900})
    owner.goto(BASE + "/superadmin/system")
    owner.locator('[aria-label="View As: User"]:visible').click()
    owner.wait_for_url(BASE + "/dashboard")
    expect(modules(owner).get_by_role("link")).to_have_count(5)
    expect(owner.get_by_role("link", name="+ Request / Buat Scrim")).to_have_count(0)
    expect(owner.get_by_role("heading", name="Perlu ditindak")).to_have_count(0)
    browser.close()

assert not errors, errors
print("Lobby browser smoke passed")
