# Phase 2B.3 — Scrim Calendar UI Design

**Status:** Proposal for owner review. No application implementation is authorized by this document.

**Task:** LX-SCRIM-04
**Base:** `integration/lx-scrim-center-v2` at `ee782f28e67c3f7ac040e8c39280172fe4ea172b` (SCRIM-03 merge)
**Purpose:** Add the first usable Scrim interface by extending the existing NEXUS calendar for members and management.

## Source contracts

- Phase 2B contract SHA-256: `d9b507fba59f10a0ede5e3d279bf821543568922e6ce9c810fa9ffa98dba9bec`
- Owner requirements SHA-256: `bc3036d972f5e86112a2bee3ddf75564c938655318afbac9b4ddf67467d59267`
- NEXUS master prompt SHA-256: `ac71e172e440b16821337b85e88f9e993bd3037a51577352ab911887e2696e47`
- NEXUS shared design SHA-256: `4629998dca5bca3c573fd8ba5fc1a846e7f2cf47775ce505fdfda694a35af41a`
- NEXUS data/state contract SHA-256: `b38263ddf0cef7ec90011bcf01958c3ce68fd4a4aa0d91e1e33aba7a78ce63df`
- REF-04 Smart Calendar SHA-256: `858dc737377069d12a47e4a6f5cba5af27c1a29315005011e4b72d3fb56bdf5e`

The design uses the existing LX NEXUS shell and REF-04 calendar proposal. REF-01/02 source images are listed as conversation attachments but are not present in the repository; this proposal does not claim a new visual mockup or reference-fidelity review.

## Scope

Extend the existing Calendar screen so a linked Scrim event can be opened and managed as a Scrim projection:

- Members can view only the existing safe, confirmed/live/completed projection.
- Management and Superadmin can view linked Scrim details, reschedule them, or cancel them through the existing protected Scrim endpoints.
- The calendar remains the sole date-based schedule surface. A linked Scrim is not editable as a second independent Calendar V1 record.
- Unlinked Calendar V1 entries keep their existing editor, recurrence, and publication behavior.

This first UI slice does not create Scrim records or bids, implement negotiation/status transitions, enter results, manage media/maps, or add a new Scrim overview/board. It does not add Discord behavior. The existing manual publish/sync action remains reachable for a linked event using the same `discord_publishable`, `discord_status`, `discord_publish_reason`, CalendarEvent version and `/management/calendar/{id}/discord` endpoint; no automatic send or retry is added.

## Existing interface and gap

SCRIM-03 provides:

- `PUT /management/scrims/{match}/schedule`: `version`, `timezone=Asia/Jakarta`, local `open_room_at`, and local `ends_at`; success returns `match_id`, `calendar_event_id`, and the new match `version`.
- `POST /management/scrims/{match}/cancel`: `version`; success returns `match_id`, `calendar_event_id`, and the new match `version`.

Both routes already use the management/superadmin role and privileged-authentication middleware. The service checks policy, versions, supported division/team ownership, overlap and transactional audit. Scheduling persists UTC; Start Game is derived as Open Room +15 minutes.

The existing `/management/calendar` Inertia projection has event fields and CalendarEvent version but does not provide the linked `ScrimMatch` ID, version, status, Open Room, or scheduled end. The existing UI therefore cannot safely call the Scrim endpoints from a linked event. This UI slice needs a management-only read projection addition; it does not need a new route.

## Proposed read projection

For management routes only, add a nullable typed `scrim` object to linked event props:

```ts
type ScrimCalendarProjection = {
    match_id: number;
    version: number;
    status: 'PENDING' | 'CONFIRMED' | 'LIVE' | 'COMPLETED' | 'CANCELLED' | 'DECLINED';
    open_room_at: string | null; // Asia/Jakarta local datetime for display/input
    start_game_at: string | null; // derived Open Room + 15 minutes
    scheduled_ends_at: string | null; // Asia/Jakarta local datetime
};
```

Do not expose management mutation fields, private contacts, negotiation notes, room credentials, or match internals to Member props. Keep existing member Scrim projection unchanged and safe. Do not infer a Scrim identity from `CalendarEvent.id`; use the explicit `match_id`.

## Interaction design

1. Selecting a linked Scrim event opens a Scrim detail drawer instead of the generic Calendar V1 editor.
2. The drawer labels Open Room, derived Start Game, scheduled end, division, team, opponent, and status separately. All date/time values are shown and entered in WIB.
3. Management can open an edit state for Open Room and scheduled end. Start Game is read-only and updates immediately from Open Room (+15 minutes), including midnight rollover.
4. Save sends the existing schedule payload and current Scrim `version`. On validation/version conflict, keep the user's draft visible and offer reload/review; do not retry automatically.
5. Cancel requires explicit confirmation, sends the current `version`, then shows the cancelled state and keeps the event/history visible.
6. Member view is read-only. View As cannot enable management actions. Existing Calendar V1 actions remain unchanged for unlinked events. For a linked event, preserve its current manual Discord publish/sync action and guards using the existing CalendarEvent version and endpoint; do not expose it to members or role preview.

Action availability follows the service contract: only `PENDING` and `CONFIRMED` can be scheduled/rescheduled; `PENDING`, `CONFIRMED`, and `LIVE` can be cancelled; terminal `COMPLETED`, `CANCELLED`, and `DECLINED` records are read-only.

The design follows the current `AppNexusLayout` global tiles and management rail. It reuses `/calendar` and `/management/calendar`; no new navigation entry, route, shell, dependency, or dashboard remake is introduced.

## Visual and responsive rules

- Use NEXUS navy, gold, cyan, and per-event division accents; division is shown by stripe, icon, and label, never color alone.
- Reuse the REF-04 Month / Week / Agenda calendar and selected-day agenda. Keep multiple same-day divisions readable and sort the agenda by Open Room.
- The drawer must distinguish Open Room from Start Game; event chips show Open Room and opponent without truncating the division label.
- Desktop keeps the selected-day agenda beside the calendar where the REF-04 layout allows. Tablet collapses it below the calendar before cells become too narrow. Mobile uses labelled day dots/count and a selected-day list; no horizontal page scrolling.
- Preserve existing keyboard focus, Escape/close, unsaved-change guard, reduced-motion, dark/light theme, and `ViewAsBanner` behavior. No new animation layer or heavy blur.
- Use no real or invented Scrim data in static fixtures. If a frame is later requested, label synthetic values `DEMO`; empty/loading/error states must be honest.

## Required states

- Loading and calendar unavailable/schema not ready.
- Empty month and filtered empty month.
- Linked Scrim detail, management edit, saving, success, validation failure and stale-version conflict.
- Cancellation confirmation, cancelled history, and denied/member read-only state.
- Unsupported/missing projection: preserve event visibility only where current rules permit and do not fall back to generic edit for a linked Scrim.

## Acceptance gates for the later implementation plan

- A linked Scrim management event exposes the Scrim ID and Scrim version separately from CalendarEvent ID/version.
- Member props contain no management-only Scrim fields or private values; member sees no mutation controls.
- Reschedule calls the existing route with exact version and WIB values; Start Game remains derived and crosses midnight correctly.
- Cancel calls the existing route once with explicit confirmation; no hidden retry or second Calendar record.
- Generic V1 create/edit/recurrence/Discord behavior for unlinked events remains unchanged.
- Test desktop, tablet, 390px and 375px layouts; keyboard, focus return, zoom/reflow, reduced motion, dark/light, loading/error/empty/conflict states.
- No Discord send, production migration, deployment, result/media workflow, or Scrim record creation is introduced.

## Open boundary

Creating BID/NEGOTIABLE/PENDING Scrim records is intentionally outside this UI slice. That workflow needs its own reviewed backend interface and owner-approved scope before it can be added. The next UI phase may start only after this design and a bounded implementation plan are approved.
