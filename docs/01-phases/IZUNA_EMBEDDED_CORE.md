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

Use real application ID/public key and owner-approved snowflakes; store configuration outside Git on the host. Do not set enabled until APP_DEBUG=false, sodium verified, correct release assets and prior backup/restore gates verified. Verify the private guild install, role and channel access before enabling. Set the Interactions Endpoint URL to https://luxuryelite.web.id/api/discord/interactions only after deploy and signed PING acceptance. No live token in chat or Git. Existing Discord Application behavior must be checked before changing endpoint.

Register only six guild-scoped commands via Discord's API or approved operator, using a narrowly scoped credential held securely; do not bulk overwrite unrelated commands. Command registration, real endpoint validation and Discord acceptance remain pending. Test unauthorized role/guild/channel, real signed PING, six commands using approved synthetic published fixture, response latency under Discord's three-second initial-response deadline. Defer if host cannot meet this deadline. Host scheduler for existing Calendar webhook updates and future reminders is separate; no cron changes in this branch. Disable IZUNA_ENABLED if rollback needed, leave Calendar data intact.

Reference: https://docs.discord.com/developers/interactions/receiving-and-responding

## Gates
- Synthetic signed requests and publication boundary tests, PHP lint, Pint, full CI.
- Integrate Hermes hardening only after review; rebase/merge under integration lead, rebuild verified tracked frontend release from final source snapshot (asset verifier binds PHP/config/routes too).
- Review no shared-file edits by parallel agents; independent security reviewer and explicit owner approval.
- No merge/main auto-deploy, credentials, real Discord calls or production writes from draft.

## Discord portal handoff — 8 December 2026

Owner supplied the Copilot handoff (izuna-handoff.md). Browser automation was blocked by APPROVAL_DENIED; no portal settings or installation were applied. An application ID was observed, but its identity/name was not verified. Reuse only after owner verifies the application in General Information. Public key, bot user ID, guild ID, authorized schedule channel ID and member role ID remain pending. Do not create a duplicate application, reset token, or bypass the denied browser approval. Guild install with bot and applications.commands scopes, least-privilege permissions and no privileged intents is the intended setup; a guild-preselected install link is not a substitute for authorization and server-side guild/channel/role checks.

The handoff's no-calendar-table/no-API-route observations refer to an older source snapshot, not this stacked candidate. Existing Phase 2A calendar_events and calendar_discord_messages are the authoritative sources. No separate scrims table or interaction bot token configuration is needed for read-only replies. Command registration is a separate authorized operator task; use per-command guild upserts or review existing commands before any bulk replacement. Real credentials stay outside Git and chat.

Verified isolated QA at 28e86466613f10d8ee8afe4c1d9bf707cb050794: run 48064651609, job 147471368327, PHP syntax and Pint PASS (5 files), Pest 5 passed / 49 assertions. Synthetic fixtures only. Full integrated CI, release artifact, live signed PING/latency, Discord installation and production release gates remain open.
