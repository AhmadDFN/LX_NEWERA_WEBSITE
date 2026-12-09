"""Read-only responsive smoke for authenticated dashboard surfaces."""
import json
import os
from pathlib import Path

from playwright.sync_api import sync_playwright

BASE = os.environ.get("LX_QA_BASE", "http://127.0.0.1:8091")
PASSWORD = os.environ["LX_QA_PASSWORD"]
OUT = Path(os.environ["RUNNER_TEMP"]) / "lx-dashboard-browser"
OUT.mkdir(exist_ok=True)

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
        "landing": "/superadmin",
        "paths": [
            "/superadmin",
            "/superadmin/accounts",
            "/superadmin/staff",
            "/superadmin/content",
            "/superadmin/system",
            "/superadmin/logs",
            "/superadmin/discord",
        ],
    },
    "management": {
        "username": "qa-calendar-manager",
        "landing": "/management",
        "paths": [
            "/management",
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
    ("superadmin", "/superadmin", "light", "1440"): "superadmin-overview-light.png",
    ("superadmin", "/superadmin/accounts", "light", "375"): "superadmin-accounts-mobile.png",
    ("superadmin", "/superadmin/staff", "light", "375"): "superadmin-staff-mobile.png",
    ("superadmin", "/superadmin/discord", "dark", "1440"): "superadmin-discord-dark.png",
    ("management", "/management", "light", "1440"): "management-overview-light.png",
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
                        targets = page.locator(
                            "button, [role='button'], select, input:not([type='hidden']), summary"
                        ).evaluate_all(
                            """elements => elements
                              .filter(element => {
                                const rect = element.getBoundingClientRect();
                                const style = getComputedStyle(element);
                                return rect.width > 0 && rect.height > 0 &&
                                  style.visibility !== 'hidden' && style.display !== 'none' &&
                                  (rect.width < 40 || rect.height < 40);
                              })
                              .map(element => ({
                                name: element.getAttribute('aria-label') ||
                                  element.innerText || element.getAttribute('name') ||
                                  element.tagName,
                                width: Math.round(element.getBoundingClientRect().width),
                                height: Math.round(element.getBoundingClientRect().height),
                              }))"""
                        )
                        small_targets.extend(
                            {
                                **target,
                                "surface_role": role,
                                "path": path,
                                "viewport": viewport["name"],
                            }
                            for target in targets
                        )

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

print(
    f"PASS: {len(checked)} role/surface/theme visits; "
    "5 viewports, reduced motion, first-tab keyboard focus, no page overflow or browser errors."
)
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
        for name, width, height in sorted(targets)[:3]
    )
    print(
        f"Small targets (<40px): {role} {path} at {viewport}px "
        f"({len(targets)} unique); examples: {examples}"
    )
print(f"Sanitized QA screenshots: {OUT}")
