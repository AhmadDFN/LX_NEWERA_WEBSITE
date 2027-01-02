"""Disposable-database browser smoke for Home, the public roster, and the login page."""
import os
import subprocess
from pathlib import Path

from playwright.sync_api import expect, sync_playwright

BASE = os.environ.get("LX_QA_BASE", "http://127.0.0.1:8091")
TEMP = Path(os.environ["RUNNER_TEMP"])
OUT = TEMP / "lx-public-browser"
OUT.mkdir(exist_ok=True)
CAMPAIGN = {
    "id": "qa-public", "partnerName": "QA", "title": "QA Alliance", "mediaKind": "image",
    "postId": None, "sourceUrl": None, "mediaUrl": None, "endsAt": None,
}
SEED = r"""
$official = json_decode(file_get_contents(database_path('data/lx-official-1b4.json')), true);
foreach ($official['legacy'] as $i => $row) {
    DB::table('legacy_entries')->insert(Illuminate\Support\Arr::only($row, ['phase', 'title', 'body']) + ['is_verified' => true, 'display_order' => $i]);
}
foreach ($official['achievements'] as $row) {
    DB::table('achievements')->insert(Illuminate\Support\Arr::only($row, ['title', 'source_url']) + ['is_verified' => true]);
}
$team = fn ($slug, $name) => App\Models\Division::where('slug', $slug)->sole()->teams()->create(['name' => $name]);
$warfare = $team('warfare', 'QA Publik');
$team('detonation', 'QA Tanpa Profil');
App\Models\PlayerProfile::create(['ign' => 'QA Publik 1', 'pathway' => 'competitive', 'status' => 'active', 'publish_consent' => true])
    ->placements()->create(['division_id' => $warfare->division_id, 'team_id' => $warfare->id, 'slot' => 'starter']);
"""


def seed():
    assert os.environ["DB_CONNECTION"] == "sqlite" and Path(os.environ["DB_DATABASE"]).parent == TEMP
    done = subprocess.run(["php", "artisan", "tinker", "--execute", SEED], capture_output=True, text=True)
    assert done.returncode == 0 and "Exception" not in done.stdout, done.stdout[-600:] + done.stderr[-600:]


def visit(browser, width, height, path, campaign=None, motion="reduce", script=""):
    context = browser.new_context(viewport={"width": width, "height": height}, reduced_motion=motion, has_touch=width < 1024)
    context.add_init_script(script)
    context.route("**/alliance/featured", lambda route: route.fulfill(json={"campaign": campaign}))
    page = context.new_page()
    page.set_default_timeout(12000)
    page.on("pageerror", lambda error: errors.append(f"{width} {path}: {error}"))
    page.goto(BASE + path, wait_until="networkidle")
    assert page.evaluate("document.documentElement.scrollWidth === innerWidth"), (width, path)
    return page


def shot(page, name):
    page.screenshot(path=str(OUT / f"{name}.png"))


seed()
errors = []
with sync_playwright() as p:
    browser = p.chromium.launch()
    for width, height in [(360, 740), (390, 844)]:
        page = visit(browser, width, height, "/")
        bar = page.get_by_role("navigation", name="Waypoint mobile")
        expect(bar).to_have_css("opacity", "1")
        shot(page, f"home-{width}-top")
        # Reading down hides the bar; scrolling back up returns it.
        for _ in range(4):
            page.mouse.wheel(0, 400)
            page.wait_for_timeout(120)
        expect(bar).to_have_css("opacity", "0")
        expect(bar).to_have_css("pointer-events", "none")
        shot(page, f"home-{width}-down")
        page.mouse.wheel(0, -200)
        expect(bar).to_have_css("opacity", "1")
        # A jump from the bar keeps it on screen and moves its own marker.
        bar.get_by_role("link", name="04 • LEGACY").tap()
        expect(bar.get_by_role("link", name="04 • LEGACY")).to_have_attribute("aria-current", "location")
        expect(bar).to_have_css("opacity", "1")
        source = page.get_by_role("button", name="LIHAT SUMBER").first
        source.scroll_into_view_if_needed()
        page.wait_for_timeout(1700)
        page.mouse.wheel(0, 120)
        expect(bar).to_have_css("opacity", "0")
        shot(page, f"home-{width}-legacy")
        # Keyboard focus brings the hidden bar back.
        page.keyboard.press("Tab")
        bar.get_by_role("link", name="01 • HOME").focus()
        expect(bar).to_have_css("opacity", "1")
        page.context.close()

    page = visit(browser, 1366, 768, "/", CAMPAIGN)
    expect(page.get_by_role("button", name="Featured Alliance QA Alliance")).to_be_visible()
    expect(page.locator("[data-alliance-panel]")).to_have_count(0)
    expect(page.get_by_role("heading", name="Precision is Our Luxury.")).to_be_visible()
    expect(page.get_by_role("link", name="INFO REKRUTMEN")).to_be_visible()
    shot(page, "home-1366-top")
    nav = page.get_by_role("navigation", name="Navigasi utama")
    highlighted = nav.locator('[data-active="true"]')
    expect(highlighted).to_have_text("HOME")
    for section, label in [("community", "COMMUNITY"), ("pengurus", "PENGURUS"), ("legacy", "LEGACY"), ("roster-preview", "ROSTER"), ("hero", "HOME")]:
        page.evaluate("id => window.scrollTo(0, document.getElementById(id).getBoundingClientRect().top + scrollY - 80)", section)
        expect(highlighted).to_have_count(1)
        expect(highlighted).to_have_text(label, ignore_case=True)
        if section in ("pengurus", "legacy"):
            page.wait_for_timeout(300)
            shot(page, f"home-1366-{section}")
    expect(page.get_by_text("7 DIVISI • 1 KELUARGA • 1 IDENTITAS")).to_be_attached()
    expect(page.get_by_text("9 DIVISI")).to_have_count(0)
    expect(page.get_by_text("Juara 3 — Turnamen Nasional Delta Force")).to_be_attached()
    page.context.close()

    for width, height in [(390, 844), (1366, 768)]:
        page = visit(browser, width, height, "/roster")
        teams = page.get_by_role("region", name="Format tim")
        expect(teams).to_contain_text("1 profil publik")
        expect(teams).to_contain_text("Belum ada profil publik.")
        expect(teams.get_by_text("0/5")).to_have_count(0)
        expect(teams.get_by_text("1/20")).to_have_count(0)
        shot(page, f"roster-{width}")
        page.context.close()

        page = visit(browser, width, height, "/login")
        for english in ("Username or Email", "Forgot your password?", "Remember me", "Log in"):
            expect(page.get_by_text(english, exact=True)).to_have_count(0)
        expect(page.get_by_role("link", name="Lupa kata sandi?")).to_be_visible()
        page.get_by_label("Username atau email").fill("qa-tidak-ada")
        page.locator("#password").fill("salah")
        page.get_by_role("button", name="Masuk", exact=True).click()
        expect(page.get_by_text("Username, email, atau kata sandi tidak cocok.")).to_be_visible()
        shot(page, f"login-{width}")
        page.context.close()

    for width, height in [(360, 740), (390, 844), (768, 1024), (1024, 768), (1366, 768)]:
        page = visit(browser, width, height, "/draft")
        fits = lambda: page.evaluate("document.documentElement.scrollWidth === innerWidth")
        sent = []
        page.on("request", lambda request: sent.append(request.url))
        page.get_by_label("Tulis satu nama per baris").fill(
            "\n".join(f"QA {i:02d}{', Pro' if i <= 6 else ''}" for i in range(1, 20)) + "\nQA 19")
        page.get_by_role("button", name="Tambah", exact=True).click()
        expect(page.get_by_text("19 pemain, 6 Pro, 0/40 slot terisi")).to_be_visible()
        expect(page.get_by_text("Sudah ada dan belum ditambahkan: QA 19")).to_be_visible()
        page.get_by_role("button", name="Lewati").click()
        assert fits(), width
        shot(page, f"draft-{width}-players")
        page.get_by_role("button", name="Lanjut ke Arena").click()
        page.get_by_role("button", name="Putar", exact=True).click()
        expect(page.get_by_text("Sisa 18 pemain")).to_be_visible()
        assert fits(), width
        shot(page, f"draft-{width}-arena")
        page.get_by_role("button", name="Langsung hasil").click()
        # Six Pro players over two factions are always three and three.
        expect(page.get_by_role("region", name="Isi tim").get_by_text("pemain, 3 Pro")).to_have_count(2)
        page.get_by_role("button", name="Lihat hasil").click()
        page.get_by_role("button", name="Jadikan QA 01 leader").click()
        expect(page.get_by_text("Leader", exact=True)).to_be_visible()
        assert fits(), width
        shot(page, f"draft-{width}-result")
        assert not any("QA" in url for url in sent), sent
        page.reload(wait_until="networkidle")
        expect(page.get_by_text("19 pemain, 6 Pro, 19/40 slot terisi")).to_be_visible()
        page.get_by_role("button", name="Hapus semua").click()
        page.get_by_role("button", name="Ya, hapus semua").click()
        expect(page.get_by_text("0 pemain, 0 Pro, 0/40 slot terisi")).to_be_visible()
        page.context.close()
    page = visit(browser, 390, 844, "/draft")
    sent = []
    page.on("request", lambda req: sent.append(req.url + (req.post_data or "")))
    with page.expect_download() as template:
        page.get_by_role("button", name="Unduh templat CSV").click()
    assert template.value.path().read_text(encoding="utf-8-sig").strip() == "Nama,Tipe"
    sample = 'Nama;Tipe\nQA_PRIVATE;Pro\nqa_private;Normal\nSKIP;wrong\n"Nama, B";Normal'
    page.locator('input[type=file]').set_input_files(
        {"name": "pemain.csv", "mimeType": "text/csv", "buffer": sample.encode()})
    expect(page.get_by_text("2 siap ditambahkan · 2 dilewati")).to_be_visible()
    expect(page.get_by_text("0 pemain, 0 Pro, 0/40 slot terisi")).to_be_visible()
    page.get_by_role("button", name="Tambahkan 2 pemain").click()
    expect(page.get_by_text("2 pemain, 1 Pro, 0/40 slot terisi")).to_be_visible()
    page.get_by_role("button", name="Lanjut ke Arena").click()
    page.get_by_role("button", name="Langsung hasil").click()
    page.get_by_role("button", name="Lihat hasil").click()
    page.get_by_label("Tampilkan tanda Pro").uncheck()
    with page.expect_download() as csv:
        page.get_by_role("button", name="Unduh CSV").click()
    text = csv.value.path().read_text(encoding="utf-8-sig")
    assert 'QA_PRIVATE' in text and '"Nama, B"' in text and 'Pro' not in text and 'SKIP' not in text
    with page.expect_download() as png:
        page.get_by_role("button", name="Unduh PNG").click()
    assert png.value.path().read_bytes().startswith(b"\x89PNG\r\n\x1a\n")
    assert not any("QA_PRIVATE" in item for item in sent)
    page.context.close()

    # Both spreadsheet variants must produce the same roster before the map draw.
    for width, sample in [(375, '"Nama,Tipe"\n"A,Pro"\n"B,Normal"'), (390, 'Nama\nA;Pro\nB;Normal')]:
        page = visit(browser, width, 844, "/draft")
        page.locator("input[type=file]").set_input_files(
            {"name": "sheet.csv", "mimeType": "text/csv", "buffer": sample.encode()})
        page.get_by_role("button", name="Tambahkan 2 pemain").click()
        expect(page.get_by_text("2 pemain, 1 Pro, 0/40 slot terisi")).to_be_visible()
        page.get_by_label("Aktifkan Map Draw").check()
        page.get_by_role("button", name="Lanjut ke Arena").click()
        page.get_by_role("button", name="Langsung hasil").click()
        page.get_by_role("button", name="Lanjut ke Map Draw").click()
        page.get_by_label("Mode permainan").select_option("detonation")
        page.get_by_role("button", name="BO4").click()
        expect(page.get_by_role("button", name="Undi semua map")).to_be_disabled()
        page.get_by_label("Mode permainan").select_option("operation")
        page.get_by_text("Pool map", exact=False).click()
        page.get_by_label("Zero Dam").uncheck()
        page.get_by_role("button", name="Undi satu map").click()
        page.get_by_role("button", name="Undi sisanya").click()
        expect(page.get_by_role("dialog")).to_have_count(0)
        picks = page.evaluate("JSON.parse(localStorage.getItem('lx-draft-maps-v1')).picks")
        assert len(set(picks)) == 4 and 'Zero Dam' not in picks
        assert page.evaluate("document.documentElement.scrollWidth === innerWidth")
        shot(page, f"map-draw-{width}")
        page.reload(wait_until="networkidle")
        page.get_by_role("button", name="3. Map Draw").click()
        for name in picks:
            expect(page.get_by_role("group", name="Urutan map")).to_contain_text(name)
        page.get_by_role("button", name="Undi ulang seri").click()
        expect(page.get_by_text("Riwayat undian (1)")).to_be_visible()
        page.get_by_role("button", name="Lihat hasil").click()
        expect(page.get_by_text("Operation · BO4 (4 game tetap)")).to_be_visible()
        with page.expect_download() as csv:
            page.get_by_role("button", name="Unduh CSV").click()
        text = csv.value.path().read_text(encoding="utf-8-sig")
        assert '"Map 4"' in text and 'Operation · BO4' in text and "Zero Dam" not in text
        with page.expect_download() as png:
            page.get_by_role("button", name="Unduh PNG").click()
        assert png.value.path().read_bytes().startswith(b"\x89PNG\r\n\x1a\n")
        page.context.close()

    browser.close()

    # The 3D film, drawn in software. The slowed clocks stand in for a real graphics card
    # and keep a film running long enough to press its buttons.
    browser = p.chromium.launch(args=["--use-angle=swiftshader", "--enable-unsafe-swiftshader"])
    steady = "const now = performance.now.bind(performance); performance.now = () => now() / 50;" \
        "const date = Date.now.bind(Date), start = date(); Date.now = () => start + (date() - start) / 6;"
    no_webgl = """const get = HTMLCanvasElement.prototype.getContext;
        HTMLCanvasElement.prototype.getContext = function (kind, ...rest) {
            return kind.startsWith('webgl') ? null : get.call(this, kind, ...rest);
        };"""

    def arena(width, height, script):
        page = visit(browser, width, height, "/draft", motion="no-preference", script=script)
        page.get_by_role("button", name="Isi 40 contoh").click()
        page.get_by_role("button", name="Lanjut ke Arena").click()
        return page

    for width, height in [(360, 740), (1366, 768)]:
        page = arena(width, height, steady)
        expect(page.locator("[data-film=ready]")).to_be_visible(timeout=30000)
        page.get_by_role("button", name="Putar", exact=True).click()
        expect(page.locator("[data-film=playing]")).to_be_visible()
        shot(page, f"draft-{width}-film")
        page.get_by_role("button", name="Lewati").click()
        expect(page.get_by_text("Sisa 39 pemain")).to_be_visible()
        # Every animation shows a draw that is already made, so each one seats one player.
        for left, style in enumerate(["Radar", "Kartu", "Roda"]):
            page.get_by_role("button", name=style, exact=True).click()
            page.get_by_role("button", name="Putar", exact=True).click()
            expect(page.locator("[data-film=playing]")).to_be_visible()
            hud = page.locator("[data-film] [data-shot]")
            expect(hud).to_have_count(1)
            page.wait_for_timeout(1500)
            shot(page, f"draft-{width}-{style.lower()}")
            page.get_by_role("button", name="Lewati").click()
            expect(page.get_by_text(f"Sisa {38 - left} pemain")).to_be_visible()
            expect(hud).to_have_count(0)
        page.get_by_role("button", name="Campur").click()
        # Full screen keeps its own controls, and its last button leads back to the page.
        page.get_by_role("button", name="Layar penuh", exact=True).click()
        expect(page.locator("[data-full=true]")).to_be_visible()
        expect(page.get_by_role("button", name="Putar", exact=True)).to_be_in_viewport()
        sound = page.get_by_role("button", name="Suara animasi")
        expect(sound).to_have_attribute("aria-pressed", "true")
        sound.click()
        expect(sound).to_have_attribute("aria-pressed", "false")
        shot(page, f"draft-{width}-full")
        page.get_by_role("button", name="Keluar dari layar penuh").click()
        expect(page.locator("[data-full=false]")).to_be_visible()
        # One wave is one player for each of the ten teams.
        page.get_by_role("button", name="Putar semua").click()
        page.get_by_role("button", name="Berhenti").click()
        page.get_by_role("button", name="Lewati").click()
        expect(page.get_by_text("Sisa 26 pemain")).to_be_visible()
        # A draw stands when its film is cut short, by another step or by a reload.
        page.get_by_role("button", name="Putar", exact=True).click()
        page.get_by_role("button", name="Lewati").wait_for()
        page.get_by_role("button", name="3. Hasil").click()
        expect(page.get_by_text("15/40 slot terisi")).to_be_visible()
        page.get_by_role("button", name="2. Arena").click()
        page.get_by_role("button", name="Putar", exact=True).click()
        page.get_by_role("button", name="Lewati").wait_for()
        page.reload(wait_until="networkidle")
        expect(page.get_by_text("16/40 slot terisi")).to_be_visible()
        page.get_by_role("button", name="2. Arena").click()
        page.get_by_role("button", name="Langsung hasil").click()
        expect(page.get_by_role("region", name="Isi tim").get_by_text("20 pemain, 5 Pro")).to_have_count(2)
        assert page.evaluate("document.documentElement.scrollWidth === innerWidth"), width
        shot(page, f"draft-{width}-board")
        page.context.close()

    page = arena(390, 844, no_webgl)
    expect(page.get_by_text("Arena memakai tampilan tanpa 3D")).to_be_visible(timeout=30000)
    page.get_by_role("button", name="Putar", exact=True).click()
    expect(page.get_by_text("Sisa 39 pemain")).to_be_visible()
    page.context.close()
    browser.close()

    # Keep the compositor on Chromium defaults when exercising the CSS fallback.
    browser = p.chromium.launch(args=["--enable-unsafe-swiftshader"])
    for quality, script in [("light", ""), ("full", no_webgl)]:
        page = visit(browser, 390, 844, "/draft", motion="no-preference", script=script)
        page.get_by_label("Aktifkan Map Draw").check()
        page.get_by_role("button", name="3. Map Draw").click()
        page.get_by_label("Kualitas animasi map").select_option(quality)
        page.get_by_role("button", name="BO3").click()
        page.get_by_role("button", name="Undi satu map").click()
        dialog = page.get_by_role("dialog", name="Film undian map")
        expect(dialog).to_be_visible()
        before = page.evaluate("localStorage.getItem('lx-draft-maps-v1')")
        dialog.get_by_role("button", name="Layar penuh").click()
        dialog.get_by_role("button", name="Bisukan").click()
        dialog.get_by_role("button", name="Lewati").click()
        page.get_by_role("button", name="Putar ulang film").click()
        expect(dialog).to_be_visible()
        page.keyboard.press("Escape")
        expect(dialog).not_to_be_visible()
        assert before == page.evaluate("localStorage.getItem('lx-draft-maps-v1')")
        if quality == "full":
            page.get_by_role("button", name="Undi sisanya").click()
            expect(dialog.get_by_text("Peta 02 / 03")).to_be_visible(timeout=15000)
            expect(dialog.get_by_text("Peta 03 / 03")).to_be_visible()
            expect(dialog).not_to_be_visible(timeout=6000)
        page.context.close()

    browser.close()

assert not errors, errors
print("PASS: public Home, roster, login, and LX Draft at phone and laptop widths.")
