# LX Alliance — Final Acceptance & Production Preflight

Date: 12 Desember 2026 (WIB)
Branch: `feat/lx-alliance-launch` · Draft PR #50
Reviewed RC before this acceptance: `575a20bef27f416151639364ab9ef8068cba5fc6`
Mobile acceptance fix: `6738943898e686b66ae7543eb274fd2e3fbe7e67`

## Final acceptance

The latest Project Lead comment on PR #50 identified that the mobile Close control was fixed inside an animated panel. Reproduction with normal motion at 390 × 320 and a real scroll of the modal moved the button to `y = -146px`, outside the viewport. The issue was reproduced.

The minimal fix moves the Close control to a sibling of the animated panel inside an untransformed wrapper. It remains fixed to the mobile viewport; the panel's existing opacity and subtle transform entrance remain. The desktop panel geometry and media lifecycle are unchanged. A poster load failure for a TikTok campaign now returns to the existing neutral placeholder and click-to-load control.

Browser acceptance now checks, with both normal motion and reduced motion, a 390 × 320 short viewport, actual modal scrolling, Close bounds and clickability, TikTok Play-control access, no horizontal overflow in the dialog, scroll lock and focus restoration. It also checks the available dialog content width, and a failed poster request. The original six approved viewports and existing Alliance browser scenarios remain in the matrix.

Local verification against an isolated SQLite preview:

- Alliance browser QA passed at all six approved viewport sizes and both motion modes. Short-screen normal-motion scroll keeps Close inside the viewport; Close restores focus and scroll lock. TikTok stub controls remain reachable; the poster-error state shows the LX placeholder and load button.
- The same browser QA passed again against the official CI artifact for source commit `6738943898e686b66ae7543eb274fd2e3fbe7e67` in the isolated local preview.
- Full Pest: 164 passed, 2 skipped, 1,884 assertions. Alliance Pest: 14 passed, 184 assertions.
- Pint, Prettier, ESLint, Svelte typecheck (0 errors / 0 warnings), and Vite build passed.
- Existing build warnings remain visible: optional Fontaine, runtime-resolved LX logo, and the >500 kB JavaScript chunk advisory. No dependencies or warning suppressions were added.

Official CI artifact was downloaded from run `48975168820`, source revision `6738943898e686b66ae7543eb274fd2e3fbe7e67`, archive SHA-256 `138b2145d118a1e9c8282b2dde9a0f482591ff99028a15a15d9c570192cda995`; its repository asset verifier passed before and after installation. The first CI run's asset and browser gates correctly rejected the previous stale bundle. After installing the refreshed artifact in commit `90b5c20baf8420e025a6d0f4cb5bd485b0d4f4d7`, all exact-head checks passed: [browser QA](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/48975693845), [PHP CI / MySQL / asset integrity](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/48975693853), and [quality](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/48975693891).

The existing encrypted backup metadata was inspected locally without opening or decrypting the archive: the recorded development backup is 19,409,232 bytes with SHA-256 `0f4687d59251491f884c65b38bf228ca9ba9dafe1d0459e79acdf5fcf85dd909`, matching the 7 December checkpoint. Its companion metadata file is 635 bytes. This is a development backup only; no production backup was found or verified.

Actual TikTok playback was verified earlier against the official post in the local Stage 3 preview, not with the deterministic stub. The short-viewport fix does not alter iframe source or lifecycle. Physical-device playback remains unverified; the mobile actual-playback evidence used browser emulation.

## Source and migration scope

The fix changes only `resources/js/components/public/AlliancePanel.svelte` and extends `tests/Browser/alliance_hero_qa.py`. This handoff is separate documentation. There are no PHP, database schema, sponsor data, Scrim V2, or dependency changes in this acceptance fix.

The current repository base `origin/main` is `a2c3fcd41f62c4df9f47b19119d14aeb0c47b4da`. Compared with that branch, the Alliance candidate has one migration: `2026_12_11_000001_create_alliance_campaigns.php`. It is additive and forward-only. This is not a statement about what is pending on production: target migration ledger and deployed revision could not be read, so the real host gap is **unknown** until authenticated verification.

## Production host preflight

Hostinger MCP currently requires reauthentication (`UNAUTHORIZED`). The local `lx-prod` SSH alias points at `luxuryelite.web.id:65002`, uses the dedicated `id_ed25519_lx_hostinger` identity and is configured as `StrictHostKeyChecking accept-new`. No matching production host-key entry exists in either local `known_hosts` file. Since the prompt requires a previously verified host key, SSH was not attempted and no new key was trusted. No credentials or keys were read or displayed.

Read-only public HTTPS checks on 12 December returned 200 for `/` and `/lx-build/release.json`; the response marker reports source revision `2d4cd8a96390a57f23b6036daeca307c1b703758`. The home document references `/lx-build` assets. The public `/alliance/featured` endpoint returns 404. The marker is an asset marker, not proof of the server checkout or active backend revision. It is 25 commits behind acceptance-fix source `6738943` by ancestry, but that is not a verified production source gap; actual server HEAD and route configuration remain unknown. The observed HTTPS edge response had CSP `upgrade-insecure-requests` and no `X-Frame-Options`, `Referrer-Policy`, or HSTS header. This does not establish the origin's header policy. The development Hostinger domain could not be reached from this network.

As a result, the following target-host items remain unverified: exact deployed source revision and document root; private Laravel root and storage permissions; CLI/web PHP and required extensions; MariaDB version/collation and runtime grants; GD/WebP; disk space; migration ledger and sponsor compatibility; origin CSP/security headers; Git auto-deployment; iZuna/Discord automation state; and current production backup metadata. The Hostinger connection must be reauthenticated and the exact production SSH host key pinned through an owner-controlled trusted channel before repeating read-only checks. Historical `PRODUCTION_READINESS_MASTER.md` observations are not treated as current production evidence.

## Backup and restore procedure

The recorded encrypted 7 December backup is for the development site only. It is not a production backup or restore rehearsal and must not be used to authorize a production cutover. No production backup was created or inspected in this preflight.

After separately authorized host access, before any release mutation:

1. Identify the actual LX database, current deployed commit/release marker, migration ledger, private storage root, live document root, and current application/vendor/assets. Do not infer identity from a domain label or old marker.
2. Record a quiescence window. Pause application writes and workers only under an approved operations plan; do not change cron, queues, deployment, or database during this preflight.
3. Create a fresh database dump using the host-supported consistent method. Back up private storage and the exact current application/vendor/assets as separate matching components. Preserve configuration recovery material securely without displaying or rotating `APP_KEY`.
4. Store all backup material encrypted outside the document root and repository, with access restricted to named operators. Record UTC time, source release SHA, migration ledger, item sizes, and SHA-256 manifests. Verify the database archive, storage files, and application/assets manifests.
5. Restore the database and matching private storage into a separately approved isolated destination using the same preserved `APP_KEY` and compatible application. Never restore over production. Verify ledger, sanitized table counts, representative relationships, and every storage checksum. Exercise the candidate migration from the captured ledger on a disposable copy using the exact target engine/version/collation; verify audit append/read and denied audit mutation under the real runtime grants. Record reviewer and result.
6. If restore, checksum, schema, or grants checks fail, stop. Keep the current release and backups intact and obtain an owner decision. LX migrations are forward-only; do not use rollback, `migrate:fresh`, or `db:wipe` on host data.

## Exact-SHA release procedure

1. Owner accepts this final RC against an exact branch SHA and signs off on remaining UI/media acceptance.
2. Confirm all required PR checks pass on the exact source SHA and its revision-matched official `lx-hostinger-frontend` artifact; verify manifest and SHA-256 integrity. Do not reuse the Stage 3 artifact for this source fix.
3. Keep PR #50 Draft until the owner separately authorizes merge. Merge only the approved SHA through the reviewed repository process.
4. Verify resulting `main` SHA and new exact-head checks. Check the actual deployment mappings first: historical notes report Git auto-deployment on both development and official domains, but that state needs current confirmation. Do not enable or rely on auto-deployment.
5. After separate production GO, capture and verify the fresh database, private-storage, and app/asset backups above; complete the isolated restore rehearsal before touching a live root.
6. Stage the exact approved application outside `public_html`; keep the existing official `_main_app`, old site data, and other roots untouched. Put only the reviewed Laravel `public/` entrypoint and assets under the approved public root. Preserve physical separation, runtime configuration and the existing `APP_KEY`.
7. Compare the production migration ledger with the candidate. Run only the reviewed additive forward migration if the target copy proves it is pending and compatible. No schema change is expected beyond the Alliance campaign migration relative to the current repository `main`; actual pending state is unknown until host inspection.
8. Perform an owner-approved controlled cutover. Verify guest home, roster and campaign fallback; management authentication and campaign editor; audit append; assets and private media isolation; deployed CSP/TikTok frame behavior; logs, mail and queues; and application health. Keep a named operator ready to stop traffic or apply the rehearsed compatible app/asset revert. Do not restore a production database as an application rollback.
9. Publish the campaign only after production smoke tests and separate explicit owner approval. Record SHA, backup references, migration state, operator, time and reviewer.

## RAPS POINT management publication procedure

After production release approval, guest/editor smoke tests, and written owner approval of rights and dates, use an authorized Management account at `/management/alliance/campaigns`. Find and reuse the existing active RAPS POINT sponsor record; verify identity and do not create a duplicate. Create `LX × RAPS POINT` with TikTok URL `https://www.tiktok.com/@lxe_team/video/7718034632498761012`, Featured placement, Exclusive mode, and priority 100. Keep it manual and open-ended only if the owner explicitly confirms; otherwise enter the approved WIB schedule. Save as draft, review the preview and approved artwork, then explicitly publish and select Featured. Verify the public hero, click-to-load player, canonical fallback, and pause control. No campaign was created or published in this preflight.

## Gate decision

Final code acceptance: **PASS after the narrow mobile fix and refreshed official artifact; exact-head CI passed.**
Production host preflight: **BLOCKED** (Hostinger reauthentication and verified SSH host key required).
Backup/restore: **BLOCKED** (no current production backup metadata or isolated production restore evidence).
Owner media rights and publication schedule: **PENDING**.
Production recommendation: **NO-GO**. Keep PR #50 Draft. Stop before merge, deployment, production mutation, campaign publication, or Scrim V2 changes.
