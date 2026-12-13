"""Alliance viewport, interaction, and readiness QA with a deterministic player."""

import os
from datetime import datetime, timedelta, timezone
from pathlib import Path

from playwright.sync_api import expect, sync_playwright

BASE = os.getenv("LX_QA_BASE", "http://127.0.0.1:8091")
OUT = Path(os.environ["RUNNER_TEMP"]) / "lx-alliance-browser"
OUT.mkdir(parents=True, exist_ok=True)
SIZES = [(1920, 1080), (1440, 900), (1366, 768), (1024, 768), (390, 844), (375, 812)]
PLAYER = "https://www.tiktok.com/player/v1/**"
CAMPAIGN = {
    "id": "qa-alliance-stage3",
    "partnerName": "QA RAPS POINT",
    "title": "QA Alliance Other",
    "mediaKind": "tiktok",
    "postId": "7718034632498761012",
    "sourceUrl": "https://www.tiktok.com/@lxe_team/video/7718034632498761012",
    "mediaUrl": None,
    "endsAt": None,
}
STUB = """<button id="finish">End video</button><script>
const send = (type, value) => parent.postMessage({'x-tiktok-player': true, type, value}, '*');
send('onPlayerReady');
document.getElementById('finish').onclick = () => send('onStateChange', 0);
</script>"""
WAITING_STUB = """<button id="ready">Ready</button><script>
const send = (type, value) => parent.postMessage({'x-tiktok-player': true, type, value}, '*');
document.getElementById('ready').onclick = () => send('onPlayerReady');
</script>"""


def open_home(page, skip=False):
    page.goto(BASE, wait_until="domcontentloaded")
    if skip:
        skip_button = page.get_by_role("button", name="Skip intro")
        if skip_button.is_visible():
            skip_button.click()
    expect(page.locator("[data-alliance-panel]")).to_be_visible(timeout=12000)


with sync_playwright() as p:
    browser = p.chromium.launch()
    for width, height in SIZES:
        mobile = width < 1024
        ctx = browser.new_context(
            viewport={"width": width, "height": height},
            reduced_motion="no-preference" if width == 1920 else "reduce",
        )
        player_requests = []
        ctx.route("**/alliance/featured", lambda route: route.fulfill(json={"campaign": CAMPAIGN}))

        def player(route):
            player_requests.append(route.request.url)
            route.fulfill(
                content_type="text/html",
                body=WAITING_STUB if width in (1440, 390) else STUB,
            )

        ctx.route(PLAYER, player)
        page = ctx.new_page()
        errors = []
        page.on("pageerror", lambda error: errors.append(str(error)))
        page.on("console", lambda message: errors.append(message.text) if "hydration_mismatch" in message.text else None)
        open_home(page, skip=width == 1920)
        panel = page.locator("[data-alliance-panel]")
        close = page.get_by_role("button", name="Close Featured Alliance")
        emblem = page.get_by_alt_text("Emblem Luxury Elite")
        media = panel.locator("[data-alliance-media]")
        assert page.evaluate("document.documentElement.scrollWidth === innerWidth"), width
        bounds = media.bounding_box()
        assert abs(bounds["width"] / bounds["height"] - 9 / 16) < 0.01, (width, bounds)
        iframe = media.locator("iframe")
        expect(iframe).to_be_visible()
        expect(iframe).to_have_attribute("allow", "autoplay; fullscreen")
        expect(iframe).to_have_attribute("src", "https://www.tiktok.com/player/v1/7718034632498761012?autoplay=1&loop=0&rel=0&muted=1")
        if width == 1920:
            assert page.locator("[data-alliance-panel]").evaluate(
                "node => getComputedStyle(node).animationDuration"
            ) == "0.24s"
        if width == 1440:
            assert page.locator("[data-alliance-panel]").evaluate(
                "node => getComputedStyle(node).animationDuration"
            ) == "0s"
        if mobile:
            expect(page.get_by_role("dialog", name="QA Alliance Other")).to_be_visible()
            expect(close).to_be_focused()
            assert close.bounding_box()["height"] >= 44
            assert page.evaluate("document.documentElement.style.overflow === 'hidden'")
            dialog = page.get_by_role("dialog", name="QA Alliance Other")
            assert dialog.evaluate("node => node.scrollWidth === node.clientWidth")
            content_width = dialog.evaluate(
                "node => node.clientWidth - parseFloat(getComputedStyle(node).paddingLeft) - parseFloat(getComputedStyle(node).paddingRight)"
            )
            assert bounds["width"] <= content_width, (width, bounds, content_width)
            for _ in range(5):
                page.keyboard.press("Tab")
                assert page.evaluate("document.activeElement.closest('dialog') !== null")
            page.keyboard.press("Shift+Tab")
            assert page.evaluate("document.activeElement.closest('dialog') !== null")
            if width in (390, 375):
                assert bounds["width"] >= width * 0.75, (width, bounds)
        else:
            expect(emblem).to_be_visible()
            assert emblem.bounding_box()["x"] + emblem.bounding_box()["width"] <= panel.bounding_box()["x"] + 1
        if width in (1440, 390):
            page.screenshot(
                path=str(OUT / f"stage3-{ 'mobile' if mobile else 'desktop' }-preview.png"),
                animations="disabled",
            )
            hint = page.get_by_text("Jika pemutar belum tampil, buka video di TikTok.")
            expect(hint).to_be_visible(timeout=12000)
            iframe = media.locator("iframe").element_handle()
            assert iframe is not None
            assert len(player_requests) == 1
            page.screenshot(
                path=str(OUT / f"stage3-{ 'mobile' if mobile else 'desktop' }-after-timeout.png"),
                animations="disabled",
            )
            assert iframe.evaluate(
                "node => node === document.querySelector('[data-alliance-media] iframe')"
            )
            if width == 390:
                page.set_viewport_size({"width": 844, "height": 390})
                landscape = media.bounding_box()
                assert abs(landscape["width"] / landscape["height"] - 9 / 16) < 0.01
                assert close.is_visible()
                close_bounds = close.bounding_box()
                assert 0 <= close_bounds["x"] and close_bounds["x"] + close_bounds["width"] <= 844
                assert close_bounds["y"] >= 0 and close_bounds["y"] + close_bounds["height"] <= 390
                assert page.evaluate("document.documentElement.scrollWidth === innerWidth")
                page.set_viewport_size({"width": 390, "height": 400})
                assert page.evaluate("document.documentElement.scrollHeight > innerHeight")
                assert close.is_visible()
                page.set_viewport_size({"width": 390, "height": 844})
            page.frame_locator("iframe").locator("#ready").click()
            expect(hint).to_have_count(0)
            expect(media.locator("iframe")).to_have_count(1)
            assert iframe.evaluate(
                "node => node === document.querySelector('[data-alliance-media] iframe')"
            )
            if mobile:
                close.focus()
                page.keyboard.press("Escape")
            else:
                panel.get_by_role("button", name="Continue to LX").click()
            expect(panel).to_have_count(0)
            expect(page.locator("iframe")).to_have_count(0)
            expect(page.get_by_role("button", name="Featured Alliance QA Alliance Other")).to_be_visible()
            expect(page.get_by_role("button", name="Featured Alliance QA Alliance Other")).to_be_focused()
            page.reload(wait_until="domcontentloaded")
            expect(panel).to_have_count(0)
            mini = page.get_by_role("button", name="Featured Alliance QA Alliance Other")
            expect(mini).to_be_visible()
            mini.click()
            expect(panel).to_be_visible()
            if mobile:
                close.click()
            else:
                panel.get_by_role("button", name="Continue to LX").click()
            expect(panel).to_have_count(0)
            expect(mini).to_be_focused()
            page.locator("#sponsors").scroll_into_view_if_needed()
            page.set_viewport_size({"width": 375 if mobile else width, "height": 600})
            expect(page.get_by_role("heading", name="Precision is Our Luxury.")).to_be_visible()
            assert page.evaluate("document.documentElement.scrollWidth === innerWidth")
            page.set_viewport_size({"width": 844 if mobile else width, "height": 390})
            assert page.evaluate("document.documentElement.scrollWidth === innerWidth")
            ctx.close()
            continue
        if mobile:
            close.focus()
        page.screenshot(path=str(OUT / f"alliance-{width}.png"), animations="disabled")
        page.frame_locator("iframe").locator("#finish").click()
        expect(panel).to_be_visible()
        assert "autoplay=1&loop=0&rel=0&muted=1" in player_requests[-1]
        if mobile:
            close.focus()
            page.keyboard.press("Escape")
        else:
            panel.get_by_role("button", name="Continue to LX").click()
        expect(panel).to_have_count(0)
        expect(page.locator("iframe")).to_have_count(0)
        expect(page.get_by_role("heading", name="Precision is Our Luxury.")).to_be_visible()
        expect(page.get_by_role("link", name="MEET THE MANAGEMENT")).to_be_visible()
        mini = page.get_by_role("button", name="Featured Alliance QA Alliance Other")
        expect(mini).to_be_focused()
        page.reload(wait_until="domcontentloaded")
        expect(mini).to_be_visible()
        expect(panel).to_have_count(0)
        expect(page.locator("#sponsors")).to_be_attached()
        mini.click()
        expect(panel).to_be_visible()
        assert not errors, (width, errors)
        ctx.close()

    # Production desktop report: exercise the natural intro completion, not
    # only Skip Intro or reduced motion. The 12s assertion must pass before
    # the 30s periodic revalidation can conceal a missed intro event.
    for width, height in ((1920, 1080), (1366, 768)):
        ctx = browser.new_context(
            viewport={"width": width, "height": height},
            reduced_motion="no-preference",
        )
        ctx.route("**/alliance/featured", lambda route: route.fulfill(json={"campaign": CAMPAIGN}))
        ctx.route(PLAYER, lambda route: route.fulfill(content_type="text/html", body=STUB))
        page = ctx.new_page()
        errors = []
        page.on("pageerror", lambda error: errors.append(str(error)))
        open_home(page, skip=False)
        expect(page.locator("#lx-intro:not([hidden])")).to_have_count(0)
        panel = page.locator("[data-alliance-panel]")
        expect(panel).to_be_visible()
        expect(page.get_by_alt_text("Emblem Luxury Elite")).to_be_visible()
        expect(panel.locator("iframe")).to_be_visible()
        panel.get_by_role("button", name="Continue to LX").click()
        expect(panel).to_have_count(0)
        mini = page.get_by_role("button", name="Featured Alliance QA Alliance Other")
        expect(mini).to_be_visible()
        page.reload(wait_until="domcontentloaded")
        expect(page.locator("#lx-intro:not([hidden])")).to_have_count(0, timeout=12000)
        expect(mini).to_be_visible(timeout=12000)
        expect(panel).to_have_count(0)
        mini.click()
        expect(panel).to_be_visible()
        assert not errors, (width, errors)
        ctx.close()

    for motion in ("no-preference", "reduce"):
        ctx = browser.new_context(
            viewport={"width": 390, "height": 320}, reduced_motion=motion
        )
        ctx.route("**/alliance/featured", lambda route: route.fulfill(json={"campaign": CAMPAIGN}))
        ctx.route(
            PLAYER,
            lambda route: route.fulfill(
                content_type="text/html",
                body='<button id="play">Play video</button>',
            ),
        )
        page = ctx.new_page()
        open_home(page)
        dialog = page.get_by_role("dialog", name="QA Alliance Other")
        close = dialog.get_by_role("button", name="Close Featured Alliance")
        assert dialog.evaluate("node => node.scrollHeight > node.clientHeight")
        assert dialog.evaluate("node => node.scrollWidth === node.clientWidth")
        dialog.evaluate("node => node.scrollTo(0, node.scrollHeight)")
        assert dialog.evaluate("node => node.scrollTop > 0")
        bounds = close.bounding_box()
        assert 0 <= bounds["x"] and bounds["x"] + bounds["width"] <= 390, (motion, bounds)
        assert 0 <= bounds["y"] and bounds["y"] + bounds["height"] <= 320, (motion, bounds)
        expect(close).to_be_visible()
        expect(page.frame_locator("iframe").get_by_role("button", name="Play video")).to_be_visible()
        assert dialog.evaluate("node => node.scrollWidth === node.clientWidth")
        bounds = close.bounding_box()
        assert 0 <= bounds["y"] and bounds["y"] + bounds["height"] <= 320, (motion, bounds)
        close.click()
        expect(dialog).to_have_count(0)
        expect(page.get_by_role("button", name="Featured Alliance QA Alliance Other")).to_be_focused()
        assert page.evaluate("document.documentElement.style.overflow === ''")
        ctx.close()

    broken_poster = {**CAMPAIGN, "mediaUrl": "/qa-broken-poster"}
    page = browser.new_page(viewport={"width": 390, "height": 844}, reduced_motion="reduce")
    page.route("**/alliance/featured", lambda route: route.fulfill(json={"campaign": broken_poster}))
    page.route("**/qa-broken-poster", lambda route: route.fulfill(status=404, body="missing"))
    page.route(PLAYER, lambda route: route.fulfill(content_type="text/html", body="""<script>
parent.postMessage({'x-tiktok-player': true, type: 'onPlayerError', value: {errorCode: 2001}}, '*');
</script>"""))
    open_home(page)
    expect(page.get_by_role("heading", name="QA Alliance Other")).to_be_visible()
    expect(page.get_by_text("Video tidak tersedia. Coba buka di TikTok.")).to_be_visible()
    expect(page.get_by_text("TikTok video")).to_be_visible()
    page.close()

    page = browser.new_page(reduced_motion="reduce")
    page.route("**/alliance/featured", lambda route: route.fulfill(json={"campaign": CAMPAIGN}))
    page.route(PLAYER, lambda route: route.fulfill(content_type="text/html", body="""<button id="play">Play video</button><script>
const send = (type, value) => parent.postMessage({'x-tiktok-player': true, type, value}, '*');
document.getElementById('play').onclick = () => send('onStateChange', 1);
</script>"""))
    open_home(page)
    play = page.frame_locator("iframe").get_by_role("button", name="Play video")
    expect(play).to_be_visible()
    hint = page.get_by_text("Jika pemutar belum tampil, buka video di TikTok.")
    iframe = page.locator("[data-alliance-media] iframe").element_handle()
    expect(hint).to_be_visible(timeout=12000)
    expect(play).to_be_visible()
    assert iframe.evaluate(
        "node => node === document.querySelector('[data-alliance-media] iframe')"
    )
    play.click()
    expect(hint).to_have_count(0)
    expect(page.locator("[data-alliance-media] iframe")).to_have_count(1)
    assert iframe.evaluate(
        "node => node === document.querySelector('[data-alliance-media] iframe')"
    )
    page.close()

    page = browser.new_page(reduced_motion="reduce")
    current_campaign = {"campaign": CAMPAIGN}
    page.route("**/alliance/featured", lambda route: route.fulfill(json=current_campaign.copy()))
    page.route(PLAYER, lambda route: route.fulfill(content_type="text/html", body="""<script>
parent.postMessage({'x-tiktok-player': true, type: 'onPlayerError', value: {errorCode: 2001}}, '*');
</script>"""))
    open_home(page)
    expect(page.get_by_text("Video tidak tersedia. Coba buka di TikTok.")).to_be_visible(timeout=12000)
    expect(page.get_by_role("link", name="Watch on TikTok")).to_be_visible()
    page.get_by_role("button", name="Continue to LX").click()
    mini = page.get_by_role("button", name="Featured Alliance QA Alliance Other")
    current_campaign["campaign"] = None
    page.bring_to_front()
    with page.expect_response(lambda response: response.url.endswith("/alliance/featured")) as revalidation:
        page.reload(wait_until="domcontentloaded")
    assert revalidation.value.json().get("campaign") is None
    expect(page.locator("[data-alliance-panel]")).to_have_count(0)
    expect(page.get_by_role("button", name="Featured Alliance QA Alliance Other")).to_have_count(0, timeout=12000)
    expect(page.get_by_role("heading", name="Precision is Our Luxury.")).to_be_visible()

    # Browser/provider autoplay denial must not destroy the native Play control.
    blocked_page = browser.new_page(reduced_motion="reduce")
    blocked_page.route("**/alliance/featured", lambda route: route.fulfill(json={"campaign": CAMPAIGN}))
    blocked_page.route(PLAYER, lambda route: route.fulfill(content_type="text/html", body="""<button id="play">Play video</button><script>
const send = (type, value) => parent.postMessage({'x-tiktok-player': true, type, value}, '*');
send('onPlayerError', {errorCode: 3002});
document.getElementById('play').onclick = () => send('onStateChange', 1);
</script>"""))
    open_home(blocked_page)
    blocked_hint = blocked_page.get_by_text("Tekan Play jika video tidak berjalan otomatis.")
    expect(blocked_hint).to_be_visible()
    blocked_frame = blocked_page.locator("[data-alliance-media] iframe").element_handle()
    blocked_page.frame_locator("iframe").get_by_role("button", name="Play video").click()
    expect(blocked_hint).to_have_count(0)
    assert blocked_frame.evaluate(
        "node => node === document.querySelector('[data-alliance-media] iframe')"
    )
    blocked_page.close()

    expiry_page = browser.new_page(reduced_motion="reduce")
    def expiring(route):
        if not hasattr(expiring, "ends"):
            expiring.ends = datetime.now(timezone.utc) + timedelta(seconds=4)
        active = datetime.now(timezone.utc) < expiring.ends
        route.fulfill(json={"campaign": {
            "id": "qa-expiry", "title": "QA expiring image", "partnerName": "QA",
            "mediaKind": "image", "postId": None, "sourceUrl": None,
            "mediaUrl": "/qa-expiring-poster", "endsAt": expiring.ends.isoformat(),
        } if active else None})

    expiry_page.route("**/alliance/featured", expiring)
    expiry_page.route("**/qa-expiring-poster", lambda route: route.fulfill(
        content_type="image/png",
        body=bytes.fromhex("89504e470d0a1a0a0000000d4948445200000001000000010804000000b51c0c020000000b4944415478da6364f80f00010501012718e3660000000049454e44ae426082"),
    ))
    open_home(expiry_page)
    expect(expiry_page.get_by_alt_text("QA expiring image")).to_have_js_property("naturalWidth", 1)
    expect(expiry_page.locator("[data-alliance-panel]")).to_have_count(0, timeout=8000)
    expect(expiry_page.get_by_role("heading", name="Precision is Our Luxury.")).to_be_visible()

    replacement_page = browser.new_page(reduced_motion="reduce")
    selection = {
        "id": "qa-revalidation-a",
        "title": "QA Alliance Revalidation A",
        "partnerName": "QA",
        "mediaKind": "image",
        "postId": None,
        "sourceUrl": None,
        "mediaUrl": "/qa-expiring-poster",
        "endsAt": None,
    }

    def selected(route):
        route.fulfill(json={"campaign": selection.copy()})

    replacement_page.route("**/alliance/featured", selected)
    replacement_page.route(
        "**/qa-expiring-poster",
        lambda route: route.fulfill(
            content_type="image/png",
            body=bytes.fromhex(
                "89504e470d0a1a0a0000000d4948445200000001000000010804000000b51c0c02"
                "0000000b4944415478da6364f80f00010501012718e3660000000049454e44ae426082"
            ),
        ),
    )
    open_home(replacement_page)
    expect(
        replacement_page.get_by_role("heading", name="QA Alliance Revalidation A")
    ).to_be_visible()
    selection.update(id="qa-revalidation-b", title="QA Alliance Revalidation B")
    replacement_page.evaluate("window.dispatchEvent(new Event('pageshow'))")
    expect(
        replacement_page.get_by_role("heading", name="QA Alliance Revalidation B")
    ).to_be_visible()
    selection.update(id="qa-revalidation-c", title="QA Alliance Revalidation C")
    replacement_page.evaluate(
        "document.dispatchEvent(new Event('visibilitychange'))"
    )
    expect(
        replacement_page.get_by_role("heading", name="QA Alliance Revalidation C")
    ).to_be_visible()
    browser.close()

print("Alliance Hero browser QA passed at all six requested viewport sizes.")
