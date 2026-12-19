# Phase 2B.2 — Calendar Projection Engine Proposal

Status: Owner approved on 2026-12-19. Phase 2B.1 foundation PR #49 was accepted and merged to `integration/lx-scrim-center-v2` at `9a118cda9bd675efc997d97849dbebf20b821b9a`; implementation is authorized on a bounded branch from that base.

## Owner decision

- Owner approved this implementation subphase with Open Room +15 minutes as the default Start Game time, including midnight rollover; no management override is included.
- Revisit an override only after a separate owner decision reconciles the older override requirement with the current Phase 2B contract.

## Goal

Provide one transactional application service that schedules a Scrim match and maintains its single linked Calendar V1 event. Calendar remains the projection of the Scrim schedule. Existing unlinked Calendar V1 events retain their current behavior.

## Prerequisites

- Accept and review the Phase 2B.1 domain foundation and its CI evidence.
- Align `integration/lx-scrim-center-v2` with current `main` through a reviewed, non-force-pushed integration change. Preserve the existing PR #49 draft and its history.
- Rebuild `public/lx-build` only from the official CI artifact for the exact candidate source revision. Keep `hostinger-assets` verification enabled.
- Review the engine API and these acceptance cases before implementation begins.

## Scope

- Add scheduling fields and constraints only after confirming the existing Phase 2B.1 schema and Calendar V1 columns.
- Implement a backend Calendar Projection Engine service and focused tests. Do not add UI, Discord sends, automatic notifications, migration data, or production changes in this subphase.
- Keep UI work as a later LX NEXUS-compatible subphase with its own design review.

## Scheduling rules

- Accept local date, Open Room time, and timezone as validated inputs. The product timezone is `Asia/Jakarta`.
- Derive Start Game as Open Room plus 15 minutes, including date rollover at midnight. Persist instants in UTC and format display values in WIB.
- Open Room is a room availability time, never the match start time.
- Owner requirements mention a management override for Start Game. Owner approval on 2026-12-19 explicitly excludes the override from this implementation; the Phase 2B contract's +15-minute rule governs this slice.
- Require an existing team belonging to the selected supported division. The Phase 2B.1 `teams` table has no active/inactive state and supports hard deletion, so row existence is the active-team test; no new flag or roster-placement gate is introduced.
- Reject invalid ranges, unsupported division/team pairs, and overlapping scheduled scrims for the same team. Do not treat different teams as conflicts.
- Unscheduled BID/NEGOTIABLE records remain unscheduled and have no Calendar event.

## Transaction and concurrency model

1. Authorize the original authenticated actor and effective role. View As can narrow authority, never elevate it. Require the existing privileged-session MFA proof for management mutations.
2. Begin one database transaction and lock the target match/team rows needed for the decision.
3. Compare the submitted match `version` with the stored version. Return a validation/conflict response for stale edits.
4. Validate division/team ownership, status transition, and same-team overlap while holding the relevant locks.
5. Create or update the Calendar event and Scrim projection in the same transaction. Enforce the unique nullable `scrim_matches.calendar_event_id` link and make retries idempotent by operating on the locked match identity.
6. Increment the version and append a sanitized audit event in the same transaction. Audit actor attribution uses the original authenticated actor. Omit contacts, room codes, private notes, and media contents.
7. Commit only when both records and audit entry succeed. Any error rolls back the whole operation.

Use a consistent lock order for match, team, and Calendar rows to reduce deadlocks. Database uniqueness remains the final protection against duplicate links. Return a retryable conflict when a concurrent request wins; never create a second Calendar event as a recovery shortcut.

## Projection ownership and compatibility

- Scrim schedule edits go through the engine. A linked event cannot be independently changed through Calendar V1 routes in ways that diverge from the Scrim projection.
- Existing Calendar V1 events without a Scrim link remain editable using their current rules.
- Calendar reads continue to use the existing Calendar projection and WIB presentation conventions.
- Cancellation updates the Scrim status and projection consistently while preserving match/game history. Hard deletion is out of scope.
- Management endpoints are `PUT /management/scrims/{match}/schedule` and `POST /management/scrims/{match}/cancel`; both remain behind the existing role, privileged-authentication and request-throttle middleware. Scheduling and cancellation never call external integrations.
- The engine does not call Discord, iZuna, email, scheduler jobs, or external integrations. Manual publishing remains a later explicit action.
- Missing Phase 2B tables must fail closed with a clear unavailable response, consistent with current schema-readiness checks.

## Authorization and privacy

- Guests are denied. Members receive only the existing allowlisted safe projection and cannot mutate schedules.
- Management/superadmin mutation authorization follows the original role, effective View As restriction, and MFA proof.
- Validate actor/session identity in the service boundary as well as route policy.
- Do not expose opponent contacts, negotiation notes, private room details, or internal audit payloads in member props or Calendar/Discord projections.

## Test plan for the implementation subphase

- WIB input persists as the expected UTC instant and reads back as the same WIB value.
- Open Room +15 crosses midnight correctly, including year boundary.
- A fixed synthetic Clock is used; tests do not depend on runner timezone.
- Valid match scheduling creates exactly one Calendar event and one unique link.
- Rescheduling updates that event rather than creating another.
- Failure at each write/audit step rolls back all database changes.
- Concurrent/stale version edits produce a conflict and no duplicate event.
- Same-team overlap is rejected; different-team schedules remain allowed.
- Unsupported/mismatched division and team, inactive team, invalid transition, and missing schema fail safely.
- Guest/member/management/superadmin, View As restriction, and missing MFA proof cases are covered.
- Member-safe props and audit records exclude private contact/room/note data.
- Calendar V1 regression tests prove unlinked events keep existing behavior and linked events cannot diverge.
- Manual Discord publishing remains untouched and is not invoked by scheduling.
- Run focused Phase 2B tests on SQLite and disposable MySQL, relevant Calendar regression suite, Pint, frontend quality/build only if frontend sources change, and the CI workflow including `hostinger-assets`.

## Acceptance gate

- One linked Calendar event maximum per scheduled Scrim; no orphan or duplicate projection after success, retry, conflict, or rollback.
- WIB/UTC round-trip, midnight rollover, overlap rules, authorization/MFA, audit/privacy, and Calendar V1 regression tests pass on supported CI databases.
- No automatic external publishing or production mutation.
- CI Hostinger asset gate passes using the official revision-matched artifact; no release markers or frontend assets are fabricated.
- Owner approved this proposal and implementation subphase on 2026-12-19.

## Follow-on work

After the engine passes review, prepare a separate NEXUS-compatible UI proposal for negotiation board, Scrim builder, match detail/results, and calendar multi-event display. Preserve the current LX NEXUS dashboard shell, responsive and accessibility behavior, and use synthetic fixtures until the backend contract is accepted.
