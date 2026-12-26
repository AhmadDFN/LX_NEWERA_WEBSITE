"""Disposable CI-only browser smoke for the shared LX calendar."""
import os
import re
from pathlib import Path

from playwright.sync_api import expect, sync_playwright

BASE = "http://127.0.0.1:8091"
PASSWORD = os.environ["LX_QA_PASSWORD"]
OUT = Path(os.environ["RUNNER_TEMP"]) / "lx-calendar-browser"
OUT.mkdir(exist_ok=True)


def login(page, username, destination="/dashboard"):
    page.goto(BASE + "/login", wait_until="networkidle")
    page.locator("#login").fill(username)
    page.locator("#password").fill(PASSWORD)
    page.locator('[data-test="login-button"]').click()
    page.wait_for_url("**" + destination, timeout=12000)


with sync_playwright() as p:
    browser = p.chromium.launch()
    context = browser.new_context(viewport={"width": 1440, "height": 900}, reduced_motion="reduce")
    page = context.new_page()
    errors = []
    console_errors = []
    page.on("pageerror", lambda exc: errors.append(str(exc)))
    page.on(
        "console",
        lambda message: console_errors.append(message.text)
        if message.type == "error"
        else None,
    )
    page.set_default_timeout(12000)
    assert page.request.get(BASE + "/calendar", max_redirects=0).status == 302
    login(page, "qa-calendar-manager", "/calendar")
    page.goto(BASE + "/dashboard")
    expect(page.get_by_role("link", name="Scrim Center").first).to_be_visible()
    original = page.viewport_size
    for width in (320, 375, 390, 430, 768, 1024, 1366, 1440, 1920):
        page.set_viewport_size({'width': width, 'height': 850})
        nav = page.get_by_role('navigation', name='Navigasi mobile' if width < 768 else 'Navigasi utama LX NEXUS', exact=True)
        expect(nav).to_be_visible()
        expect(nav.locator('[aria-current="page"]')).to_have_count(1)
        assert page.evaluate('document.documentElement.scrollWidth <= document.documentElement.clientWidth')
        if width < 768:
            boxes = nav.locator('a:visible, button:visible').evaluate_all('(els) => els.map(el=>el.getBoundingClientRect().toJSON())')
            assert len(boxes) == 5 and len({box['top'] for box in boxes}) == 1, (width, boxes)
            assert all(min(box['height'],box['width']) >= 44 for box in boxes)
    page.set_viewport_size({'width': 375, 'height': 812})
    mobile = page.get_by_role('navigation', name='Navigasi mobile')
    mobile.get_by_role('button', name='Menu', exact=True).click()
    expect(mobile.get_by_text('Menu LX NEXUS', exact=True)).to_be_visible()
    expect(mobile.get_by_role('link', name='Scrim Center', exact=True)).to_have_count(0)
    mobile.get_by_role('link', name='Management', exact=True).click()
    page.wait_for_url('**/management')
    mobile.get_by_role('link', name='Scrim', exact=True).click()
    page.wait_for_url('**/scrims')
    expect(mobile.get_by_role('link', name='Scrim', exact=True)).to_have_attribute('aria-current', 'page')
    page.set_viewport_size(original)
    page.goto(BASE + "/management/calendar?date=2026-12-20")
    expect(page.get_by_role("heading", name="LX Calendar", exact=True)).to_be_visible()
    expect(page.get_by_role("button", name="Hari ini", exact=True)).to_be_visible()
    expect(page.get_by_role("button", name="Periode sebelumnya", exact=True)).to_be_visible()
    page.get_by_role("button", name="Agenda", exact=True).click()
    linked = page.get_by_role("button", name=re.compile(r"Scrim · QA Opponent"))
    expect(linked).to_have_count(1)
    linked.click()
    drawer = page.locator("dialog[open]")
    expect(drawer.get_by_role("heading", name="Detail Scrim", exact=True)).to_be_visible()
    open_room = drawer.locator("p").filter(has_text=re.compile(r"^Open Room:"))
    start_game = drawer.locator("p").filter(has_text=re.compile(r"^Start Game:"))
    scheduled_end = drawer.locator("p").filter(has_text=re.compile(r"^Selesai terjadwal:"))
    expect(open_room).to_contain_text("23:50 WIB")
    expect(start_game).to_contain_text("00:05 WIB")
    expect(scheduled_end).to_contain_text("01:00 WIB")
    expect(drawer.get_by_role("button", name="Duplikasi", exact=True)).to_have_count(0)
    expect(drawer.get_by_label("Nama kegiatan", exact=True)).to_have_count(0)
    expect(drawer.get_by_role("button", name="Kirim ke Discord", exact=True)).to_be_disabled()
    expect(drawer.get_by_text("Integrasi Discord kalender belum diaktifkan.", exact=True)).to_be_visible()
    page.screenshot(path=str(OUT / "scrim-drawer-desktop.png"), full_page=True)
    schedule_requests = []
    page.on(
        "request",
        lambda request: schedule_requests.append(request)
        if request.method == "PUT" and request.url.endswith("/management/scrims/1/schedule")
        else None,
    )
    drawer.get_by_label("Open Room (WIB)").fill("2026-12-20T23:50")
    drawer.get_by_label("Selesai terjadwal (WIB)").fill("2026-12-21T01:00")
    drawer.get_by_role("button", name="Simpan jadwal", exact=True).click()
    expect(drawer).to_have_count(0)
    assert len(schedule_requests) == 1, f"Expected one schedule request, got {len(schedule_requests)}"
    schedule_payload = schedule_requests[0].post_data_json
    assert schedule_payload == {
        "version": 7,
        "timezone": "Asia/Jakarta",
        "open_room_at": "2026-12-20T23:50",
        "ends_at": "2026-12-21T01:00",
        "start_game_at": None,
        "override_reason": "",
    }, schedule_payload

    linked = page.get_by_role("button", name=re.compile(r"Scrim · QA Opponent"))
    linked.click()
    drawer = page.locator("dialog[open]")
    expect(drawer).to_be_visible()
    race_status = page.evaluate("""async () => {
        const token = decodeURIComponent(document.cookie.split('; ').find((part) => part.startsWith('XSRF-TOKEN='))?.split('=').slice(1).join('=') ?? '');
        const response = await fetch('/management/scrims/1/schedule', {
            method: 'PUT',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': token },
            body: JSON.stringify({ version: 8, timezone: 'Asia/Jakarta', open_room_at: '2026-12-20T23:50', ends_at: '2026-12-21T01:00' }),
        });
        return response.status;
    }""")
    assert race_status == 200, f"Synthetic concurrent update failed: {race_status}"
    drawer.get_by_label("Open Room (WIB)").fill("2026-12-20T23:55")
    drawer.get_by_role("button", name="Simpan jadwal", exact=True).click()
    expect(drawer.get_by_role("alert")).to_contain_text("version: Scrim telah diubah")
    expect(drawer.get_by_label("Open Room (WIB)")).to_have_value("2026-12-20T23:55")
    drawer.get_by_role("button", name="Muat ulang jadwal", exact=True).click()
    expect(drawer).to_have_count(0)
    page.set_viewport_size({"width": 375, "height": 812})
    page.goto(BASE + "/management/calendar?date=2026-12-20")
    page.get_by_role("button", name="Agenda", exact=True).click()
    linked = page.get_by_role("button", name=re.compile(r"Scrim · QA Opponent"))
    linked.click()
    drawer = page.locator("dialog[open]")
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth + 1"), "Mobile Scrim drawer page overflow"
    assert drawer.evaluate("(e) => e.scrollWidth <= e.clientWidth + 1"), "Mobile Scrim drawer overflow"
    page.screenshot(path=str(OUT / "scrim-drawer-mobile.png"), full_page=True)
    page.keyboard.press("Escape")
    expect(drawer).to_have_count(0)
    assert page.evaluate("document.activeElement?.getAttribute('aria-label')?.includes('QA Opponent')"), "Focus did not return to the Scrim calendar item"
    linked = page.get_by_role("button", name=re.compile(r"Scrim · QA Opponent"))
    linked.click()
    drawer = page.locator("dialog[open]")
    page.once("dialog", lambda browser_dialog: browser_dialog.accept())
    drawer.get_by_role("button", name="Batalkan Scrim", exact=True).click()
    expect(drawer).to_have_count(0)
    expect(page.get_by_role("button", name=re.compile(r"Scrim · QA Opponent, Dibatalkan"))).to_be_visible()

    page.set_viewport_size({"width": 1440, "height": 900})
    page.get_by_role("button", name="+ Buat jadwal", exact=True).click()
    editor = page.locator("dialog[open]")
    expect(editor).to_be_visible()
    editor.locator("label").filter(has_text=re.compile(r"^\s*Kategori")).locator("select").select_option("scrim")
    division = editor.locator("label").filter(has_text=re.compile(r"^\s*Divisi")).locator("select")
    expect(division).to_have_attribute("required", "")
    division.select_option(label="Havoc Warfare")
    editor.locator("label").filter(has_text=re.compile(r"^\s*Tim")).locator("select").select_option(label="QA Team")
    page.screenshot(path=str(OUT / "create-desktop.png"), full_page=True)
    editor.get_by_label("Nama kegiatan").fill("QA Scrim Sunday")
    editor.locator("label").filter(has_text=re.compile(r"^\s*PIC")).locator("select").select_option(label="QA Manager")
    editor.get_by_label("Lawan", exact=True).fill("QA Opponent")
    editor.get_by_label("Format", exact=True).fill("20v20")
    editor.locator("label").filter(has_text=re.compile(r"^\s*Status")).locator("select").select_option("confirmed")
    editor.get_by_label("Catatan bersama").fill("Synthetic shared note")
    editor.get_by_role("button", name="Simpan jadwal").click()
    expect(editor).to_have_count(0)
    page.get_by_role("button", name="Agenda", exact=True).click()
    card = page.get_by_role("button", name="QA Scrim Sunday", exact=False)
    expect(card).to_have_count(1)
    expect(card).to_contain_text("Terkonfirmasi")
    page.screenshot(path=str(OUT / "agenda-desktop.png"), full_page=True)

    page.locator("label").filter(has_text=re.compile(r"^\s*Kategori")).locator("select").select_option("scrim")
    page.locator("label").filter(has_text=re.compile(r"^\s*Status")).locator("select").select_option("confirmed")
    page.locator("label").filter(has_text=re.compile(r"^\s*Divisi")).locator("select").select_option(label="Havoc Warfare")
    page.locator("label").filter(has_text=re.compile(r"^\s*Tim")).locator("select").select_option(label="QA Team")
    expect(card).to_have_count(1)
    page.locator("label").filter(has_text=re.compile(r"^\s*Status")).locator("select").select_option("tentative")
    expect(card).to_have_count(0)
    page.get_by_role("button", name="Reset filter", exact=True).click()
    expect(card).to_have_count(1)

    card.click()
    expect(editor.locator("label").filter(has_text=re.compile(r"^\s*Tim")).locator("select").locator("option:checked")).to_have_text("QA Team")
    publish_button = editor.get_by_role("button", name="Kirim ke Discord", exact=True)
    expect(publish_button).to_be_disabled()
    expect(editor.get_by_text("Integrasi Discord kalender belum diaktifkan.", exact=True)).to_be_visible()
    editor.get_by_label("Nama kegiatan").fill("Unsaved QA edit")
    expect(publish_button).to_be_disabled()
    expect(editor.get_by_text("Simpan atau batalkan perubahan sebelum mempublikasikan.", exact=True)).to_be_visible()
    editor.get_by_label("Nama kegiatan").fill("QA Scrim Sunday")
    editor.locator("label").filter(has_text=re.compile(r"^\s*Status")).locator("select").select_option("cancelled")
    editor.get_by_role("button", name="Simpan jadwal").click()
    expect(editor).to_have_count(0)
    expect(card).to_contain_text("Dibatalkan")
    card.click()
    editor.get_by_role("button", name="Duplikasi", exact=True).click()
    expect(editor.get_by_role("heading", name="Duplikasi jadwal")).to_be_visible()
    editor.get_by_label("Nama kegiatan").fill("QA Weekly Training")
    editor.get_by_label("Ulang mingguan").fill("2")
    editor.get_by_role("button", name="Simpan jadwal").click()
    expect(editor).to_have_count(0)
    expect(page.get_by_role("button", name="QA Weekly Training", exact=False)).to_have_count(2)
    page.get_by_role("button", name="Bulan", exact=True).click()
    page.screenshot(path=str(OUT / "month-desktop.png"), full_page=True)
    page.get_by_role("button", name="Minggu", exact=True).click()
    expect(page.get_by_role("heading", name="LX Calendar", exact=True)).to_be_visible()
    page.set_viewport_size({"width": 375, "height": 812})
    page.get_by_role("button", name="Bulan", exact=True).click()
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth + 1"), "Mobile page overflow"
    create_bounds = page.get_by_role("button", name="+ Buat jadwal", exact=True).bounding_box()
    assert create_bounds and create_bounds["height"] >= 44, "Mobile create target is smaller than 44px"
    day_bounds = page.locator('button[aria-label$="jadwal"]').first.bounding_box()
    assert day_bounds and day_bounds["width"] >= 44 and day_bounds["height"] >= 44, "Mobile calendar day target is smaller than 44px"
    page.get_by_role("button", name="+ Buat jadwal", exact=True).click()
    expect(editor).to_be_visible()
    assert editor.evaluate("(e) => e.scrollWidth <= e.clientWidth + 1"), "Mobile modal overflow"
    page.screenshot(path=str(OUT / "editor-mobile.png"), full_page=True)
    page.keyboard.press("Escape")
    expect(editor).to_have_count(0)
    page.screenshot(path=str(OUT / "month-mobile.png"), full_page=True)
    assert not errors, errors
    assert not console_errors, console_errors
    context.close()

    context = browser.new_context(viewport={"width": 1280, "height": 800}, reduced_motion="reduce")
    page = context.new_page()
    errors = []
    console_errors = []
    page.on("pageerror", lambda exc: errors.append(str(exc)))
    page.on(
        "console",
        lambda message: console_errors.append(message.text)
        if message.type == "error"
        else None,
    )
    login(page, "qa-calendar-member")
    page.goto(BASE + "/calendar?date=2026-12-20")
    expect(page.get_by_role("button", name="+ Buat jadwal", exact=True)).to_have_count(0)
    page.get_by_role("button", name="Agenda", exact=True).click()
    page.get_by_role("button", name="QA Scrim Sunday", exact=False).click()
    editor = page.locator("dialog[open]")
    expect(editor.get_by_role("heading", name="Detail jadwal", exact=True)).to_be_visible()
    expect(editor.get_by_text("Synthetic shared note")).to_be_visible()
    expect(editor.get_by_role("button", name="Simpan jadwal")).to_have_count(0)
    assert page.request.get(BASE + "/management/calendar").status == 403
    assert not errors, errors
    assert not console_errors, console_errors
    context.close()
    browser.close()
    print("PASS: manager CRUD, cancellation, duplication, repeats, month/week/agenda, 375px modal, Escape, member read-only and direct route denial; zero browser page or console errors.")
