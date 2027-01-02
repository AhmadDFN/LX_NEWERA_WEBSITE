"""Disposable-database browser smoke for the roster directory, lineups and the media gallery."""
import os
import re
import subprocess
from pathlib import Path

from playwright.sync_api import expect, sync_playwright

BASE = os.environ.get("LX_QA_BASE", "http://127.0.0.1:8091")
PASSWORD = os.environ["LX_QA_PASSWORD"]
TEMP = Path(os.environ["RUNNER_TEMP"])
OUT = TEMP / "lx-roster-media-browser"
OUT.mkdir(exist_ok=True)
SIZES = [(390, 844), (768, 1024), (1440, 900)]
SEED = r"""
$team = fn ($slug, $name) => App\Models\Division::where('slug', $slug)->sole()->teams()->create(['name' => $name]);
$place = fn ($player, $team, $slot, $squad = null) => $player->placements()->create(['division_id' => $team->division_id, 'team_id' => $team->id, 'slot' => $slot, 'squad_code' => $squad]);
$player = fn ($ign, $extra = []) => App\Models\PlayerProfile::create(['ign' => $ign] + $extra + ['pathway' => 'competitive', 'status' => 'active', 'publish_consent' => true]);
$warfare = $team('warfare', 'QA Warfare');
$operation = $team('operation', 'QA Operation');
$detonation = $team('detonation', 'QA Penuh');
foreach (range(1, 30) as $i) {
    $member = $player(sprintf('QA %02d', $i), ['pathway' => $i > 20 ? 'trial' : 'competitive']);
    if ($i <= 8) {
        $place($member, $warfare, 'starter', $i <= 4 ? 'ALPHA' : ($i <= 6 ? 'BRAVO' : null));
    }
}
$place(App\Models\PlayerProfile::where('ign', 'QA 20')->sole(), $operation, 'starter');
foreach (range(1, App\Services\GovernanceRules::quota('detonation')['starter'] + 1) as $i) {
    $place($player("QA Lebih $i"), $detonation, 'starter');
}
App\Models\PlayerProfile::where('ign', 'QA 01')->sole()->gameAccounts()->create(['game_slug' => 'delta-force', 'account_uid' => 'QA-UID-1']);
"""


MEDIA_SEED = r"""
$owner = App\Models\User::where('username', 'iRzell')->sole();
$results = app(App\Services\ScrimResults::class);
foreach (['warfare' => ['winner' => 'lx'], 'operation' => ['placement' => 2, 'points' => 18]] as $slug => $game) {
    $division = App\Models\Division::where('slug', $slug)->sole();
    $event = App\Models\CalendarEvent::create(['title' => 'QA', 'category' => 'scrim', 'division_id' => $division->id, 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay(), 'status' => 'confirmed']);
    $match = App\Models\ScrimMatch::create(['calendar_event_id' => $event->id, 'division_id' => $division->id, 'status' => 'CONFIRMED', 'series_kind' => 'fixed', 'series_count' => 1, 'opponent' => "QA Lawan $slug"]);
    $results->save($match, 1, [['game_number' => 1] + $game], $owner->id);
    $results->finalize($match, 2, $owner->id);
    (new App\Models\ScrimMedia)->forceFill(['scrim_match_id' => $match->id, 'uploaded_by' => $owner->id, 'kind' => 'vod', 'vod_url' => 'https://youtu.be/abcdefghijk'])->save();
}
App\Models\ScrimMatch::create(['division_id' => $division->id, 'version' => 1, 'status' => 'CANCELLED', 'opponent' => 'QA Batal']);
"""


def tinker(code):
    assert os.environ["DB_CONNECTION"] == "sqlite" and Path(os.environ["DB_DATABASE"]).parent == TEMP
    done = subprocess.run(["php", "artisan", "tinker", "--execute", code], capture_output=True, text=True)
    assert done.returncode == 0 and "Exception" not in done.stdout, done.stdout[-600:] + done.stderr[-600:]
    return done.stdout.strip()


def session(browser, username, theme="dark"):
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


def targets(page, label):
    small = page.locator("main a:visible, main button:visible, dialog[open] button:visible").evaluate_all(
        "els => els.filter(el => el.getBoundingClientRect().height < 43.5).map(el => el.innerText)")
    assert not small, (label, small)


def shots(page, name):
    for width, height in SIZES:
        page.set_viewport_size({"width": width, "height": height})
        no_overflow(page, (name, width))
        if width < 768:
            targets(page, (name, width))
        page.screenshot(path=str(OUT / f"{name}-{width}.png"), full_page=True)


def roster(page):
    dialog = page.get_by_role("dialog")
    save = dialog.get_by_role("button", name="Simpan pemain")
    section = lambda name: dialog.get_by_role("group", name="Bagian profil").get_by_role("button", name=name)

    # The search covers the whole roster, not only the first 24 cards.
    page.goto(BASE + "/management/roster")
    expect(page.get_by_text("Halaman 1 dari 2")).to_be_visible()
    expect(page.get_by_role("button", name=re.compile("QA 30"))).to_have_count(0)
    shots(page, "directory")
    page.get_by_label("Cari IGN").fill("QA 30")
    card = page.get_by_role("button", name=re.compile("QA 30"))
    card.click()
    expect(dialog.get_by_role("heading", name="QA 30")).to_be_visible()
    shots(page, "panel")
    section("Identitas").click()
    dialog.get_by_label("IGN", exact=True).fill("QA 30 Baru")

    # Unsaved input survives a section change and asks before it is thrown away.
    section("Publikasi").click()
    asked = []
    page.once("dialog", lambda box: (asked.append(box.message), box.dismiss()))
    page.keyboard.press("Escape")
    assert asked and "belum disimpan" in asked[0], asked
    expect(save).to_be_visible()

    # An error opens the section that holds the wrong field.
    section("Identitas").click()
    dialog.get_by_label("UID Delta Force").fill("QA-UID-1")
    section("Publikasi").click()
    save.click()
    expect(dialog.get_by_role("alert")).to_be_visible()
    expect(section("Identitas")).to_have_attribute("aria-pressed", "true")
    dialog.get_by_label("UID Delta Force").fill("QA-UID-30")
    save.click()
    expect(dialog).to_have_count(0)
    page.get_by_role("button", name=re.compile("QA 30 Baru")).click()
    section("Identitas").click()
    expect(dialog.get_by_label("UID Delta Force")).to_have_value("QA-UID-30")
    page.keyboard.press("Escape")
    expect(dialog).to_have_count(0)

    # A new player opens on Identitas and lands in the directory.
    page.get_by_role("button", name="+ Tambah Pemain").click()
    expect(section("Identitas")).to_have_attribute("aria-pressed", "true")
    dialog.get_by_label("IGN", exact=True).fill("QA Tambahan")
    save.click()
    expect(dialog).to_have_count(0)
    page.get_by_label("Cari IGN").fill("QA Tambahan")
    page.get_by_role("button", name=re.compile("QA Tambahan")).click()
    section("Akun").click()
    page.once("dialog", lambda box: box.accept())
    dialog.get_by_role("button", name="Hapus permanen").click()
    expect(dialog).to_have_count(0)
    expect(page.get_by_text("Tidak ada pemain yang cocok")).to_be_visible()

    # Filling a Warfare slot keeps the Operation team.
    page.goto(BASE + "/management/roster?tab=teams")
    page.get_by_role("navigation", name="Pilih tim").get_by_role("link", name=re.compile("QA Warfare")).click()
    board = page.get_by_role("region", name="QA Warfare")
    expect(board).to_contain_text("8/")
    shots(page, "lineup")
    page.get_by_role("button", name="+ Isi slot starter").first.click()
    dialog.get_by_label("Cari IGN").fill("QA 20")
    expect(dialog.get_by_role("listitem")).to_have_count(1)
    shots(page, "picker")
    dialog.get_by_label("Kode skuad (opsional)").fill("ALPHA")
    dialog.get_by_role("button", name=re.compile("QA 20")).click()
    expect(dialog).to_have_count(0)
    expect(board).to_contain_text("9/")
    page.locator("main").get_by_role("button", name=re.compile("QA 20")).click()
    expect(dialog.get_by_label("Tim Hazard Operations 3v3")).not_to_have_value("")
    expect(dialog.get_by_label("Tim Havoc Warfare")).not_to_have_value("")
    dialog.get_by_role("button", name="Tutup", exact=True).click()
    expect(dialog).to_have_count(0)

    # Over Capacity keeps every player and offers no starter slot.
    page.get_by_role("navigation", name="Pilih tim").get_by_role("link", name=re.compile("QA Penuh")).click()
    full = page.get_by_role("region", name="QA Penuh")
    expect(full).to_contain_text("Over Capacity")
    expect(page.locator("main").get_by_role("button", name=re.compile("QA Lebih"))).to_have_count(
        int(tinker("echo App\\Models\\PlayerProfile::where('ign', 'like', 'QA Lebih%')->count();")))
    expect(page.get_by_role("button", name="+ Isi slot starter")).to_have_count(0)
    expect(full.get_by_role("button", name="Hapus tim")).to_be_disabled()

    # Create, rename and delete an empty team.
    page.get_by_role("button", name="+ Buat Tim").click()
    dialog.get_by_label("Nama tim").fill("QA Kosong")
    dialog.get_by_role("button", name="Buat tim").click()
    expect(page.get_by_role("region", name="QA Kosong")).to_be_visible()
    page.get_by_role("button", name="Ubah nama").click()
    dialog.get_by_label("Nama tim").fill("QA Ganti")
    dialog.get_by_role("button", name="Simpan nama").click()
    expect(page.get_by_role("region", name="QA Ganti")).to_be_visible()
    page.once("dialog", lambda box: box.accept())
    page.get_by_role("button", name="Hapus tim").click()
    expect(page.get_by_role("link", name=re.compile("QA Ganti"))).to_have_count(0)

    page.goto(BASE + "/management/roster?tab=placement")
    expect(page.get_by_role("button", name=re.compile("^Belum ditempatkan"))).to_have_attribute("aria-pressed", "true")


def member_roster(page):
    page.goto(BASE + "/roster")
    main = page.locator("main")
    expect(main.get_by_text("Privacy Guard aktif")).to_be_visible()
    shots(page, "member-roster")
    expect(main.get_by_text("QA-UID-1")).to_have_count(0)
    expect(main.get_by_role("button", name=re.compile("Tambah|Belum ditempatkan"))).to_have_count(0)
    expect(main.get_by_role("link", name="Kelola roster")).to_have_count(0)
    main.get_by_role("button", name=re.compile("^Operation")).click()
    expect(main.get_by_role("article").filter(has_text="QA 20")).to_contain_text("operation")
    main.get_by_label("Cari IGN").fill("QA 01")
    expect(main.get_by_text("Tidak ada pemain yang cocok")).to_be_visible()
    main.get_by_role("button", name="Tampilkan semua").click()
    expect(main.get_by_text("QA 01", exact=True)).to_be_visible()


def media(page, member):
    dialog = page.get_by_role("dialog")
    cards = page.locator("main").get_by_role("listitem").filter(has=page.get_by_role("heading", level=2))
    picture = OUT / "scoreboard.png"
    page.set_viewport_size({"width": 1440, "height": 900})
    page.screenshot(path=str(picture))

    # Pick a match from the gallery, upload for Game 1, and find it private with a preview.
    page.goto(BASE + "/battle-records/media")
    expect(cards).to_have_count(2)
    page.get_by_role("button", name="+ Tambah Media").click()
    dialog.get_by_label("Cari lawan").fill("qa lawan warfare")
    expect(dialog.get_by_role("listitem")).to_have_count(1)
    shots(page, "pick-match")
    dialog.get_by_role("link", name=re.compile("QA Lawan warfare")).click()
    vault = page.get_by_role("region", name="Media Vault")
    vault.get_by_label("Gambar").set_input_files(str(picture))
    expect(vault.get_by_text("scoreboard.png")).to_be_visible()
    vault.get_by_role("button", name="Game 1").click()
    vault.get_by_role("button", name="Simpan media").click()
    row = vault.get_by_role("listitem").filter(has_text="Scoreboard")
    expect(row).to_contain_text("Game 1")
    expect(row).to_contain_text("Privat")
    expect(row.get_by_role("img")).to_have_js_property("naturalWidth", 960)
    shots(page, "media-step")

    # Approving one takes it out of the queue and lowers the count.
    page.goto(BASE + "/battle-records/media?state=review")
    tabs = page.get_by_role("navigation", name="Bagian modul")
    expect(tabs).to_contain_text("3 perlu ditinjau")
    expect(cards).to_have_count(3)
    expect(cards.filter(has_text="Scoreboard").get_by_role("img")).to_have_js_property("naturalWidth", 960)
    shots(page, "review")
    page.once("dialog", lambda box: box.accept())
    cards.filter(has_text="Scoreboard").get_by_role("button", name=re.compile("Setujui untuk anggota")).click()
    expect(cards).to_have_count(2)
    expect(tabs).to_contain_text("2 perlu ditinjau")

    # The results page opens the gallery for one match; clearing it shows the rest.
    page.goto(BASE + "/battle-records")
    page.get_by_role("link", name=re.compile("Lihat 2 media")).click()
    page.wait_for_url("**/battle-records/media?match=*")
    expect(cards).to_have_count(2)
    page.get_by_role("link", name=re.compile("Hapus saringan match")).click()
    expect(cards).to_have_count(3)
    page.get_by_role("button", name=re.compile("Buka Scoreboard vs QA Lawan warfare")).click()
    expect(dialog.get_by_role("heading", name="Media lain dari match ini")).to_be_visible()
    shots(page, "media-panel")
    page.keyboard.press("Escape")
    expect(dialog).to_have_count(0)
    page.set_viewport_size({"width": 1440, "height": 900})
    page.get_by_role("navigation", name="Filter divisi").get_by_role("link", name=re.compile("OPERATION")).click()
    expect(cards).to_have_count(1)

    closed = tinker("echo App\\Models\\ScrimMatch::where('opponent', 'QA Batal')->value('id');")
    assert page.request.get(f"{BASE}/management/scrims/{closed}?step=media").status == 404

    # Members see the approved one only, without status or controls.
    member.goto(BASE + "/battle-records/media")
    theirs = member.locator("main").get_by_role("listitem").filter(has=member.get_by_role("heading", level=2))
    expect(theirs).to_have_count(1)
    expect(theirs).to_contain_text("win 1–0")
    expect(theirs.get_by_role("img")).to_have_js_property("naturalWidth", 960)
    expect(theirs).not_to_contain_text("Terlihat anggota")
    expect(member.get_by_role("button", name=re.compile("Setujui|Arsipkan|Cabut|Tambah Media"))).to_have_count(0)
    expect(member.get_by_role("navigation", name="Status akses")).to_have_count(0)
    shots(member, "member-media")


LONG_SEED = r"""
$long = str_repeat('W', 100);
App\Models\PlayerProfile::where('ign', 'QA 01')->update(['ign' => $long]);
App\Models\Team::where('name', 'QA Warfare')->update(['name' => $long]);
App\Models\ScrimMatch::where('opponent', 'QA Lawan warfare')->update(['opponent' => $long]);
"""


def held(page, pattern, act, then):
    """Runs `then` while the request started by `act` waits, and answers that request last."""
    waiting, ended = [], []

    def finish(request):
        ended.append(request)

    page.on("requestfinished", finish)
    page.on("requestfailed", finish)
    page.route(pattern, lambda route: waiting.append(route) if not waiting else route.continue_())
    act()
    for _ in range(50):
        if waiting:
            break
        page.wait_for_timeout(100)
    assert waiting, pattern
    then()
    late = waiting[0].request
    waiting[0].continue_()
    for _ in range(80):
        if late in ended:
            break
        page.wait_for_timeout(100)
    page.wait_for_timeout(500)
    page.unroute(pattern)
    page.remove_listener("requestfinished", finish)
    page.remove_listener("requestfailed", finish)


def quick_filters(page):
    """Two filters picked before the first answer both stay."""
    page.goto(BASE + "/management/roster")
    page.get_by_role("button", name="Filter lain").click()
    held(page, "**/management/roster?category=*", lambda: page.get_by_role("button", name=re.compile("^Warfare")).click(),
         lambda: page.get_by_label("Status").select_option("active"))
    expect(page.get_by_role("button", name=re.compile("^Warfare"))).to_have_attribute("aria-pressed", "true")
    expect(page.get_by_label("Status")).to_have_value("active")


def repeated_escape(page):
    """Refusing the warning keeps the input, however often Escape is pressed."""
    dialog = page.get_by_role("dialog")
    page.goto(BASE + "/management/roster")
    page.get_by_role("button", name="+ Tambah Pemain").click()
    dialog.get_by_label("IGN", exact=True).fill("QA Belum Simpan")
    refuse = lambda box: box.dismiss()
    page.on("dialog", refuse)
    for _ in range(4):
        page.keyboard.press("Escape")
        page.wait_for_timeout(150)
    expect(dialog.get_by_label("IGN", exact=True)).to_have_value("QA Belum Simpan")
    page.remove_listener("dialog", refuse)
    page.once("dialog", lambda box: box.accept())
    dialog.get_by_role("button", name="Tutup", exact=True).click()
    expect(dialog).to_have_count(0)


def late_search(page):
    """An older answer never replaces the results of a newer search."""
    dialog = page.get_by_role("dialog")
    page.goto(BASE + "/management/roster?tab=teams")
    page.get_by_role("button", name="+ Isi slot starter").first.click()
    expect(dialog.get_by_role("listitem").first.get_by_role("button")).to_be_visible()
    names = dialog.get_by_role("listitem")

    def narrow():
        dialog.get_by_label("Cari IGN").fill("QA 21")
        expect(names).to_have_count(1)
    held(page, re.compile(r"candidate=QA"), lambda: dialog.get_by_label("Cari IGN").fill("QA"), narrow)
    expect(names).to_have_count(1)


def late_access(page):
    """An access change lands on the media it was made for, not the one opened since."""
    dialog = page.get_by_role("dialog")
    page.goto(BASE + "/battle-records/media")
    page.get_by_role("button", name=re.compile("Buka Scoreboard vs QA Lawan warfare")).click()
    other = dialog.get_by_role("listitem").get_by_role("button", name=re.compile("VOD Review"))
    expect(other).to_be_visible()
    held(page, "**/visibility", lambda: dialog.get_by_role("button", name=re.compile("Cabut akses")).click(), other.click)
    expect(dialog.get_by_role("button", name=re.compile("Scoreboard"))).to_be_visible()
    expect(dialog.get_by_role("definition").last).to_have_text("Privat")
    page.once("dialog", lambda box: box.accept())
    held(page, "**/visibility", lambda: dialog.get_by_role("button", name=re.compile("Setujui untuk anggota")).click(),
         dialog.get_by_role("button", name=re.compile("Scoreboard")).click)
    expect(dialog.get_by_role("definition").last).to_have_text("Privat")


def long_names(browser):
    """Hundred-character names wrap at every width, in both themes, for every role."""
    tinker(LONG_SEED)
    team = tinker("echo App\\Models\\Team::where('name', str_repeat('W', 100))->value('id');")
    managed = ["/management/roster", f"/management/roster?tab=teams&team={team}"]
    for username in ("iRzell", "qa-calendar-manager", "qa-calendar-member"):
        for theme in ("dark", "light"):
            page = session(browser, username, theme)
            paths = ["/roster", "/battle-records", "/battle-records/media"] + ([] if username == "qa-calendar-member" else managed)
            for path in paths:
                page.goto(BASE + path)
                for width in (390, 768, 1024, 1440):
                    page.set_viewport_size({"width": width, "height": 900})
                    no_overflow(page, (username, theme, path, width))
                if width == 1440 and username != "qa-calendar-manager":
                    page.screenshot(path=str(OUT / f"long-{username}-{theme}-{paths.index(path)}.png"), full_page=True)
            page.context.close()


def keyboard(page):
    """Panels open, trap and close by keyboard, and hand focus back to what opened them."""
    dialog = page.get_by_role("dialog")
    page.set_viewport_size({"width": 1440, "height": 900})
    for path, name in (("/management/roster", "+ Tambah Pemain"), ("/management/roster?tab=teams", "+ Isi slot starter"),
                       ("/battle-records/media", "+ Tambah Media")):
        page.goto(BASE + path)
        opener = page.get_by_role("button", name=name).first
        opener.focus()
        page.keyboard.press("Enter")
        expect(dialog).to_be_visible()
        page.keyboard.press("Tab")
        # A modal dialog may hand focus to the browser itself, never to the page behind it.
        assert page.evaluate("!document.querySelector('main').contains(document.activeElement) || !!document.activeElement.closest('dialog[open]')"), name
        page.keyboard.press("Escape")
        expect(dialog).to_have_count(0)
        expect(opener).to_be_focused()
    page.goto(BASE + "/management/roster?tab=teams")
    page.get_by_role("button", name="+ Isi slot starter").first.click()
    choice = dialog.get_by_role("listitem").first.get_by_role("button")
    choice.focus()
    page.keyboard.press("Enter")
    expect(dialog).to_have_count(0)


errors = []
with sync_playwright() as p:
    browser = p.chromium.launch()
    tinker(SEED)
    owner = session(browser, "iRzell")
    roster(owner)
    member = session(browser, "qa-calendar-member", "light")
    member_roster(member)
    tinker(MEDIA_SEED)
    media(owner, member)
    owner.set_viewport_size({"width": 1440, "height": 900})
    for scenario in (quick_filters, repeated_escape, late_search, late_access):
        scenario(owner)
    keyboard(owner)
    long_names(browser)
    browser.close()

assert not errors, errors
print("Roster and media browser smoke passed")
