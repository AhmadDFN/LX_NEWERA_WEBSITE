# Calendar and Dashboard Visual Review

**Review date:** 2026-12-09  
**Tested integration base:** `59fe2561df76023c09e8cb4619d5edf29b6e35f6`

## Coverage and method

The review used an isolated SQLite database and synthetic QA accounts only. `IZUNA_ENABLED` and `DISCORD_CALENDAR_ENABLED` stayed disabled; browser checks made no live Discord requests and did not use production credentials or data. No non-Calendar dashboard or shared-shell source was modified.

The dashboard smoke visited 20 authenticated routes as Superadmin, Management, and Member in both light and dark themes (40 role/route/theme visits). Each route was checked at 375, 390, 768, 1280, and 1440 pixels. Checks covered horizontal overflow, page and console errors, reduced-motion preference, first-tab keyboard focus, and account-deletion confirmation/cancel behavior. Interactive controls below 40 pixels in either dimension were recorded as diagnostics, not used to modify out-of-scope pages.

Calendar browser QA covered manager create/edit/cancel/duplicate/weekly recurrence, month/week/agenda views, filters, date navigation, scrim division/team selection, unsaved-edit publication blocking, disabled Discord readiness, the 375-pixel modal and Escape behavior, and member read-only/direct-route denial. Phase 2A feature tests additionally exercise destination readiness, credential non-disclosure, and publication denial during role preview.

## Findings

### P2 — Light-theme sidebar navigation has poor contrast

- **Location:** `resources/css/app.css:232-233, 329-332, 355-362`
- **Evidence:** `management-overview-light.png` and `member-profile-light.png` show muted, low-contrast navigation text against the retained navy sidebar in light mode.
- **Reproduction:** Set the authenticated dashboard appearance to Light and open `/management` or `/settings/profile`.
- **Proposed fix:** Set the light-mode `--sidebar-foreground` and inactive navigation colors for the dark gradient, then verify text contrast across normal, hover, and active states.
- **Ownership:** Shared CSS is outside this review's edit scope; no change was made.

### P2 — Profile deletion trigger creates invalid nested buttons and a hydration warning

- **Location:** `resources/js/components/DeleteUser.svelte:36-40` nests a `Button` in `DialogTrigger`; `resources/js/components/ui/dialog/DialogTrigger.svelte:13-16` renders a native button by default.
- **Evidence:** Visiting `/settings/profile` produced a Svelte `hydration_mismatch` console warning. The deletion confirmation still opened and its Cancel action closed it during QA.
- **Reproduction:** Load `/settings/profile` as a member and inspect the browser console during hydration.
- **Proposed fix:** Compose the trigger as one native button, using the dialog trigger's child-composition option or an equivalent single-button pattern.
- **Ownership:** Shared account/dialog components are outside this review's edit scope; no change was made.

### P3 — Several mobile dashboard controls are smaller than the review's 40-pixel diagnostic threshold

- **Location:** Shared control defaults at `resources/js/components/ui/button/Button.svelte:34,37`, sidebar trigger at `resources/js/components/ui/sidebar/SidebarTrigger.svelte:16-18`, and View As controls at `resources/js/components/ViewAsBanner.svelte:30,41,51`. Examples include account actions on `/management/accounts` and `/superadmin/accounts`, roster actions on `/management/players` and `/superadmin/staff`, and appearance/profile/security controls.
- **Evidence:** At 375 and 390 pixels, the diagnostic found controls below 40 pixels in one dimension: a 28×28-pixel sidebar trigger, 32-pixel appearance choices, and multiple 32–38-pixel action buttons or inputs. Mobile captures include `management-accounts-mobile.png`, `management-roster-mobile.png`, `superadmin-accounts-mobile.png`, `superadmin-staff-mobile.png`, and `member-appearance-mobile.png`.
- **Reproduction:** Open the listed routes at 375 or 390 pixels and inspect their visible controls; the QA script emits per-route measurements.
- **Proposed fix:** Increase shared hit areas where practical, especially icon-only controls, and check row actions and form controls for consistent mobile sizing.
- **Ownership:** These dashboard surfaces and shared controls are read-only for this assignment; no change was made.

### P3 — Account profile mixes English copy into the Indonesian interface

- **Location:** `resources/js/pages/settings/Profile.svelte:132` and `resources/js/components/DeleteUser.svelte:23-38`
- **Evidence:** `member-profile-light.png` shows “My Profile”, “Delete account”, and English warning copy among Indonesian page content.
- **Reproduction:** Open `/settings/profile` as a member with the Indonesian interface.
- **Proposed fix:** Localize the remaining profile and deletion-confirmation strings consistently with the surrounding account settings.
- **Ownership:** The profile and shared deletion component are outside this review's edit scope; no change was made.

## Verification results

- Phase 2A Pest: **35 tests, 420 assertions passed**.
- PHP Pint for `CalendarController.php`: passed.
- Svelte type check: **0 errors, 0 warnings**; ESLint and Prettier checks passed.
- Vite production build passed. Existing build warnings remain: optional `fontaine` is absent, `/images/logo-lx.png` is unresolved at build time and left for runtime resolution, and the main JavaScript chunk exceeds 500 kB.
- Calendar browser QA passed with no browser page or console errors.
- Dashboard browser QA passed all 40 visits across the five viewports with no horizontal overflow, page errors, or console errors. The separately recorded profile hydration warning is a console warning, not an error.

Sanitized screenshots are session artifacts, not repository assets, under `files/qa-calendar-dashboard/lx-calendar-browser/` and `files/qa-calendar-dashboard/lx-dashboard-browser/`. The captured fixtures contain synthetic QA identities and events only.
