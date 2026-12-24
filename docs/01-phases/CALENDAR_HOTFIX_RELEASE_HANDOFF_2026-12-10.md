# Calendar division hotfix — cloud handoff, 10 Dec 2026

## Verified repository state
- PR #45 exact candidate `72697363ca78a3ec0854c0e34865120b378deaac`: quality 48447985852, PHP 8.3/8.4/8.5 + MySQL + hostinger-assets 48447985870, calendar browser QA 48447985878 all successful (seven jobs). Revision-matched release marker produced by the actual Actions build. Main merge `a2c3fcd41f62c4df9f47b19119d14aeb0c47b4da`; main push checks separate.
- PR #46 synced hotfix into Scrim V2 integration `91d06b92b4807c58355b231e3f6baeeca1a409ea`; preserve latest LX NEXUS specs.
- Issue #44 reopened after automatic close on merge: production acceptance is still outstanding. Production query on 9 Dec returned empty divisions. Owner approved insertion of three canonical rows, but Desktop Commander offline and Hostinger MCP lacks SQL execution. No production change occurred.

## Smallest owner-authorized repair
The currently deployed Calendar already supports these slugs. No frontend deployment is necessary for the data-only repair. Verify fresh owner-controlled backup, correct production DB assigned to luxuryelite.web.id, table schema and existing rows before changing anything. Use an authorized host terminal or hPanel phpMyAdmin; no new remote grants, cron, exposed endpoint, auto-deployment or credential transfer. Prefer the tracked forward migration once the verified private application release is staged. If owner opts to do just the approved data repair in hPanel, follow the transactional insert-only procedure below. Do not run if schema differs or backup not verified.

Read-only preflight:
```sql
SELECT DATABASE();
SHOW CREATE TABLE divisions;
SELECT id, name, slug FROM divisions ORDER BY id;
```

Expected canonical values are warfare / Havoc Warfare, detonation / Detonation 5v5, operation / Hazard Operations 3v3. Review existing rows first. On the approved schema with unique slug and InnoDB, execute only the following DML in one transaction, while no competing division setup is running:
```sql
START TRANSACTION;
INSERT INTO divisions (slug, name, created_at, updated_at)
SELECT 'warfare', 'Havoc Warfare', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM divisions WHERE slug = 'warfare');
INSERT INTO divisions (slug, name, created_at, updated_at)
SELECT 'detonation', 'Detonation 5v5', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM divisions WHERE slug = 'detonation');
INSERT INTO divisions (slug, name, created_at, updated_at)
SELECT 'operation', 'Hazard Operations 3v3', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM divisions WHERE slug = 'operation');
SELECT id, name, slug FROM divisions ORDER BY id;
```
Commit only after verifying all statements succeeded and the result matches the catalog; otherwise ROLLBACK. Interactive transaction handling depends on the client; do not assume separate phpMyAdmin requests retain the same connection. If interactive transaction control is unavailable, use the approved migration or an authorized SQL client instead. Do not mark the migration as applied manually. Future migration detects existing slugs and preserves them. Do not run migrate:fresh, broad seed, UPDATE, DELETE or schema replacement.

## Production acceptance
Check real division IDs and names, authenticated /management/calendar create modal (three choices with Discord off), team options depend on actual selected division, member cannot create, preserve existing calendar entries. Do not insert test events into live production; use owner-approved real schedule or isolated staging fixture. Capture sanitized counts/actual result; close #44 only after production acceptance. Keep iZuna and calendar integration off. App release remains governed by [production runbook](PRODUCTION_RELEASE_RUNBOOK.md).

## Secure CI/CD follow-up (planning only)
Do not turn on hPanel Git Auto Deployment; its repository clone under document root is incompatible with LX private sibling + public-only layout. Design a manually dispatched workflow with protected production environment and trusted branch, exact verified SHA/artifact and explicit approval; read-only preflight, fresh backup verified, staging directory outside public_html, verify source/vendor/asset hashes and public-root package, migration allowlist, atomic compatible application/public cutover, HTTP and authorized UI smoke, halt and rollback plan. Dedicated deployment key stored only in approved secret store, pinned host fingerprint, narrow access, no secrets in logs. No pull_request-triggered production jobs, no untrusted artifacts, no automatic migrations on push, no production secret setup or workflow execution yet. Hosting capabilities and GitHub environment approval support must be verified before implementation. Main and integration are not equivalent to live production.
