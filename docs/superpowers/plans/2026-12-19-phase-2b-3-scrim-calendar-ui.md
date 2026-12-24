# Phase 2B.3 — Scrim Calendar UI Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let members read safe Scrim calendar projections and let Management/Superadmin view, reschedule, or cancel linked Scrims from the existing NEXUS calendar.

**Architecture:** Extend only the management Calendar Inertia projection with an explicit linked-Scrim read object. Keep existing schedule/cancel endpoints authoritative, and route linked management Scrims to a dedicated drawer instead of the generic Calendar V1 editor. Reuse existing NEXUS shell, date/time rules, Calendar V1 behavior, and dependencies.

**Tech Stack:** Laravel 13, PHP 8.3+, Pest, Inertia.js, Svelte 5 runes, TypeScript, Tailwind CSS v4, existing Playwright browser QA.

**Spec:** `docs/01-phases/PHASE_2B_3_SCRIM_CALENDAR_UI_DESIGN.md` (approved design); Phase 2B contract and NEXUS REF-04/data-state specifications.

## Global Constraints

- Work from `integration/lx-scrim-center-v2` exact base `ee782f28e67c3f7ac040e8c39280172fe4ea172b` in a separate Codex branch/worktree.
- No new dependencies, schema changes, Scrim record creation, bids, negotiation, results, media, maps, production changes, or deployment. Preserve the current manual Discord publish/sync action for linked events with its existing permissions, CalendarEvent version and endpoint; do not add automatic sends or retries.
- Existing routes remain authoritative: `PUT /management/scrims/{match}/schedule` and `POST /management/scrims/{match}/cancel`; use Scrim `version`, not CalendarEvent `version`.
- Present/input event times in `Asia/Jakarta`; persist UTC through the existing service. Start Game remains derived as Open Room +15 minutes, including date rollover.
- Only Management/Superadmin may receive the new management read object or mutation controls. Preserve effective-role checks, MFA middleware and member-safe Calendar projection; View As cannot elevate.
- Only linked Scrim events use the Scrim drawer. Unlinked Calendar V1 events retain their current editor, repeat, and publication behavior.
- Svelte 5 runes only. Preserve NEXUS shell, keyboard/focus, reduced-motion, dark/light, responsive layout, and safe empty/error states. No fake live data.
- Build tracked frontend assets only through the official exact-source CI artifact; never hand-edit generated bundles or suppress build warnings.

## Review Focus

1. Management-only IDs, versions, status, and times must not leak to members or View As Member. Pin with backend props/privacy tests and direct-route denial.
2. Linked Scrim events must never fall through to Calendar V1 edit/duplicate; unlinked V1 Scrim and non-Scrim events must keep current behavior. Pin both paths in browser QA.
3. WIB input and display must keep Open Room distinct from derived Start Game and scheduled end, including `23:50` rollover. Pin in feature and browser tests.
4. Stale version, validation failure, and repeated clicks must not silently retry, close over the draft, or create a second CalendarEvent. Pin conflict and one-request browser cases.
5. Terminal statuses, missing Scrim schema, denied role, and mobile/keyboard interactions must fail safely and accessibly. Pin status, fallback, and viewport states.

---

### Task 1: Management-only linked Scrim read projection

**Files:**
- Modify: `app/Http/Controllers/CalendarController.php`
- Create: `tests/Feature/Phase2B/ScrimCalendarProjectionTest.php`

**Interfaces:**
- Consumes: existing `CalendarEvent` → `scrimMatch` relationship and `ScrimMatch::start_game_at` accessor.
- Produces: optional `scrim` object on management linked-event props: `match_id`, Scrim `version`, Scrim `status`, and WIB `open_room_at`, `start_game_at`, `scheduled_ends_at`. Member projection remains unchanged.

- [x] **Step 1: Add failing feature tests** for management linked-event props (Scrim ID/version distinct from CalendarEvent ID/version), member redaction, View As Member route denial, unlinked-event compatibility, and missing-table safety.
- [x] **Step 2: Run the new test file** with `php artisan test tests/Feature/Phase2B/ScrimCalendarProjectionTest.php`; confirm the new assertions fail before implementation.
- [x] **Step 3: Add the management-only `scrim` read object** inside `CalendarController::projection()` only when a linked Scrim exists. Format nullable dates in `CalendarEvent::TIMEZONE`; do not alter member output or infer match ID from event ID.
- [x] **Step 4: Run the new feature test file**; all five projection/privacy/compatibility cases must pass.
- [x] **Step 5: Run `vendor/bin/pint --dirty --format agent`**; no PHP formatting diff remains.

### Task 2: Typed Calendar projection and linked-Scrim view

**Files:**
- Modify: `resources/js/components/calendar/calendar.ts`
- Modify: `resources/js/pages/Calendar/Index.svelte`
- Create: `resources/js/components/calendar/ScrimEventDrawer.svelte`

**Interfaces:**
- Consumes: optional `CalendarEvent.scrim` from Task 1; existing calendar event selection and `canEdit` props.
- Produces: linked management Scrim detail drawer; read-only display for terminal states; generic `EventEditor` remains for unlinked events. Preserve the current manual Discord publish/sync action with its existing CalendarEvent version, `discord_publishable` guard and endpoint. Member events continue to use the existing safe read-only calendar detail.

- [x] **Step 1: Add browser assertions** to `tests/Browser/calendar_qa.py` for opening a linked Scrim, distinct Open Room/Start Game/end labels, and confirming that a linked event does not expose generic V1 edit or duplicate actions.
- [x] **Step 2: Update the isolated CI fixture** in `.github/workflows/calendar-browser.yml` to create one synthetic linked `PENDING` Scrim and CalendarEvent; ensure the workflow can run for pull requests targeting `integration/lx-scrim-center-v2` as well as `main`.
- [x] **Step 3: Add the optional typed Scrim projection** and route management linked-event selection to `ScrimEventDrawer.svelte`; do not alter member props or unlinked event dispatch.
- [x] **Step 4: Render the NEXUS calendar detail state** with division, team/opponent, status, Open Room, derived Start Game and scheduled end; show only status-allowed Scrim actions and preserve the existing guarded manual Discord publish/sync action without changing its request behavior.
- [x] **Step 5: Run `npm run build` and `npm run format:check`**; resolve type, Svelte, Tailwind, and format errors without suppressing warnings.

### Task 3: Schedule/reschedule and cancellation interactions

**Files:**
- Modify: `resources/js/components/calendar/ScrimEventDrawer.svelte`
- Modify: `tests/Browser/calendar_qa.py`
- Test: `tests/Feature/Phase2B/CalendarProjectionEngineTest.php` (extend only where a missing existing assertion is found)

**Interfaces:**
- Consumes: Task 2's Scrim projection and existing protected update/cancel endpoints.
- Produces: one explicit request per user action, with server validation/version errors rendered accessibly and no automatic retry.

- [x] **Step 1: Add failing browser assertions** for management reschedule payload, `23:50` → `00:05` Start Game display, stale-version error preserving draft, cancellation confirmation, terminal-state actions hidden, and manual Discord action visible only under its existing publishable/no-View-As guards.
- [x] **Step 2: Implement reschedule with Inertia `router.put()`** using `match_id`, current Scrim `version`, `timezone: 'Asia/Jakarta'`, local Open Room, and local scheduled end. Permit only `PENDING`/`CONFIRMED`.
- [x] **Step 3: Implement cancellation with Inertia `router.post()`** using `match_id` and Scrim `version`; require native confirmation and permit only `PENDING`/`CONFIRMED`/`LIVE`. Keep manual Discord publishing independent and unchanged.
- [x] **Step 4: Preserve the draft on validation/version conflict**, offer an explicit reload/review action, disable duplicate submission while busy, and close only after a successful server response.
- [x] **Step 5: Run targeted Pest coverage** with `php artisan test tests/Feature/Phase2B/CalendarProjectionEngineTest.php tests/Feature/Phase2B/ScrimCalendarProjectionTest.php`; verify rollback and linked-event uniqueness remain intact.

### Task 4: Browser regression and exact-source release validation

**Files:**
- Modify: `tests/Browser/calendar_qa.py` only as required by Tasks 2–3.
- No other CI workflow or generated asset edits.

- [x] **Step 1: Run isolated browser QA** on the synthetic SQLite application using the existing `calendar-browser.yml` preparation steps and `python tests/Browser/calendar_qa.py`; assert no browser/page errors.
- [x] **Step 2: Capture desktop and mobile screenshots** from the browser run at 1440×900 and 375×812; verify labelled calendar events, drawer usability, no overflow, 44px targets, and no private data in member state.
- [x] **Step 3: Run full required checks:** `php artisan test`, `vendor/bin/pint --dirty --format agent`, `npm run build`, `npm run format:check`, and the repository quality/type checks used by CI. Check `git diff --check`.
- [ ] **Step 4: Push the scoped branch and open a Draft PR** to `integration/lx-scrim-center-v2`; inspect exact-head PHP 8.3/8.4/8.5, MySQL, quality, asset, and calendar-browser jobs.
- [ ] **Step 5: If the asset gate requests a refresh, download only the official `lx-hostinger-frontend` artifact for the exact source SHA; verify `source-commit.txt`, `SHA256SUMS`, and `node scripts/hostinger-assets.mjs verify`; import only the verified bundle and rerun exact-head CI.
- [ ] **Step 6: Stop at Project Lead review/merge gate.** No merge to integration, main, or production and no deploy from this implementation plan without the appropriate explicit approval.

---

## Expected review evidence

- Exact base, source SHA, PR and diff.
- Feature test output for management projection, member redaction, V1 compatibility, missing-schema behavior, schedule/cancel request contract and conflict handling.
- Browser evidence for management/member roles, linked/unlinked event distinction, no privacy leakage, WIB rollover, cancellation, desktop/mobile, keyboard/Escape and reduced motion.
- Full exact-head CI results and official asset provenance if frontend files change.
- Confirmation that no Scrim creation, negotiation, result/media, Discord, production, or deployment scope was added.
