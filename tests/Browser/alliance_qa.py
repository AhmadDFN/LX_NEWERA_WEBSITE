"""Exercise Alliance management over real PHP multipart and Inertia requests."""

import os
import struct
import uuid
import zlib

from playwright.sync_api import expect, sync_playwright

BASE = os.environ.get("LX_QA_BASE", "http://127.0.0.1:8091")
PATH = "/management/alliance/campaigns"
TITLE = f"QA Alliance Image {uuid.uuid4().hex[:8]}"


def image(width):
    def chunk(tag, data):
        return struct.pack(">I", len(data)) + tag + data + struct.pack(">I", zlib.crc32(tag + data))

    png = b"\x89PNG\r\n\x1a\n"
    png += chunk(b"IHDR", struct.pack(">IIBBBBB", width, 16, 8, 2, 0, 0, 0))
    png += chunk(b"IDAT", zlib.compress((b"\0" + b"\x10\xa0\xc0" * width) * 16))
    return {"name": "qa.png", "mimeType": "image/png", "buffer": png + chunk(b"IEND", b"")}


def login(browser, username):
    page = browser.new_context().new_page()
    page.goto(BASE + PATH, wait_until="domcontentloaded")
    page.locator("#login").fill(username)
    page.locator("#password").fill(os.environ["LX_QA_PASSWORD"])
    with page.expect_response(lambda response: response.url == BASE + "/login" and response.request.method == "POST") as submitted:
        page.locator('[data-test="login-button"]').click()
    assert submitted.value.status in (302, 303), submitted.value.status
    page.wait_for_url("**" + PATH)
    expect(page.get_by_role("heading", name="LX ALLIANCE", exact=True)).to_be_visible(timeout=15000)
    return page


def campaign(page, title):
    return page.locator("article").filter(has=page.get_by_role("heading", name=title, exact=True))


with sync_playwright() as p:
    browser = p.chromium.launch()
    first = login(browser, "qa-calendar-manager")
    initial = first.locator(f'form[action="{PATH}"]')
    expect(initial).to_be_visible(timeout=12000)
    initial.locator('[name="sponsor_id"]').select_option(label="QA Alliance Partner")
    initial.locator('[name="title"]').fill(TITLE)
    initial.locator('[name="media_kind"]').select_option("image")
    initial.locator('[name="media_upload"]').set_input_files(image(9))
    with first.expect_response(lambda response: response.url == BASE + PATH and response.request.method == "GET") as loaded:
        initial.get_by_role("button", name="Simpan campaign").click()
    assert not loaded.value.json()["props"]["errors"], loaded.value.json()["props"]["errors"]
    card = campaign(first, TITLE)
    expect(card).to_be_visible()
    card.locator("summary").click()
    media = card.locator("img")
    expect(media).to_have_js_property("naturalWidth", 9)
    second = login(browser, "qa-alliance-manager")
    stale = campaign(second, TITLE)
    stale.locator("summary").click()
    card.locator('[name="media_upload"]').set_input_files(image(12))
    expect(card.locator('[name="_method"]')).to_have_value("PATCH")
    with first.expect_request(lambda request: request.url.startswith(BASE + PATH + "/") and request.method == "POST") as sent:
        card.get_by_role("button", name="Simpan campaign").click()
    request = sent.value
    assert request.headers["content-type"].startswith("multipart/form-data")
    expect(media).to_have_js_property("naturalWidth", 12)
    stale.locator('[name="media_upload"]').set_input_files(image(15))
    stale.get_by_role("button", name="Simpan campaign").click()
    expect(stale.get_by_role("alert")).to_contain_text("Campaign telah berubah")
    expect(stale.locator("img")).to_have_js_property("naturalWidth", 12)
    card.get_by_role("button", name="Publikasikan").click()
    expect(card.get_by_role("button", name="Pilih sebagai Featured")).to_be_enabled()
    second.reload(wait_until="domcontentloaded")
    card.get_by_role("button", name="Pilih sebagai Featured").click()
    expect(card.get_by_text("Exclusive selection", exact=True)).to_be_visible()
    other = campaign(second, "QA Alliance Other")
    other.get_by_role("button", name="Pilih sebagai Featured").click()
    expect(other.get_by_role("alert")).to_contain_text("Pilihan Featured sudah berubah")
    second.once("dialog", lambda dialog: dialog.accept())
    other.get_by_role("button", name="Pilih sebagai Featured").click()
    expect(other.get_by_text("Exclusive selection", exact=True)).to_be_visible()
    browser.close()

print("Alliance browser QA passed: PHP multipart replacement, stale edit, and stale Featured selection.")
