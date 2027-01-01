"""Read-only responsive smoke for authenticated dashboard surfaces."""
import json
import os
from pathlib import Path

from playwright.sync_api import sync_playwright

BASE = os.environ.get("LX_QA_BASE", "http://127.0.0.1:8091")
PASSWORD = os.environ["LX_QA_PASSWORD"]
OUT = Path(os.environ["RUNNER_TEMP"]) / "lx-dashboard-browser"
OUT.mkdir(exist_ok=True)
MIN_TOUCH_TARGET = 44

VIEWPORTS = [
    {"name": "375", "width": 375, "height": 812},
    {"name": "390", "width": 390, "height": 844},
    {"name": "768", "width": 768, "height": 900},
    {"name": "1280", "width": 1280, "height": 800},
    {"name": "1440", "width": 1440, "height": 900},
]

SURFACES = {
    "superadmin": {
        "username": "iRzell",
        "landing": "/dashboard",
        "paths": [
            "/dashboard",
            "/superadmin/accounts",
            "/superadmin/staff",
            "/superadmin/content",
            "/superadmin/system",
            "/superadmin/logs",
        ],
    },
    "management": {
        "username": "qa-calendar-manager",
        "landing": "/dashboard",
        "paths": [
            "/dashboard",
            "/management/calendar",
            "/management/accounts",
            "/management/players",
            "/management/roster/import",
            "/management/staff",
            "/management/content",
            "/management/settings",
        ],
    },
    "member": {
        "username": "qa-calendar-member",
        "landing": "/dashboard",
        "paths": [
            "/dashboard",
            "/calendar",
            "/settings/profile",
            "/settings/security",
            "/settings/appearance",
        ],
    },
}

SCREENSHOTS = {
    ("superadmin", "/dashboard", "light", "1440"): "superadmin-overview-light.png",
    ("superadmin", "/superadmin/accounts", "light", "375"): "superadmin-accounts-mobile.png",
    ("superadmin", "/superadmin/staff", "light", "375"): "superadmin-staff-mobile.png",
    ("management", "/dashboard", "light", "1440"): "management-overview-light.png",
    ("management", "/management/calendar", "dark", "375"): "management-calendar-dark-mobile.png",
    ("management", "/management/accounts", "light", "1440"): "management-accounts-light.png",
    ("management", "/management/accounts", "light", "375"): "management-accounts-mobile.png",
    ("management", "/management/players", "light", "1440"): "management-roster-light.png",
    ("management", "/management/players", "light", "375"): "management-roster-mobile.png",
    ("member", "/dashboard", "light", "1440"): "member-center-light.png",
    ("member", "/calendar", "dark", "375"): "member-calendar-dark-mobile.png",
    ("member", "/settings/appearance", "light", "375"): "member-appearance-mobile.png",
    ("member", "/settings/profile", "light", "1440"): "member-profile-light.png",
}


def login(page, username, destination):
    page.goto(f"{BASE}{destination}", wait_until="domcontentloaded")
    if page.url.rstrip("/").endswith(destination.rstrip("/")):
        return
    page.locator("#login").fill(username)
    page.locator("#password").fill(PASSWORD)
    page.locator('[data-test="login-button"]').click()
    page.wait_for_url(f"**{destination}", timeout=12000)


def undersized_touch_targets(page):
    return page.locator(
        ".lx-nexus-shell :is(button, [role='button'], "
        "a.lx-action, a.nx-btn, a.nx-pill, a.lx-module-tab, select, "
        "input:not([type='hidden']), textarea, summary)"
    ).evaluate_all(
        """(elements, minimum) => elements.flatMap(control => {
            if (control.matches(':disabled, [aria-disabled="true"]') ||
                control.closest('[inert]')) return [];
            const isChoice = control.matches(
                'input[type="checkbox"], input[type="radio"]'
            );
            const candidates = isChoice ? [control, ...control.labels] : [control];
            const visible = candidates.filter(target => {
                const rect = target.getBoundingClientRect();
                const style = getComputedStyle(target);
                return rect.width > 0 && rect.height > 0 &&
                    style.visibility === 'visible' &&
                    style.clip === 'auto' && style.pointerEvents !== 'none';
            });
            if (!visible.length || visible.some(target => {
                const rect = target.getBoundingClientRect();
                return rect.width >= minimum && rect.height >= minimum;
            })) return [];
            const target = visible.at(-1);
            const { width, height } = target.getBoundingClientRect();
            return [{
                name: control.getAttribute('aria-label') ||
                    target.innerText || control.getAttribute('name') ||
                    control.tagName,
                width: Math.round(width * 10) / 10,
                height: Math.round(height * 10) / 10,
            }];
        })""",
        MIN_TOUCH_TARGET,
    )


with sync_playwright() as p:
    browser = p.chromium.launch()
    page_errors = []
    console_errors = []
    hydration_warnings = []
    checked = []
    small_targets = []

    for role, config in SURFACES.items():
        for theme in ("light", "dark"):
            context = browser.new_context(
                viewport={"width": 1440, "height": 900},
                reduced_motion="reduce",
            )
            context.add_init_script(
                f"localStorage.setItem('appearance', {json.dumps(theme)});"
            )
            page = context.new_page()
            page.set_default_timeout(12000)
            page.on("pageerror", lambda error: page_errors.append(str(error)))
            page.on(
                "console",
                lambda message: console_errors.append(message.text)
                if message.type == "error"
                else None,
            )
            page.on(
                "console",
                lambda message: hydration_warnings.append(message.text)
                if "hydration_mismatch" in message.text
                else None,
            )
            login(page, config["username"], config["landing"])

            if role == "superadmin":
                assert page.request.get(f"{BASE}/superadmin/discord").status == 404

            for path in config["paths"]:
                response = page.goto(f"{BASE}{path}", wait_until="domcontentloaded")
                assert response and response.status == 200, (
                    f"{role} {path}: expected HTTP 200, got "
                    f"{response.status if response else 'no response'}"
                )
                page.locator("body").wait_for()
                page.wait_for_function(
                    "(expected) => document.documentElement.style.colorScheme === expected",
                    arg=theme,
                )
                assert page.evaluate(
                    "document.documentElement.classList.contains('dark')"
                ) is (theme == "dark"), f"{role} {path}: theme did not resolve to {theme}"
                assert (awaitable_text := page.locator("body").inner_text().strip()), (
                    f"{role} {path}: empty document"
                )
                assert not any(
                    phrase in awaitable_text
                    for phrase in ("Internal Server Error", "Whoops!", "Page not found")
                ), f"{role} {path}: error document rendered"
                assert page.evaluate(
                    "matchMedia('(prefers-reduced-motion: reduce)').matches"
                ), f"{role} {path}: reduced-motion preference was not applied"

                for viewport in VIEWPORTS:
                    page.set_viewport_size(
                        {"width": viewport["width"], "height": viewport["height"]}
                    )
                    overflow = page.evaluate(
                        "document.documentElement.scrollWidth > window.innerWidth + 1"
                    )
                    assert not overflow, (
                        f"{role} {path} {viewport['name']}px: horizontal page overflow"
                    )
                    screenshot_name = SCREENSHOTS.get(
                        (role, path, theme, viewport["name"])
                    )
                    if screenshot_name:
                        page.screenshot(
                            path=str(OUT / screenshot_name),
                            full_page=True,
                        )
                    if viewport["width"] <= 390:
                        targets = undersized_touch_targets(page)
                        small_targets.extend(
                            {
                                **target,
                                "surface_role": role,
                                "path": path,
                                "viewport": viewport["name"],
                            }
                            for target in targets
                        )

                    if role == "superadmin" and path == "/superadmin/system" and viewport["width"] <= 390:
                        label = page.locator("label").filter(has_text="Aktifkan Fonnte")
                        if label.is_visible():
                            checkbox = label.get_by_role("checkbox")
                            was_checked = checkbox.is_checked()
                            label.get_by_text("Aktifkan Fonnte", exact=False).click()
                            assert checkbox.is_checked() != was_checked, "Fonnte label did not toggle"
                            label.get_by_text("Aktifkan Fonnte", exact=False).click()
                            assert checkbox.is_checked() == was_checked, "Fonnte label did not toggle back"

                if path == config["landing"]:
                    page.keyboard.press("Tab")
                    keyboard_target = page.evaluate(
                        """() => {
                            const element = document.activeElement;
                            const rect = element.getBoundingClientRect();
                            return {
                                tag: element.tagName,
                                visible: rect.width > 0 && rect.height > 0,
                                label: element.getAttribute('aria-label') || element.innerText || '',
                            };
                        }"""
                    )
                    assert keyboard_target["tag"] != "BODY" and keyboard_target["visible"], (
                        f"{role} {path}: first keyboard focus target is not visible"
                    )

                if role == "member" and path == "/settings/profile":
                    trigger = page.locator('[data-test="delete-user-button"]')
                    assert trigger.count() == 1
                    assert trigger.evaluate("el => !el.parentElement.closest('button')")
                    assert trigger.get_attribute("aria-expanded") == "false"
                    trigger.click()
                    assert trigger.get_attribute("aria-expanded") == "true"
                    confirmation = page.get_by_role("dialog")
                    assert confirmation.is_visible(), (
                        "Member account deletion did not open a confirmation dialog"
                    )
                    assert confirmation.locator('[data-test="confirm-delete-user-button"]').is_visible()
                    cancel = confirmation.locator('[data-test="cancel-delete-user-button"]')
                    assert cancel.evaluate("el => !el.parentElement.closest('button')")
                    cancel.click()
                    assert confirmation.count() == 0, (
                        "Cancel did not close the account deletion dialog"
                    )

                checked.append(f"{role}:{path}:{theme}")

            context.close()

    assert not page_errors, f"Browser page errors: {page_errors}"
    assert not console_errors, f"Browser console errors: {console_errors}"
    assert not hydration_warnings, f"Hydration warnings: {hydration_warnings}"
    browser.close()

target_groups = {}
for target in small_targets:
    key = (
        target["surface_role"],
        target["path"],
        target["viewport"],
    )
    target_groups.setdefault(key, set()).add(
        (target["name"], target["width"], target["height"])
    )
for (role, path, viewport), targets in sorted(target_groups.items()):
    examples = ", ".join(
        f"{name} {width}x{height}"
        for name, width, height in sorted(targets)
    )
    print(
        f"Small targets (<44px): {role} {path} at {viewport}px "
        f"({len(targets)} unique); examples: {examples}"
    )
print(f"Sanitized QA screenshots: {OUT}")
assert not target_groups, f"Touch targets below 44x44 CSS pixels in {len(target_groups)} role/surface/viewport groups"

print(
    f"PASS: {len(checked)} role/surface/theme visits; "
    "5 viewports, 44x44 touch targets at 375 and 390 CSS px, no overflow or browser errors."
)
