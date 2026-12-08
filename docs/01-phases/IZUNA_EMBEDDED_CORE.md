# iZuna Embedded — Phase 2A read-only Discord companion

Owner requested VPS-free iZuna development in parallel with Hermes Calendar hardening. Baseline 07c9f946f98b1c503303401b6ec849a5daad5180; ChatGPT owns feat/izuna-core, Hermes owns fix/hermes-calendar-hardening and review documentation. Draft targets feat/lx-calendar-cloud, not main. No production deployment or Discord configuration authorized. Phase 2B RSVP, AI chat, management UI, reminders and native scheduled events are deferred until separately approved.

## Contract and security

POST /api/discord/interactions uses Laravel's stateless API route, no session/CSRF exemption on the web stack, no persistent bot process. Default disabled. Require PHP sodium and valid Ed25519 signature over timestamp plus unmodified request body, bounded body size and five-minute timestamp tolerance. Verify application ID; respond to signed PING with type 1. Only application command type 2/chat input type 1, exact approved guild, channel and member role. Other commands denied. Replies ephemeral, no mentions. No raw interaction, signature, credential or token logging; production debug must be off. Fresh signed read-only repeats have no mutation side effects; do not reuse this design for write commands without idempotency/replay protection.

Commands: /help, /calendar (auth-protected website link), /schedule (up to five ongoing/upcoming events within 30 days), /today (ongoing/future events before next WIB midnight), /scrim (scrims only), /nextscrim (next future scrim). Read only tentative/confirmed events with an explicit current-version synced Discord publication in the configured channel, and only while Calendar Discord is enabled and points at the same channel. Unpublished/stale/cancelled/other-channel events excluded. Return title and WIB time only, never notes, PIC, roster/account data. Discord role is not a website identity; owner must ensure the approved role/channel contain only authorized LX members. No DB mutations or new migrations. No token or OpenAI API needed for interaction replies.

## Configuration (server-only, after release approval)

IZUNA_ENABLED=false
IZUNA_APPLICATION_ID=
IZUNA_PUBLIC_KEY=
IZUNA_GUILD_ID=
IZUNA_CHANNEL_ID=
IZUNA_MEMBER_ROLE_ID=

Use real application ID/public key and owner-approved snowflakes; store configuration outside Git on the host. Do not set enabled until APP_DEBUG=false, sodium verified, correct release assets and prior backup/restore gates verified. Verify the private guild install, role and channel access before enabling. After approved deployment and handler readiness, set the Interactions Endpoint URL to https://luxuryelite.web.id/api/discord/interactions and verify Discord accepts the signed PING. No live token in chat or Git. Existing Discord Application behavior must be checked before changing endpoint.

Register only six guild-scoped commands via Discord's API or approved operator, using a narrowly scoped credential held securely; do not bulk overwrite unrelated commands. Command registration, real endpoint validation and Discord acceptance remain pending. Test unauthorized role/guild/channel, real signed PING, six commands using approved synthetic published fixture, response latency under Discord's three-second initial-response deadline. Defer if host cannot meet this deadline. Host scheduler for existing Calendar webhook updates and future reminders is separate; no cron changes in this branch. Disable IZUNA_ENABLED if rollback needed, leave Calendar data intact.

Reference: https://docs.discord.com/developers/interactions/receiving-and-responding

## Gates
- Synthetic signed requests and publication boundary tests, PHP lint, Pint, full CI.
- Integrate Hermes hardening only after review; rebase/merge under integration lead, rebuild verified tracked frontend release from final source snapshot (asset verifier binds PHP/config/routes too).
- Review no shared-file edits by parallel agents; independent security reviewer and explicit owner approval.
- No merge/main auto-deploy, credentials, real Discord calls or production writes from draft.

## Discord portal handoff — 8 December 2026 (supersedes earlier blocked attempt)

Owner supplied a successful portal handoff: iZuna was created separately from iRzell Hermes, private bot, Guild Install enabled, User Install and all privileged intents disabled, OAuth2 Code Grant disabled, default Install Link None, installed in LUXURY ELITE using guild-targeted authorization with scopes bot and applications.commands and least privilege permissions bitmask 84992. Portal values reportedly persisted after reload. This is owner-supplied evidence, not an independent live Discord verification by ChatGPT. Do not reuse the earlier unverified application ID or modify the Hermes application. No bot token/client secret was shared. The real application ID, public verification key and guild ID are supplied by owner; keep actual environment values out of Git. Authorized schedule channel ID and member role ID still pending. Endpoint remains blank, commands not yet registered. Private app requires Install Link None; a preselected guild installation URL is not an access control substitute.

Current integration candidate PR #25 at 5341f115d200cddda63330a7f8dde48e99147127 already includes the stateless route, controller, signature checks, PING and six immediate read-only command handlers. Older handoff observations about missing API route and absent schedule schema do not apply to this candidate. Use existing calendar_events and calendar_discord_messages; no scrims table, defer worker, persistent bot runtime or token for read-only replies is required. Use existing IZUNA_* configuration keys, not alternate DISCORD_APP_ID/DISCORD_PUBLIC_KEY names. Guild command registration is a separate authorized operator task; use per-command guild upserts or inspect existing commands before bulk replacement. Keep the bot token in secure operator/server configuration only, never Git/chat.

Deployment ordering: preserve disabled defaults until owner approves production release, verify APP_DEBUG=false, backup/restore, sodium, correct host and current release assets. Configure IZUNA_APPLICATION_ID, IZUNA_PUBLIC_KEY, IZUNA_GUILD_ID, IZUNA_CHANNEL_ID, IZUNA_MEMBER_ROLE_ID with verified values and calendar publication destination aligned; enable the handler only in the approved environment, refresh config cache, then save Interactions Endpoint URL in the portal so Discord can send its real signed PING and validate the response. Do not promise PING has passed before the portal actually verifies it. Register six guild commands securely and test approved role/channel plus denied scope and approved synthetic publication. Real deadline and live command acceptance pending. No automatic live posts or production changes from this draft.

Verified isolated QA at 28e86466613f10d8ee8afe4c1d9bf707cb050794: run 48064651609, job 147471368327, PHP syntax and Pint PASS (5 files), Pest 5 passed / 49 assertions. Combined PR #25 at 5341f11: tests 48069230876, browser 48069231409 and linter 48069230924 all successful. Live endpoint/latency, registration, real runtime and production release gates remain open. Dashboard redesign remains draft-only; Discord Center must distinguish owner-reported installation from live verified operation.

## Canonical Copilot alignment — 8 December 2026

The owner supplied the completed Copilot portal report again; the local izuna-handoff.md was reopened and confirms the reported separate iZuna application and successful installation. Portal installation is owner-reported, not a live acceptance test by this agent. The real public verification key and IDs are available to the authorized owner; do not copy environment values into Git. The old Hermes application ID must not be used. Permission bitmask 84992 is the sum of View Channel (1024), Send Messages (2048), Embed Links (16384), Read Message History (65536). The install URL preselects the guild; actual command authorization remains server-side. No privileged intents or administrator permissions required for the current scope.

Canonical candidate is draft PR #29, integration/dashboard-operations at 76e40af0df6fba6fd8930e1a2b8243370d759ec7, with tests run 48104670381, linter 48104670326 and Calendar browser QA 48104670213 all successful. It includes read-only owner-only GET /superadmin/discord (DiscordCenterController) in addition to POST /api/discord/interactions (InteractionController), and the existing calendar tables. The older Copilot sections 5 and 6 describing absent routes/schema are superseded for this candidate; do not create a second implementation or scrims table. PR25 is the preserved earlier bot/calendar baseline. Dashboard slice 2 is separate and must not be merged without review.

Configuration mapping: DISCORD_APP_ID -> IZUNA_APPLICATION_ID; DISCORD_PUBLIC_KEY -> IZUNA_PUBLIC_KEY; DISCORD_GUILD_ID -> IZUNA_GUILD_ID. IZUNA_CHANNEL_ID and IZUNA_MEMBER_ROLE_ID remain pending. IZUNA_ENABLED=false by default. DISCORD_CALENDAR_CHANNEL_ID must match IZUNA_CHANNEL_ID for published schedule queries; existing webhook URL is separate and must stay secret. Bot token is not required to verify incoming interactions; authenticated command registration is a separate one-time operator action, not implemented or executed by this handoff. Prefer guild-scoped per-command POST upserts rather than bulk overwrite. The existing six commands return immediate ephemeral type 4 responses, not deferred type 5. No Gateway, persistent worker or AI API required for this scope.

Next: confirm channel/role and private webhook destination, address outstanding review findings (safe date parsing/response length and oversized-body test), verify host/restore/release gates, then configure and deploy only after approval. Save the endpoint in the portal only when the enabled deployed handler is ready; Discord sends the signed PING on save. Verify real latency and register/test commands after approval. No live endpoint, credential access, command registration, server configuration or production writes were performed during alignment.

Official references: https://docs.discord.com/developers/interactions/receiving-and-responding ; https://docs.discord.com/developers/interactions/application-commands ; https://docs.discord.com/developers/topics/permissions
