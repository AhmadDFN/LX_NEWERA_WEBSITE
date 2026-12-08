# iZuna multi-division routing — backend implementation

Implements the approved draft amendment (IZUNA_DIVISION_ROUTING_DRAFT.md) on branch `feat/izuna-multi-division-routing`, base `draft/izuna-division-routing` (f11afd4). Backend only: no Svelte, route, migration or dependency changes. Discord Center UI (four destinations view) remains pending and is listed below as out-of-scope work in files not owned by this change.

## Shared destination resolver — `app/Services/DiscordDestinations.php`

One validated source of truth consumed by the publisher, the interaction handler and (later) diagnostics:

- `forEvent(CalendarEvent)`: scrim events resolve through the division's scrim mapping (requires a supported division: `detonation|warfare|operation`); non-scrim events resolve through the general calendar destination. **A scrim with no/unsupported division returns null — there is no fallback to the general channel.**
- Fail-closed validation, applied globally: any duplicate or ambiguous mapping (two destinations sharing a channel, two sharing a webhook URL, a scrim channel equal to the general `IZUNA_CHANNEL_ID`) makes **every** destination resolve to null.
- `slugForChannel(channelId)` maps an interaction channel to exactly one division for command routing.
- Webhook URLs are never logged or included in any response.

## Configuration

- `config/services.php` → `services.discord.scrims.{detonation,warfare,operation}` with `channel_id` + `webhook` from `DISCORD_SCRIM_{DIVISION}_CHANNEL_ID` / `DISCORD_SCRIM_{DIVISION}_WEBHOOK_URL`.
- `config/izuna.php` → `allowed_role_ids` keeps the raw CSV tokens from `IZUNA_ALLOWED_ROLE_IDS` (trimmed, NOT filtered). The runtime validator rejects the whole list when any token is malformed, duplicated, or when the list is empty — malformed config is never silently repaired. There is no fallback to the legacy `IZUNA_MEMBER_ROLE_ID` check at runtime; the key is preserved only for compatibility. Bot role must never be configured here.
- `.env.example` documents the new keys with disabled defaults.
- `DISCORD_CALENDAR_ENABLED` remains the master switch for all Discord publication (general calendar and scrim channels).
- Duplicate detection is applied to **declared** channel IDs before invalid webhook targets are filtered out: a half-configured duplicate (valid mapping A + malformed-webhook mapping B sharing A's channel) fails the entire destination set closed, not just B.

## Role authorization (InteractionController)

- Guild and application checks unchanged; the single `IZUNA_MEMBER_ROLE_ID` requirement is replaced by the `IZUNA_ALLOWED_ROLE_IDS` allowlist. An interaction is authorized when the payload's `member.roles` contains at least one allowlisted snowflake. Empty/invalid allowlist, wrong guild, unknown channel, or a member with no allowlisted role is denied with the same ephemeral reply.
- The bot role must never be added to the allowlist — this is an operator invariant (Discord does not flag bot membership in the interaction payload); documented here and in the setup checklist.
- A Discord role grants zero website rights; website RBAC is untouched.

## Command routing (six commands, unchanged names)

- **General channel (`IZUNA_CHANNEL_ID`)**: `/help`, `/calendar` as before; `/schedule` and `/today` answer only with non-scrim events published to the calendar channel **and only while the configured calendar channel equals the general command channel** — a mismatched channel keeps the commands disabled until explicitly authorized; `/scrim` and `/nextscrim` never return scrim data here — they point the user to the division channels. No aggregate scrim exposure in general.
- **Division scrim channels**: `/scrim`, `/nextscrim`, `/schedule`, `/today` answer only with that division's scrims; `/help`, `/calendar` remain available.
- Any other channel, DM or missing `channel_id` is denied.
- Eligibility unchanged: only `state=synced`, current-version publications **whose binding matches the currently validated target (both `channel_id` and `webhook_id`)**, so a replaced webhook can never expose a stale binding; tentative/confirmed; 30-day window; WIB day boundary for `/today`. Ephemeral replies (flags 64), `allowed_mentions.parse=[]`, sodium Ed25519 signature over raw bytes with 5-minute timestamp tolerance, application ID check, 64 KiB body bound, 1800-character response cap, and per-event safe date parsing (a malformed stored date is skipped, never leaked).

## Publication and edits (CalendarDiscordSync + CalendarController)

- Destination is resolved **server-side under the event lock** from the event's own category/division; client input cannot choose a channel or webhook.
- Unroutable scrim publication returns the new `unroutable` state with an explicit controller message (no silent general-channel post, no binding row).
- A scrim **requires a supported division at create/update**, not just at publication: `CalendarController::validateRelations` refuses scrim events without a division whose slug is detonation/warfare/operation (existing legacy rows in the database remain untouched; they simply cannot be republished until corrected).
- One-message-per-event binding retained; webhook identity/channel verified before send; update/cancellation PATCH the same message; uncertain create parks in `review`; permanent rejections are never retried by the scheduler; 429 honors `retry_after`.
- **Removed or changed destination after publication**: `sync` parks the existing binding in `review` (`destination_unconfigured` / `destination_mismatch`) **under the lock, without any HTTP call and without losing the stored message ID**; the scheduler never resumes parked rows. The `DISCORD_CALENDAR_ENABLED=false` master switch still short-circuits to `disabled` before any row is touched.
- **Edits that change a published event's route (category or division) are refused** while any `calendar_discord_messages` binding exists — recovery is manual (cancel old + create a new event in the correct division, publish explicitly). Same-destination edits and cancellation remain allowed.

## Tests (Pest, HTTP fakes, isolated SQLite)

- `tests/Feature/Phase2A/IzunaInteractionTest.php` — updated for the allowlist and per-channel behavior; covers signature/timestamp/PING, oversize body, role/guild/channel denial, general-channel non-scrim eligibility with exclusion of unpublished/stale/other-channel/cancelled/scrim rows, per-division scrim ordering with cross-division isolation, malformed stored dates, bounded response, invalid/empty allowlist.
- `tests/Feature/Phase2A/IzunaMultiDivisionRoutingTest.php` — new: per-division publication routing and binding, no fallback for unsupported/missing divisions, duplicate/ambiguous config fail-closed, destination-changing edit refused, uncertain/permanently-rejected create parked, no webhook URL/token leakage in replies, props, audit logs or binding rows, cross-division isolation through the interaction endpoint.
- `tests/Feature/Phase2A/CalendarDiscordTest.php` — fixture event switched to a non-scrim category so the general-calendar path keeps covering the sync mechanics (uncertain create, rate limit, permanent failure, destination mismatch).
- All role/channel/webhook IDs are synthetic; no production values required. No real Discord API calls.

## Out of scope / report-only

- `DiscordCenterController` + Svelte Discord Center still report a single destination; they should move to the shared resolver and show four sections (general + three divisions). Files not owned by this change.
- `EventEditor`/`Calendar/Index` Svelte: derived destination display and the `unroutable` error surfacing reuse the existing `discord_status`/session-error channels; no frontend contract change was made (props unchanged).
- Command registration with Discord and live PING validation remain operator tasks after release approval.
