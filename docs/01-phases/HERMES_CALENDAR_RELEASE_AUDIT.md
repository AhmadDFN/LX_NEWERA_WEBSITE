# Hermes Calendar Release Audit — Independent Review (Issue #21)

- **Base snapshot:** `07c9f946f98b1c503303401b6ec849a5daad5180` (`feat/lx-calendar-cloud` PR #20).
- **Review branch:** `review/hermes-calendar-release` (this commit is docs-only).
- **Reviewer:** Hermes (independent), model-router v3.2; skills loaded: `model-router`, `lx-release-verification`.
- **Scope:** read-only independent audit. No source, migration, workflow, asset, or shared-doc change. No merge/deploy/migration/force-push.
- **Date:** 2026-12-08 (SE Asia / WIB).

## 1. Skills used and routing

- `model-router` (`C:\Users\ASUS\AppData\Local\hermes\skills\model-router\SKILL.md`) — routing.
- `lx-release-verification` (`...\productivity\lx-release-verification\SKILL.md`) — gate tiers, read-only host preflight, report skeleton.
- Pruned/unavailable in this session: `github`, `superpowers:*`, `lx-design`. GitHub work done via `gh` CLI (authenticated) instead. No unavailable skill blocked the audit.

## 2. Verified facts (evidence)

- Candidate HEAD `07c9f94` matches PR #20 `headSha`; PR state OPEN, mergeable.
- CI run `48054347550` (event pull_request) conclusion **success**, headSha `07c9f94` — all 7 checks green: `browser`, `quality`, `ci (8.3)`, `ci (8.4)`, `ci (8.5)`, `hostinger-assets`, `mysql`.
- `mysql` job (`.github/workflows/tests.yml:120-146`) runs PHP 8.4, MySQL 8.4, `php vendor/bin/pest tests/Feature/Phase1B tests/Feature/Phase2A` then `DatabaseEngineTest.php` with `LX_TEST_DISPOSABLE_MYSQL=1`. → migration + concurrency + forward-only rollback safeguards verified on MySQL 8.4.
- `browser` job (`.github/workflows/calendar-browser.yml`) runs Playwright 1.51.0 against a disposable SQLite DB with synthetic manager/member accounts; assertions include member denial of `/management/calendar` (403), mobile overflow at 375px, zero page errors.

### Local re-execution on `review/hermes-calendar-release` (worktree)

| Gate | Command | Result |
|---|---|---|
| Pint | `php vendor/bin/pint --test` | PASS |
| Format | `npm run format:check` | PASS |
| Lint | `npm run lint:check` | PASS (after wayfinder build) |
| Types | `npm run types:check` | PASS (0 errors / 0 warnings) |
| Build | `npm run build` | PASS (wayfinder generated) |
| Pest (SQLite) | `php vendor/bin/pest` | PASS — 119 passed, 2 skipped, 1347 assertions |
| Migrate | `php artisan migrate` | PASS — both new migrations ran (`000002`, `000003`); `migrate:status` clean |

Migration files present: `2026_12_08_000001_repair_missing_sessions_table.php`, `2026_12_08_000002_create_calendar_events.php`, `2026_12_08_000003_create_calendar_discord_messages.php`. All three forward-only (`down()` throws `LogicException`).

## 3. Findings by severity

### HIGH — none

### MEDIUM

**M-1. Infinite reconciliation on permanent 4xx for first-time Discord create**
- File: `app/Services/CalendarDiscordSync.php:137-147`, `176-190`.
- On a `POST ?wait=true` that returns `400/401/403/404/405/413/422` (no `message_id` yet), state becomes `'retry'` / `error_code='request_rejected'`. `reconcile()` (line 181) selects rows with `state IN (synced,retry,sending)` and `retry_at <= now()` with no attempt counter, so a permanently rejected create (e.g. revoked webhook 401/403, oversized embed 413, deleted channel 404) is retried every ~2 min forever by the every-minute scheduler (`routes/console.php:10`).
- Impact: steady load on Discord, no escalation to human review, `attempt_id` cleared each pass.
- Proposed fix (ChatGPT owns): map permanent 4xx on create to `'review'` (consistent with the existing uncertain-create policy), or add an attempt counter / cap (e.g. 5) then escalate to `'review'` with `error_code='request_rejected_final'`. Existing tests (`CalendarDiscordTest` lines 79-96) only cover ambiguous *timeout*, not permanent 4xx — add a case.
- Severity: Medium (operational noise; no data loss, no duplicate message because `wait=true` + no `message_id`).

**M-2. Two event sources, no public-authority definition**
- Files: `app/Http/Controllers/Public/HomeController.php:57` (`publicRows('events', ...)` → "upcomingEvents" on the public landing); `app/Http/Controllers/CalendarController.php` (new `calendar_events`).
- The new calendar lives in `calendar_events`; the public homepage still reads the legacy `events` table. There is no reconciliation path, so after cutover the public "upcoming events" can diverge from the internal calendar (stale TimeTree-era rows, duplicate listings).
- Proposed fix: define in the TimeTree cutover plan which source is authoritative for the public homepage; either migrate `calendar_events` → `events` publication or expose a filtered public calendar projection. Until then, treat as a known consistency gap.
- Severity: Medium (process/data, not code bug).

### LOW

**L-1. Strict request-key whitelist rejects standard Laravel form fields**
- Files: `app/Http/Controllers/CalendarController.php:109`, `:141`.
- `abort_if(array_diff(array_keys($request->all()), [...]) !== [], 403)` treats *any* extra input key as forbidden. A request carrying `_token` (standard `@csrf` hidden field), query-string params, or any future field returns 403 instead of ignoring unknowns. Works for the current Inertia client (XSRF header, no `_token`), but fragile for curl/API extensions and non-Inertia callers. Also note `publishDiscord` uses `$request->all()` which includes query params.
- Proposed: either document "JSON-only / Inertia-only" contract, or ignore unknown keys and rely on `$request->validate()`. Keep the strict variant only if intentional; current tests don't assert the 403-on-extra-key behavior beyond `room_password` → forbidden (which is covered).
- Severity: Low.

**L-2. WIB/UTC year-boundary inconsistency in single-event validation**
- File: `app/Http/Controllers/CalendarController.php:136-137,149`.
- `before:2100-01-01` (line 136-137) is evaluated in app timezone (UTC, per `config('app.timezone')`), while the repeat year guard (line 149) uses WIB. A single event at `2099-12-31T23:30Z` passes validation but renders as 2100-01-01 WIB. Repeat guard catches the multi-event case only. Edge case; no data corruption.
- Proposed: apply the same WIB-based year check to single events, or change the boundary to `before_or_equal:2099-12-31T23:59` in WIB.
- Severity: Low.

**L-3. No attempt cap / retention on `calendar_discord_messages`**
- Files: `database/migrations/2026_12_08_000003_create_calendar_discord_messages.php`; `CalendarDiscordSync.php`.
- Rows are never cleaned up; FK is `restrictOnDelete`, so `calendar_events` rows cannot be deleted while a Discord row exists (no delete route exists today, so not currently reachable). Fine at expected volume; document as a future-operational note if events ever need purging.
- Severity: Low.

### INFORMATIONAL / verified strengths

- **RBAC / View-As:** `/calendar` (member, read) vs `/management/calendar` (management+superadmin) both guarded by `EnsureRole` + `EnsurePrivilegedAuthentication`; `publishDiscord` aborts under View-As (`CalendarController.php:108`, `RolePreview::current`). Member projection hides PIC name, `pic_user_id`, `series_key`, `version` (`projection()` lines 174-185) and disables edit (`canEdit=false`). Member cannot be PIC (`validateRelations` lines 164-167 + test).
- **Timezone:** storage UTC (`CarbonImmutable ... ->utc()`, line 143-144); render WIB via `TIMEZONE='Asia/Jakarta'` (`CalendarEvent.php:12`); Discord payload uses WIB + Discord `<t:…>` local timestamps (`CalendarDiscordSync.php:196-202`).
- **Concurrency:** optimistic `version` check + `lockForUpdate()` on event and relation rows (`CalendarController.php:93-97`, `validateRelations`); stale edit rejected with 422 (`version` error). Tested (`CalendarTest.php:73-85`).
- **Discord safety:** webhook URL is env-only and regex-validated (`~^https://discord\.com/api/(?:v10/)?webhooks/([0-9]{17,20})/([A-Za-z0-9_-]{20,200})$~D`, line 24); separate channel ID must match (`:25,72`); destination GET verified (`id`, `channel_id`, `type===1`, line 121-124); redirects disabled (`:119`); payload excludes notes and PIC (`payload()` lines 192-222); `allowed_mentions parse []` prevents @everyone even if title contains it (`CalendarDiscordTest.php:24,64-67`); first message only on explicit privileged publish (never on cron/reconcile — `sync()` lines 68-70, 91-93).
- **Ambiguous-create protection:** on timeout/uncertain create, row goes to `'review'` and is never auto-resynced (`CalendarDiscordSync.php:79-83,154-157`; tested lines 79-96).
- **Forward-only migrations:** all three `down()` throw `LogicException`; `DatabaseEngineTest` asserts rollback rejection (verified on MySQL 8.4 in CI).
- **Audit hygiene:** `audit()` excludes free text (`notes`, `title`, `opponent`, `format`) (`CalendarController.php:188-191`); ActivityLog records create/update/discord_sync.
- **No new dependencies:** confirmed (composer.lock/package-lock unchanged except pre-existing sponsor bumps already on main).
- **No secrets in repo:** webhook URL/channel ID only via env; `.env.example` leaves them blank (`DISCORD_CALENDAR_ENABLED=false`).

## 4. Database readiness

- Schema: `calendar_events` (id, title, category, division_id FK nullOnDelete, team_id FK nullOnDelete, pic_user_id FK nullOnDelete, opponent, format, starts_at indexed, ends_at, status indexed, notes, series_key uuid indexed, version, created_by FK, timestamps); `calendar_discord_messages` (calendar_event_id PK FK restrictOnDelete, webhook_id, channel_id, message_id nullable, synced_version, state indexed, attempt_id uuid, attempted_at, retry_at, error_code, timestamps).
- Verified: SQLite (local) and MySQL 8.4 (CI run `48054347550`, `mysql` job). Migration ledger clean after run.
- **BLOCKED (not verifiable here):** Hostinger actual DB engine/ledger/backup metadata. No authorized read-only hosting access is configured in this session; per Issue #21 rules I did not create/modify any database. See §6.

## 5. Hostinger preflight — BLOCKED (read-only not authorized)

- No Hostinger MCP credential/SSH key was available to this Hermes session; I did not request or use unrelated credentials.
- Per `lx-release-verification` §6 and Issue #21 "only if already authorized read-only hosting access exists": I cannot verify app root, PHP CLI, migration ledger, backup checksums, cron, or APP_DEBUG. Recorded as BLOCKED, not fabricated PASS.
- Minimum owner action to unblock: grant read-only SSH (or Hostinger MCP) for `~/domains/<domain>/public_html` on the official domain, or run the read-only checklist in `docs/01-phases/PRODUCTION_RELEASE_RUNBOOK.md` and paste sanitized output. Do not enable cron or Discord flag until then.
- What is already documented (from the candidate's own preflight note in `PHASE_2A_LX_CALENDAR.md`): official domain enabled, Git auto-deploy targets `main`, no configured cron jobs, no verified backup/restore path yet.

## 6. TimeTree transition — checklist + data-mapping template

TimeTree cannot export events (per its own help article, updated 2026-10-22). Migration is manual and reviewed. No scraping, no credentials, no fabricated data, no automatic Discord publication during migration.

### 6.1 Pre-cutover (owner actions)

1. Owner exports/copies the upcoming TimeTree schedule (list or screenshots) — read-only reference; TimeTree stays readable until acceptance.
2. Normalize into the mapping table in §6.3 (WIB, Asia/Jakarta).
3. Owner picks an explicit cutover date; events before it stay in TimeTree as history.
4. Review duplicates against `calendar_events` (title + start WIB + team) before insert.
5. Resolve ambiguous dates/times with the owner; do not guess.
6. Confirm division/team mapping to existing `divisions`/`teams` rows (no new FKs created ad hoc).
7. Confirm PIC mapping to active management users; inactive PICs are stored but excluded from the PIC dropdown.
8. Confirm status mapping (tentative/confirmed/completed/cancelled).
9. Decide public-homepage authority (M-2) before cutover.
10. No Discord publication during migration; publication is a separate, explicit per-event action after cutover.

### 6.2 Cutover acceptance

- All normalized upcoming events present in `calendar_events` with correct WIB→UTC storage.
- No duplicate series (series_key grouped where applicable).
- Member read view and management edit view verified on a synthetic + one real event.
- TimeTree kept read-only for ≥30 days post-cutover as fallback reference.
- Old match history / bulk importer remain optional (not prerequisite).

### 6.3 Data-mapping template (manual)

| # | Source (TimeTree) | Title | Category (scrim/internal/tournament/meeting) | Start WIB (YYYY-MM-DD HH:MM) | End WIB | Division | Team | Opponent | Format | PIC (username) | Status (tentative/confirmed/completed/cancelled) | Shared notes | Duplicate? (Y/N + existing id) | Notes |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | screenshot 2026-.. |  |  |  |  |  |  |  |  |  |  |  |  |  |

Rules for filling: leave fields blank (do not infer) when unknown; max duration 7 days; weekly repeats are materialized as 1–12 separate rows with a shared `series_key` (no whole-series edit yet); notes are shared with all members — no passwords/personal data.

## 7. Unresolved blockers (no GO claimed)

1. Hostinger read-only verification (app root, PHP CLI, migration ledger, backup metadata/checksums, cron, APP_DEBUG) — BLOCKED, owner action required (§5).
2. Verified isolated restore rehearsal (MariaDB target) — not performed; candidate doc already states no authorized target. Do not fabricate PASS.
3. TimeTree source data not yet provided by owner; mapping template delivered (§6.3).
4. M-1 (infinite reconciliation) — recommend fix before release; not blocking data but blocks clean operational posture.
5. M-2 (public homepage authority) — decision needed before cutover.

## 8. Recommended verdict

**NO-GO for production release today.** Candidate code quality gates are green (CI run `48054347550`, all 7 checks; local re-run above). Production GO requires: authorized Hostinger read-only verification + verified backup/restore target + owner-approved forward migration + cron setup + M-1 fix + TimeTree mapping review. ChatGPT (integration lead) owns source fixes and final review.

## 9. Handoff

- Base SHA: `07c9f946f98b1c503303401b6ec849a5daad5180`.
- Branch: `review/hermes-calendar-release` (docs-only commit), draft PR → `feat/lx-calendar-cloud` (not main).
- No changes to `feat/lx-calendar-cloud`, `main`, source, migrations, workflows, assets, or `.env`.
- ChatGPT reviews and integrates after evidence and owner release approval.
