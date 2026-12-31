"""Disposable-database browser QA: one Scrim from the first bid to Battle Records."""
import os
import re
from datetime import datetime, timedelta, timezone
from pathlib import Path

from playwright.sync_api import expect, sync_playwright

BASE = os.environ.get("LX_QA_BASE", "http://127.0.0.1:8091")
PASSWORD = os.environ["LX_QA_PASSWORD"]
OUT = Path(os.environ["RUNNER_TEMP"]) / "lx-scrim-browser"
OUT.mkdir(exist_ok=True)
OPPONENT = "QA Lifecycle " + "W" * 107
CLOSED = "QA Negosiasi Ditutup"
CONTACT = "qa-private-contact"
SIZES = [(390, 844), (768, 1024), (1024, 768), (1440, 900)]
DAY = datetime.now(timezone(timedelta(hours=7))) + timedelta(days=3)
OPEN = DAY.strftime("%Y-%m-%dT23:50")
NEXT = (DAY + timedelta(days=1)).strftime("%Y-%m-%d")
errors = []


def session(browser, username, theme="dark"):
    context = browser.new_context(viewport={"width": 1440, "height": 900}, color_scheme=theme, reduced_motion="reduce")
    context.add_cookies([{"name": "appearance", "value": theme, "url": BASE}])
    context.add_init_script(f"localStorage.setItem('appearance','{theme}')")
    page = context.new_page()
    page.set_default_timeout(12000)
    page.on("pageerror", lambda exc: errors.append(f"{username} {page.url}: {exc}"))
    page.on("console", lambda message: errors.append(f"{username} {page.url}: {message.text}") if message.type == "error" else None)
    page.goto(BASE + "/login", wait_until="networkidle")
    page.locator("#login").fill(username)
    page.locator("#password").fill(PASSWORD)
    page.locator('[data-test="login-button"]').click()
    page.wait_for_url("**/dashboard")
    return page


def no_overflow(page, label):
    wide = page.evaluate("""() => {
        const root = document.documentElement;
        return root.scrollWidth <= root.clientWidth ? [] : [...document.querySelectorAll('body *')]
            .filter((el) => el.getBoundingClientRect().right > root.clientWidth + 1)
            .slice(0, 6).map((el) => `${el.tagName}.${el.className}`.slice(0, 120));
    }""")
    assert not wide, (label, wide)


def tab(page, name):
    page.get_by_role("navigation", name="Daftar match").get_by_role("link", name=re.compile("^" + name)).click()
    expect(page.locator('nav[aria-label="Daftar match"] [aria-current="page"]')).to_contain_text(name)


def card(page, opponent):
    return page.locator("[data-match-id]").filter(has_text=opponent)


def new_match(page, opponent):
    page.goto(BASE + "/scrims")
    page.get_by_role("link", name="+ Request / Buat Scrim").click()
    page.wait_for_url("**/management/scrims/builder")
    expect(page.get_by_role("heading", name="Buat Scrim Baru", exact=True)).to_be_visible()
    page.get_by_label("Lawan", exact=True).fill(opponent)
    page.get_by_role("combobox", name="Divisi").select_option(label="Havoc Warfare")


with sync_playwright() as p:
    browser = p.chromium.launch()

    member = session(browser, "qa-calendar-member")
    assert member.request.get(BASE + "/management/scrims/builder", max_redirects=0).status == 403
    member.goto(BASE + "/scrims?tab=plan")
    expect(member.get_by_role("navigation", name="Daftar match")).to_have_count(0)
    expect(member.get_by_role("link", name="+ Request / Buat Scrim")).to_have_count(0)

    page = session(browser, "qa-calendar-manager")
    page.goto(BASE + "/scrims")
    expect(page.locator('[data-state="empty"]')).to_be_visible()
    page.screenshot(path=str(OUT / "scrim-empty.png"), full_page=True)

    # Create. 23:50 WIB rolls over to 00:05 on the next day; Start Game is derived.
    new_match(page, OPPONENT)
    for width, height in SIZES:
        page.set_viewport_size({"width": width, "height": height})
        no_overflow(page, ("builder", width))
    expect(page.locator('[data-state="no-maps"]')).to_have_count(0)
    page.get_by_role("combobox", name="Tim LX (opsional)").select_option(label="QA Team")
    page.get_by_label("Jumlah gim").fill("1")
    page.get_by_label("Open Room").fill(OPEN)
    expect(page.locator("[data-start-game]")).to_have_text(f"{NEXT} 00:05")
    # Map selects only exist once the number of games is set.
    expect(page.locator('select[name="games[0][scrim_map_id]"] option', has_text='Ascension')).to_have_count(1)
    page.get_by_label("Selesai").fill(f"{NEXT}T01:30")
    page.get_by_role("button", name="Tambah kontak").click()
    page.get_by_label("Kontak", exact=True).fill(CONTACT)
    requests = []
    page.on("request", lambda request: requests.append(request) if request.method == "POST" and request.url.endswith("/management/scrims") else None)
    page.get_by_role("button", name="Simpan kesepakatan").click()
    page.wait_for_url(re.compile(r"/management/scrims/\d+\?step=agreement"))
    assert len(requests) == 1, f"Expected one builder request, got {len(requests)}"
    match_url = page.url.split("?")[0]
    path = match_url.removeprefix(BASE)
    assert member.request.get(match_url, max_redirects=0).status == 403

    # Reopen from the queue: the draft is intact, private data stays off the list.
    page.goto(BASE + "/scrims")
    tab(page, "Belum Dijadwalkan")
    expect(card(page, OPPONENT)).to_have_count(1)
    assert CONTACT not in page.content()
    page.screenshot(path=str(OUT / "scrim-plan.png"), full_page=True)
    card(page, OPPONENT).get_by_role("link", name=re.compile("^Lanjutkan")).click()
    page.wait_for_url("**" + path)
    expect(page.get_by_label("Lawan", exact=True)).to_have_value(OPPONENT)
    expect(page.get_by_label("Kontak", exact=True)).to_have_value(CONTACT)

    # Schedule as PENDING; members must not see it before it is confirmed.
    page.get_by_role("combobox", name="Status").select_option("PENDING")
    page.get_by_role("button", name="Simpan & lanjut ke jadwal").click()
    page.wait_for_url("**" + path + "?step=schedule")
    expect(page.get_by_label("Open Room (WIB)")).to_have_value(OPEN)
    page.get_by_role("button", name="Jadwalkan di kalender").click()
    expect(page.get_by_text("Menunggu konfirmasi").first).to_be_visible()
    member.goto(BASE + "/scrims")
    expect(card(member, OPPONENT)).to_have_count(0)
    page.get_by_role("button", name="Konfirmasi match").click()
    expect(page.get_by_role("button", name="Konfirmasi match")).to_have_count(0)
    expect(page.get_by_text("RSVP dibuka").first).to_be_visible()

    # Member answers from the keyboard, then changes their mind.
    member.reload()
    expect(card(member, OPPONENT)).to_have_count(1)
    answers = card(member, OPPONENT).get_by_role("group", name="RSVP Anda")
    for choice in ("TENTATIVE", "IN"):
        button = answers.get_by_role("button", name=re.compile("^" + choice))
        button.focus()
        assert button.evaluate("el => getComputedStyle(el).outlineStyle") != "none", "RSVP focus is invisible"
        member.keyboard.press("Enter")
        expect(button).to_have_attribute("aria-pressed", "true")
    expect(answers.locator('[aria-pressed="true"]')).to_have_count(1)
    expect(card(member, OPPONENT)).to_contain_text("1/25")
    # The open match page picks the answer up by polling, without a reload.
    expect(page.locator(".nx-hero")).to_contain_text("1/25 siap hadir", timeout=20000)

    # Two admins on one match: the slower one is told, and keeps what they typed.
    other = session(browser, "iRzell")
    later = f"{NEXT}T02:00"
    page.get_by_label("Open Room (WIB)").fill(f"{NEXT}T00:30")
    other.goto(match_url + "?step=schedule")
    other.get_by_label("Selesai (WIB)").fill(later)
    other.get_by_role("button", name="Perbarui jadwal").click()
    changed = page.get_by_role("alert").filter(has=page.get_by_role("button", name="Muat ulang"))
    expect(changed).to_be_visible(timeout=20000)
    expect(page.get_by_label("Open Room (WIB)")).to_have_value(f"{NEXT}T00:30")
    page.get_by_role("button", name="Perbarui jadwal").click()
    expect(changed).to_contain_text("Scrim telah diubah")
    expect(page.get_by_label("Open Room (WIB)")).to_have_value(f"{NEXT}T00:30")
    changed.get_by_role("button", name="Muat ulang").click()
    expect(changed).to_have_count(0)
    expect(page.get_by_label("Open Room (WIB)")).to_have_value(OPEN)
    expect(page.get_by_label("Selesai (WIB)")).to_have_value(later)

    # Every page while the match is live in the queue, for each role, theme and size.
    admin_pages = ["/dashboard", "/scrims", "/scrims?tab=plan", "/scrims?tab=result", "/scrims?tab=all",
                   *(f"{path}?step={step}" for step in ("agreement", "schedule", "result", "media")), "/battle-records"]
    member_pages = ["/dashboard", "/scrims", "/battle-records"]
    for username in ("iRzell", "qa-calendar-manager", "qa-calendar-member"):
        for theme in ("dark", "light"):
            view = session(browser, username, theme)
            for target in member_pages if username.endswith("member") else admin_pages:
                view.set_viewport_size({"width": 1440, "height": 900})
                assert view.goto(BASE + target, wait_until="networkidle").status == 200, target
                for width, height in SIZES:
                    label = (username, theme, target, width)
                    view.set_viewport_size({"width": width, "height": height})
                    no_overflow(view, label)
                    if width >= 768:
                        rail = view.get_by_role("navigation", name="Navigasi utama LX NEXUS", exact=True)
                        expect(rail.locator('[aria-current="page"]')).to_have_count(1)
                    else:
                        small = view.locator("main :is(a, button, select, input:not([type=checkbox], [type=radio])):visible").evaluate_all(
                            "els => els.filter(el => el.getBoundingClientRect().height < 44).map(el => el.innerText || el.name || el.tagName)")
                        assert not small, (label, small)
                    if username != "qa-calendar-manager" and width in (390, 1440) and theme == "dark":
                        name = re.sub(r"\W+", "-", target).strip("-")
                        view.screenshot(path=str(OUT / f"{username}-{name}-{width}.png"), full_page=True)
            view.context.close()

    # Result, then finalize; only a finalized result reaches Battle Records.
    page.on("dialog", lambda dialog: dialog.accept())
    steps = page.get_by_role("navigation", name="Langkah match")
    steps.get_by_role("link", name=re.compile("Hasil")).click()
    page.get_by_label("LX menang").check()
    page.get_by_role("button", name="Simpan hasil").click()
    expect(page.get_by_text("Hasil tersimpan. Belum difinalisasi.")).to_be_visible()
    member.goto(BASE + "/battle-records")
    expect(member.get_by_text(OPPONENT)).to_have_count(0)
    queue = session(browser, "iRzell")
    queue.goto(BASE + "/scrims?tab=result")
    expect(card(queue, OPPONENT)).to_contain_text("Belum final")
    page.get_by_role("button", name="Finalisasi", exact=True).click()
    expect(page.get_by_text("Hasil difinalisasi.")).to_be_visible()
    # The reload behind the step must not throw the open result away.
    expect(page.get_by_role("region", name="Hasil pertandingan")).to_contain_text("LX 1 – 0 Lawan")
    queue.reload()
    expect(card(queue, OPPONENT)).to_have_count(0)
    member.reload()
    row = member.get_by_role("row").filter(has_text=OPPONENT)
    expect(row).to_contain_text("WIN", ignore_case=True)
    for width, height in SIZES:
        member.set_viewport_size({"width": width, "height": height})
        no_overflow(member, ("battle records", width))
        assert member.locator("main .overflow-x-auto:visible").evaluate_all("els => els.every((el) => el.scrollWidth <= el.clientWidth + 1)"), ("table", width)
    member.screenshot(path=str(OUT / "battle-records.png"), full_page=True)

    # Close another negotiation from its card; a reason is required.
    new_match(page, CLOSED)
    page.get_by_role("button", name="Simpan kesepakatan").click()
    page.wait_for_url(re.compile(r"step=agreement"))
    page.goto(BASE + "/scrims?tab=plan")
    closing = card(page, CLOSED)
    closing.get_by_role("button", name="Tutup negosiasi").click()
    expect(closing.get_by_label("Alasan (wajib)")).to_be_focused()
    page.keyboard.press("Escape")
    trigger = closing.get_by_role("button", name="Tutup negosiasi")
    expect(trigger).to_be_focused()
    trigger.click()
    closing.get_by_role("button", name="Tutup negosiasi").click()
    expect(closing).to_have_count(1)
    closing.get_by_label("Alasan (wajib)").fill("Lawan tidak menjawab")
    closing.get_by_role("button", name="Tutup negosiasi").click()
    expect(closing).to_have_count(0)
    tab(page, "Semua Match")
    expect(card(page, CLOSED)).to_contain_text("Ditutup")

    # The same promise for the agreement, and for a match someone else just closed.
    shared = "QA Dua Pengurus"
    new_match(page, shared)
    page.get_by_role("button", name="Simpan kesepakatan").click()
    page.wait_for_url(re.compile(r"step=agreement"))
    shared_url = page.url
    other.goto(shared_url)
    other.get_by_label("Catatan negosiasi").fill("Catatan pengurus lain")
    other.get_by_role("button", name="Simpan kesepakatan").click()
    expect(other.get_by_role("button", name="Simpan kesepakatan")).to_be_enabled()
    page.get_by_label("Catatan negosiasi").fill("Catatan saya")
    page.get_by_role("button", name="Simpan kesepakatan").click()
    expect(changed).to_be_visible()
    expect(page.get_by_label("Catatan negosiasi")).to_have_value("Catatan saya")
    changed.get_by_role("button", name="Muat ulang").click()
    expect(page.get_by_label("Catatan negosiasi")).to_have_value("Catatan pengurus lain")
    page.get_by_role("button", name="Simpan kesepakatan").click()
    expect(page.get_by_role("button", name="Simpan kesepakatan")).to_be_enabled()
    expect(changed).to_have_count(0)

    page.goto(BASE + "/scrims?tab=plan")
    other.goto(BASE + "/scrims?tab=plan")
    for admin in (page, other):
        card(admin, shared).get_by_role("button", name="Tutup negosiasi").click()
        card(admin, shared).get_by_label("Alasan (wajib)").fill("Dibatalkan")
    detail = session(browser, "iRzell")
    detail.goto(shared_url)
    detail.get_by_role("button", name="Tutup negosiasi").click()
    detail.get_by_label("Alasan (wajib)").fill("Dibatalkan")
    card(other, shared).get_by_role("button", name="Tutup negosiasi").click()
    expect(card(other, shared)).to_have_count(0)
    card(page, shared).get_by_role("button", name="Tutup negosiasi").click()
    expect(card(page, shared)).to_have_count(0)
    expect(page.get_by_role("alert").filter(has_text=shared)).to_contain_text("Muat ulang")
    detail.get_by_role("button", name="Tutup negosiasi").click()
    expect(detail.get_by_role("alert")).to_contain_text("Muat ulang")
    detail.goto(shared_url.split("?")[0] + "?step=media")
    expect(detail.get_by_role("region", name="Media Vault")).to_be_visible()
    expect(detail.get_by_role("button", name="Simpan media")).to_have_count(0)

    browser.close()

assert not errors, errors
print("Scrim lifecycle browser smoke passed")
