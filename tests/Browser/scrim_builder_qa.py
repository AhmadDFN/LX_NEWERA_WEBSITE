"""Disposable CI-only browser QA for the Scrim negotiation board and builder."""
import os
import re
from pathlib import Path

from playwright.sync_api import expect, sync_playwright

BASE = os.environ.get("LX_QA_BASE", "http://127.0.0.1:8091")
PASSWORD = os.environ["LX_QA_PASSWORD"]
OUT = Path(os.environ["RUNNER_TEMP"]) / "lx-scrim-browser"
OUT.mkdir(exist_ok=True)


def login(page, username, destination="/dashboard"):
    page.goto(BASE + "/login", wait_until="networkidle")
    page.locator("#login").fill(username)
    page.locator("#password").fill(PASSWORD)
    page.locator('[data-test="login-button"]').click()
    page.wait_for_url("**" + destination, timeout=12000)


with sync_playwright() as p:
    browser = p.chromium.launch()
    errors = []

    def open_context():
        context = browser.new_context(
            viewport={"width": 1440, "height": 900}, reduced_motion="reduce"
        )
        page = context.new_page()
        page.set_default_timeout(12000)
        page.on("pageerror", lambda exc: errors.append(str(exc)))
        return context, page

    # Members must not reach the management-only board.
    member_context, member = open_context()
    login(member, "qa-calendar-member", "/dashboard")
    assert member.request.get(BASE + "/management/scrims", max_redirects=0).status == 403
    assert member.request.get(BASE + "/management/scrims/builder", max_redirects=0).status == 403
    member_context.close()

    context, page = open_context()
    login(page, "qa-calendar-manager", "/dashboard")
    page.goto(BASE + "/management/scrims")
    expect(page.get_by_role("heading", name="Negosiasi", exact=True)).to_be_visible()
    expect(page.get_by_role("heading", name="Papan negosiasi")).to_be_visible()
    expect(page.locator('[data-state="empty"]')).to_be_visible()
    expect(page.get_by_text("Bid: 0", exact=True)).to_be_visible()
    expect(page.get_by_text("Negosiasi: 0", exact=True)).to_be_visible()
    assert "private_contact" not in page.content()
    assert "room_password" not in page.content()
    page.screenshot(path=str(OUT / "scrim-board-empty.png"), full_page=True)

    page.get_by_role("link", name="Request Scrim").click()
    page.wait_for_url("**/management/scrims/builder?from=negotiation")
    modal = page.get_by_role("dialog", name="Request Scrim")
    expect(modal).to_be_visible()
    for width in (375, 768, 1440):
        page.set_viewport_size({"width": width, "height": 900})
        assert modal.evaluate("el => el.scrollWidth <= el.clientWidth + 1"), width
    page.keyboard.press("Escape")
    page.wait_for_url("**/management/scrims")
    page.get_by_role("link", name="Request Scrim").click()
    expect(modal).to_be_visible()
    expect(page.get_by_role("heading", name="Request Scrim", exact=True)).to_be_visible()
    for step in range(1, 6):
        expect(page.locator(f"#builder-step-{step}")).to_be_visible()
    expect(page.locator("[data-review]")).to_be_visible()
    expect(page.locator('[data-state="contacts-ready"]')).to_be_visible()
    expect(page.locator('[data-state="no-maps"]')).to_be_visible()
    expect(page.get_by_role("button", name="Tambah kontak")).to_be_visible()

    # WIB rollover: 23:50 -> 00:05 on the next day, read-only derived Start Game.
    page.get_by_label("Open Room").fill("2026-12-26T23:50")
    expect(page.locator("[data-start-game]")).to_have_text("2026-12-27T00:05")
    page.get_by_label("Selesai").fill("2026-12-27T01:30")
    page.get_by_label("Opponent").fill("QA Builder Opponent")
    expect(page.locator("[data-review]")).to_contain_text("QA Builder Opponent")
    expect(page.locator("[data-review]")).to_contain_text("2026-12-27T00:05")

    # One explicit request, no automatic Discord send.
    requests = []
    page.on(
        "request",
        lambda request: requests.append(request)
        if request.method == "POST" and request.url.endswith("/management/scrims")
        else None,
    )
    page.get_by_role("button", name="Simpan").click()
    page.wait_for_url("**/management/scrims?division=detonation")
    assert len(requests) == 1, f"Expected one builder request, got {len(requests)}"
    expect(page.locator('[data-state="empty"]')).to_have_count(0)
    cards = page.locator("[data-match-id]")
    expect(cards).to_have_count(1)
    expect(cards.first).to_contain_text("QA Builder Opponent")
    expect(page.locator('[data-status="BID"]')).to_have_count(1)
    assert "private_contact" not in page.content()
    page.screenshot(path=str(OUT / "scrim-board-populated.png"), full_page=True)

    # Edit path keeps the version and renders the draft.
    page.get_by_role("link", name="Lanjutkan").click()
    page.wait_for_url(re.compile(r"/management/scrims/\d+/builder"))
    expect(page.get_by_label("Opponent")).to_have_value("QA Builder Opponent")
    expect(page.locator("[data-review]")).to_contain_text("Versi")

    # Mobile + keyboard: controls remain reachable and labelled.
    page.set_viewport_size({"width": 390, "height": 844})
    expect(page.get_by_role("button", name="Simpan")).to_be_visible()
    page.keyboard.press("Tab")
    page.screenshot(path=str(OUT / "scrim-builder-mobile.png"), full_page=True)

    page.goto(page.url.split('/management/')[0] + '/management/scrims/records')
    # Loading results reloads the records prop; the opened detail must survive it.
    page.evaluate("""() => {
        window.recordsReloaded = false;
        document.addEventListener('inertia:finish', ({ detail: { visit } }) => {
            if (visit.completed && visit.only.includes('records')) window.recordsReloaded = true;
        });
    }""")
    page.get_by_role('button', name=re.compile('QA Builder Opponent')).click()
    page.wait_for_function('window.recordsReloaded')
    expect(page.get_by_text('Hasil hanya tersedia', exact=False)).to_be_visible()
    expect(page.get_by_role('region', name='Media Vault')).to_be_visible()
    assert page.evaluate('document.documentElement.scrollWidth <= document.documentElement.clientWidth')
    page.set_viewport_size({'width': 1440, 'height': 960})
    expect(page.get_by_role('heading', name='Hasil pertandingan')).to_be_visible()
    assert errors == [], f"Browser errors: {errors}"
    browser.close()