# Phase 2B.1 — Scrim Domain, Schema, Authorization, and CI Foundation

> **Status:** Owner approved for implementation on `feat/codex-scrim-v2-foundation`. Stop after this sub-phase. Do not merge the resulting Draft PR.

## Goal

Add the minimum forward-only Scrim V2 domain foundation to the current integration baseline, enforce role/privacy boundaries, and run the focused suite in CI on SQLite and disposable MySQL. This phase does not create scheduled matches: the Calendar Projection Engine is not part of 2B.1, so there are no Scrim mutation routes.

## Binding decisions

- Start Game remains derived as Open Room +15 minutes; no manual override.
- Future date/time input and display use WIB (`Asia/Jakarta`) and persistence is UTC. This phase adds no schedule-time fields or scheduling UI.
- Calendar V1 is a projection. Its existing production data is not mutated by this phase. `calendar_event_id` is nullable and unique so the relationship can be added safely later.
- No match creation, status mutation, game mutation, or schedule endpoint is exposed until the Calendar Projection Engine is implemented and reviewed.
- No dashboard remake, LX NEXUS page, or visual implementation. Each screen needs its own visual approval.
- Issue #44 remains open pending owner acceptance. No production mutation, deploy, bot activation, real notification, main merge, force push, destructive reset, dependency change, or production workflow.
- Compare PR #33 with the current integration implementation; do not merge it as part of this work.
- Do not seed maps, matches, games, results, roster data, or schedules. The Warfare fixture remains documentation-only in this phase.

## Architecture and schema decision

Create `scrim_matches`, `scrim_games`, and `scrim_maps` only. Reuse existing `divisions`, `teams`, `calendar_events`, effective-role logic, privileged-authentication middleware, and append-only activity log. Enforce same-division match/team ownership with the existing composite `(teams.id, teams.division_id)` key. Match-to-Calendar linkage is nullable/unique and restrictive on deletion. Game numbering is unique per match; map slugs are unique per division. Status and optimistic `version` are separate from notification state.

Defer `scrim_contacts` and `scrim_media` until the approved negotiation and Media Vault slices define actual fields, access rules, storage, retention, and audit behavior. They are not needed to establish the current domain and would be speculative now. No private contact/note/media fields are introduced. Member output must use an explicit safe allowlist projection.

The schema and policy are groundwork, not an invitation to add routes. There are no Scrim write routes in this sub-phase, so no operation can bypass the not-yet-built Calendar Projection Engine or create a scheduled match. Audit actor attribution for future mutations must use the original authenticated actor; effective role/View As may only restrict access.

## Files in scope

- One additive, forward-only migration for the three Scrim tables.
- `app/Models/ScrimMatch.php`, `ScrimGame.php`, and `ScrimMap.php` with constrained relations/casts.
- `app/Policies/ScrimMatchPolicy.php` and safe projection class/service, registered using the project's policy conventions.
- `app/Http/Middleware/EnsurePrivilegedAuthentication.php` to share the existing MFA proof check with policy authorization; `app/Http/Controllers/Admin/RosterController.php` to return a validation error when a Scrim-linked team is deleted.
- `tests/Feature/Phase2B/*` using `RefreshDatabase`, explicit synthetic fixtures, and no live services.
- `.github/workflows/tests.yml` to include PRs targeting `integration/lx-scrim-center-v2` while retaining existing main/release checks; run Phase2B tests on SQLite and the disposable MySQL service.
- This plan document.

No frontend source, built release artifact, public Calendar behavior, SSH/Hostinger state, credentials, local skills, environment files, or cache files are in scope.

## Task 1 — Domain schema, models, and database invariants

**Interfaces:** existing division/team/calendar tables and composite team key; new models expose only relationships required by later approved slices.

1. Add Phase2B feature tests with explicit `RefreshDatabase` coverage for SQLite. Write tests first for required tables/columns/relations, nullable unique Calendar linkage, unique game number, per-division map slug, cross-division team rejection, invalid foreign keys, and forward-only rollback refusal.
2. Run the focused test file and confirm it fails because the schema/models are absent.
3. Add the minimal forward-only migration and three Eloquent models. Use restrictive foreign keys for historical references; do not add speculative contact, media, scoring, schedule, negotiation, or map-seed data.
4. Re-run the focused tests. Verify migration and constraint behavior on SQLite and the disposable MySQL CI service.

**Expected:** the tests fail before implementation, pass after; SQLite and MySQL reject invalid relationships/duplicates, accept a nullable Calendar link, and `down()` refuses before any DDL.

## Task 2 — Policy and safe projection boundaries

**Interfaces:** existing `UserRole`, `RolePreview`, `EnsureRole`, `EnsurePrivilegedAuthentication`, and `ActivityLogger`.

1. Add policy and projection tests first. Cover guest denial, member read-only access, member mutation denial, management/superadmin policy access, session-bound effective-role View As restriction, explicit safe-field allowlisting, and absence of private fields. Confirm current behavior fails because the policy/projection does not exist.
2. Implement policy decisions that require a session and an authenticated actor matching the policy actor, then respect both original authority and effective View As role. A View As session can narrow permissions, never elevate them. Reuse the existing MFA proof check for privileged policy abilities; keep mutation policy available for later reviewed services but do not expose mutation routes. Deny deletion until a non-destructive history policy is approved.
3. Implement an explicit member-safe projection; do not serialize an Eloquent model wholesale or attach private Calendar relations to the caller model during authorization. Since contacts, notes, rooms, and media tables are deferred, prove that unknown/private attributes are not copied to the projection.
4. Add a missing-table-safe guard to the existing management team-delete operation so Scrim foreign keys produce a validation response rather than a database exception, while pre-migration deployments still work. Add route-level MFA enforcement coverage and prove there are no Scrim POST/PATCH/PUT/DELETE routes. Do not add a read endpoint solely for testing.

**Expected:** role/projection tests pass; management operations remain behind the established MFA gate when enforcement is active; no Scrim HTTP mutation route is registered; audit actor logic continues to identify the original user.

## Task 3 — CI Foundation and complete verification

**Interfaces:** existing test/lint/build/release workflow jobs and disposable MySQL service.

1. Add Phase2B to the test suite's explicit RefreshDatabase grouping (and keep SQLite as the default PHPUnit/Pest connection).
2. Extend PR trigger branches to include `integration/lx-scrim-center-v2` without removing existing branch coverage, main checks, checksum/release-artifact guard, or Hostinger asset verification. Reuse a per-run disposable MySQL service; do not add a production deployment workflow.
3. Run focused Phase2B tests under SQLite and disposable MySQL, the relevant Phase2A Calendar regression, database rollback/upgrade safeguards, full relevant PHP suite, PHP Pint, frontend quality checks, and `npm run build` because the CI workflow is touched. Do not refresh or fabricate official release markers/artifacts; verify tracked frontend artifacts remain unchanged.
4. Review the full diff for secrets/local skill files and compare PR #33's file overlap only. Commit tested changes, push the requested feature branch, and open a Draft PR to `integration/lx-scrim-center-v2`; do not merge.

**Expected:** local checks pass or a specific environment blocker is recorded; CI is triggered against the integration base and retains existing main/release checks; PR is Draft; main and production remain unchanged.

## Acceptance criteria

- Only the three approved domain tables exist; all migrations are additive and forward-only.
- FK/unique constraints enforce division/team, match/game, map, and optional one-to-one Calendar link integrity.
- Domain status/version fields exist; there is no schedule mutation or Scrim HTTP mutation endpoint.
- Policy honors original role and effective View As role; members cannot mutate; guest access is denied.
- Privileged policy operations require the current authenticated session actor and configured MFA proof; completed Scrim history cannot be deleted, and linked teams cannot be deleted through the roster endpoint.
- Member-facing data is produced only through an allowlist projection.
- Phase2B tests are isolated with `RefreshDatabase`, run on SQLite and disposable MySQL in CI, and protect Calendar V1 behavior.
- No contacts/media tables or map/match/game/score/roster/schedule seeds are added.
- No visual UI, production write, deployment, notification, dependency change, or merge occurs.
- Tested commit is pushed to `feat/codex-scrim-v2-foundation` with a Draft PR to integration.

## Deferred to separately approved sub-phases

Warfare catalog migration/seeding, schedule fields and WIB/UTC conversion, Open Room +15 calculation, Scrim Builder, Calendar Projection Engine, negotiations, results, records, contacts/media, visual screens, and manual iZuna notification. Before a Builder save can schedule anything, the Calendar Projection Engine must exist and its transaction/uniqueness behavior must pass review.
