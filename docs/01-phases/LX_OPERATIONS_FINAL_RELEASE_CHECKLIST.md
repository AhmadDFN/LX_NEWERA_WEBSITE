# LX Operations Update — final release checklist

Owner requested completing all independent release work while Copilot finishes Calendar UI on 9 December 2026. Baseline a71d07a (PR35 all hosted CI green); live b73d3f6. ChatGPT sole deployment writer. Copilot owns Calendar UI and dashboard visual audit. Hermes owns Discord closeout. No production activation or merge implied by this document.

## Scope and implementation plan

- Local-only command registration helper using Python standard library, not a server dependency. Default is offline dry-run; explicit apply only after separate iZuna activation approval. Six guild-scoped commands with no options. Require exact application and guild IDs, verify bot identity and guild via GET, show names to change and require interactive confirmation. Per-command POST only, no bulk overwrite/deletion/global writes, no auto-retry after uncertain writes. No credentials in args, env, files, output or Git. Runtime role/channel authorization unchanged.
- Test offline with synthetic IDs and fake API; no real Discord request during development.
- Do not edit Calendar or dashboard files, shared backend services, migrations, lockfiles, generated assets or Copilot's worktree.

## Release 1 — website and Calendar (Discord disabled)

1. Obtain Copilot draft, review exact diff, role preview, division mapping and mobile/light/dark acceptance. Resolve critical findings. Merge into isolated integration branch, not main.
2. Refresh official revision-matched frontend artifact from CI after source freeze. Verify archive checksum, paths and manifest; all hosted CI, MySQL, browser QA, dependency audits pass on exact final SHA.
3. Verify fresh production database + private storage + compatible source/vendor/recovery environment encrypted backup. Existing preflight archive 9 Dec 04:01 WIB (SHA256 24cf3d0185e940ee3ed8a8ea759ce46b14309b15ef06b03d9b38907904faced0) is authenticated, not a database restore. Repeat with application writes paused at cutover. Retain independent recovery key material securely; DPAPI alone is device-dependent.
4. Restore rehearsal to a separate disposable local MariaDB 11.8.9 database; no production schema, no remote exposure. Verify table counts, migration ledger, private file checksum and avatar references; run upgrade on isolated copy and synthetic mutation tests. Do not publish restored data.
5. Before live changes, verify actual PHP web/CLI, APP_DEBUG=false, env permissions, physical docroot public-only, private storage continuity, runtime grants, session security and origin/edge access. Confirm exact host path and owner-approved settings; no changes to DNS/MFA/grants without separate approval. Resolve any host constraints with owner. Follow PRODUCTION_RELEASE_RUNBOOK.md and PHASE_1B_3_RELEASE.md.
6. Lock exact final release SHA and obtain visual acceptance. Owner has requested deployment, but exact cutover plan and recovery gate must be confirmed. Keep IZUNA_ENABLED=false and DISCORD_CALENDAR_ENABLED=false. No optional general webhook.
7. Deploy exact compatible source and verified assets/vendor. Preserve APP_KEY, production DB and private storage; run only two pending forward migrations. No migrate:fresh, db:wipe or rollback. Smoke public, login and authenticated role routes, calendar edits with authorized synthetic checks, asset marker, logs and consent. Do not send real Discord messages.
8. Rollback: stop writes if smoke fails; restore compatible previous application/assets/config with preserved DB (new tables are additive); if DB recovery needed, restore separately and reconcile post-snapshot writes before any owner-approved switch. Never directly overwrite live schema. Record final SHA/time/gates; announce website only after production proof.

## Release 2 — iZuna activation (separate owner GO)

- Confirm Hermes role target 1152, no dangerous effective guild privileges, flag remains. Confirm three private scrim webhooks by GET-only, no token/URL disclosure. Existing other administrator bots bypass privacy; owner decides separate remediation.
- Verify actual PHP web sodium support, signed PING and invalid signatures, HTTPS interaction endpoint. CLI sodium alone is insufficient.
- Owner transfers webhook credentials directly to protected production config; non-secret channel/role IDs from Hermes handoff. No general calendar fallback.
- Register six guild commands via helper in controlled activation window. No global or unrelated command changes. Configure portal endpoint, test signed responses and role/channel isolation, only enable features when ready. Explicitly authorized publication test only; reconcile scheduler verified before live use. No auto-thread, RSVP or new phase.
- Record activation evidence and publish separate notice.

## Known blockers at baseline

Production debug enabled, .env mode 0644 and physical root not isolated; production Sodium absent; restore rehearsal and independent key recovery not yet verified. Copilot handoff not yet received. Owner reports Hermes permission reduction; independent verification pending. No production mutations performed by this slice.
