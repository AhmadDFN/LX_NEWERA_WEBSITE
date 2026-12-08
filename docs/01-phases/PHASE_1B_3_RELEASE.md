# Phase 1B.3 release checklist

**Staging validation: PENDING. Production release: NO-GO.** Target-host checks and independent staging sign-off are outstanding.

The canonical [domain rules](../00-core/DOMAIN_RULES.md) govern the existing Laravel, Inertia, and Svelte implementation. Phase 2 stays locked. The historical 1B plan's Laravel Excel proposal was superseded by the bounded native workbook parser. The current CI commands are `composer lint:check`, `npm run lint:check`, `npm run format:check`, `php artisan wayfinder:generate --with-form --skip-database`, `npm run types:check`, `npm run build`, and `php vendor/bin/pest`.

## Target-host update — 2026-12-08

The production database for `luxuryelite.web.id` was confirmed to have zero tables before initialization. On Hostinger MariaDB 12.3.4, all 10 Laravel migrations completed with `php artisan migrate --force`; no `migrate:fresh`, seeder, or APP_KEY rotation was used. The database now has 21 tables, including `sessions`. The official import applied 11 unpublished Management profiles, 4 achievements, 3 legacy landing entries, and 1 inactive sponsor after a successful dry-run. A second dry-run reported every item as `Keep`. HEAD checks for `/`, `/login`, and `/roster` returned 200; this is not authenticated or browser QA.

This bootstrap does not close the release gate. Production database/private-storage backup and restore, physical document-root isolation, authenticated role/privacy QA, independent staging review, and formal owner/reviewer sign-off remain outstanding. The production checkout is `b8ca451819799b7e24e145258201d05219ad6036`, while its frontend release marker still names `c6e85dc17a8547e3fd3e20bd957a0baf38b2cc58`. The post-merge `tests` workflow failed at `hostinger-assets` with `TRACKED_STATUS=failure`; refresh and verify a matching frontend artifact before release.

## Release candidate local evidence

Codex Cloud reran the following checks on 2026-12-06 against the Phase 1B.3 working tree with the built Vite assets. Hosted CI and staging are separate release gates.

| Check | Local result |
|---|---|
| Vite build, Pint, ESLint, Prettier, Svelte checks | Passed. Svelte reported zero errors and warnings. Vite reported the existing font fallback, runtime logo resolution, and chunk size warnings. |
| `php vendor/bin/pest --compact` on SQLite | 86 passed, 727 assertions. The MySQL-only integration test was skipped here and run below. |
| `php vendor/bin/pest tests/Feature/Phase1B --compact` on MySQL Community Server 8.4.13 | 38 passed, 376 assertions. |
| `LX_TEST_DISPOSABLE_MYSQL=1 php vendor/bin/pest tests/Feature/DatabaseEngineTest.php --compact` on MySQL 8.4.13 | 1 passed, 14 assertions. Verified legacy-account upgrade and two independent writers contending for the final roster slot and a duplicate UID. |

The implementation session also verified audit grants and database restore on a disposable MySQL instance, and ran a local Chromium smoke test for role boundaries, recovery sign-in, View As, and the mobile roster. Complete the independent browser review and the deployment-host checks below before release.

## Isolated Cloud staging rehearsal

On 2026-12-06, Codex Cloud built and exercised candidate `fe1f00658c518e042b58eabc4cb052740a7adfac` using synthetic fixtures, a loopback-only Laravel server with debug disabled, and disposable MySQL Community Server 8.4.13. The [draft PR checks](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/pull/2/checks) passed on that candidate.

- Chromium passed member dashboard access, role denials, manager and owner recovery-code sign-in, View As and exit, the mobile roster in reduced-motion mode, XLSX preview and commit, scoped audit-log access, consent withdrawal, and revocation of an existing member session. The retired portrait paths and the root environment file returned 404. The MFA gate was exercised only in the disposable synthetic environment.
- The MySQL runtime account supported the application flows and could append audit entries. Direct audit updates and deletes were denied. A backup restored the profile, user, and audit row counts into a separate schema, and comparison of the restored private storage passed.
- Target-host TLS, edge cache, mail and queues, owner TOTP enrollment and recovery, and independent staging sign-off remain pending. GitHub reported no configured staging environment and `main` as unprotected at the time of this rehearsal.

## Sandbox revalidation and rollback finding

On 2026-12-06, [draft PR #2](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/pull/2) candidate `24e08c5643714f94aef852b7135e454858d1b8b9` passed six hosted CI jobs. In the isolated Cloud sandbox, MySQL 8.4.13 with `utf8mb4_0900_ai_ci` passed the Phase 1B suite (38 tests, 378 assertions) and the legacy-upgrade and concurrency test (1 test, 14 assertions). Two additional probes (31 assertions) verified current TOTP, one-time owner recovery codes, and anonymous photo access before and after consent withdrawal. The runtime audit account could read and append. MySQL denied direct UPDATE, DELETE, and ALTER while preserving the actor snapshot on account deletion. Database and private storage were restored into separate destinations and the restored WebP was served with `no-store`. The retired portrait URLs returned 404 at the sandbox origin. Real hosting, CDN behavior, and independent sign-off remain pending.

- **Root cause.** Laravel reverses the migrations in descending order. On the previous candidate, `2026_12_05_000003_create_feature_flags` dropped `feature_flags`. Next, `2026_12_05_000002_create_lx_foundation` dropped `activity_logs`, `sponsors`, `achievements`, `division_placements`, `player_game_accounts`, `player_profiles`, `teams`, `divisions`, and `site_settings`. Only then did `2026_12_05_000001_add_lx_access_to_users` check for null email and abort. MySQL commits each of these DDL operations, so the later exception left a partially reverted schema. The replay on a disposable database confirmed loss of `feature_flags`, `player_profiles`, and `activity_logs` while the synthetic email-less owner remained.
- **Prevention.** All three LX migrations are forward-only. Each `down()` throws before DDL, including when a command targets a single file. The users migration still checks for null email and gives the existing explicit error. This protects roster, audit history, flags, and role/access columns even when every account has an email. Wrapping DDL in a transaction would leave the MySQL risk in place. An application-only environment guard or a check only in the newest migration would leave other invocation paths open.
- **Regression.** The disposable MySQL CI suite exercises a three-step rollback and each targeted file with the real Artisan command. It checks rejected SQL, the user schema, table list, migration history, and synthetic owner, roster, audit, and flag rows. It also checks the targeted users migration when no account has null email. The original candidate failed the new regression before the fix. After the fix, the disposable MySQL 8.4.13 run passed 38 Phase 1B tests (378 assertions) and both engine tests (39 assertions).

## Database and release preparation

- Record the actual hosting engine, version, collation, PHP version, and support for separate database accounts. The MySQL 8.4 CI lane checks fresh migrations, legacy upgrades, and contended writes using a disposable `lx_ci` database. Repeat the upgrade, capacity, UID, import/manual-edit, and no-DDL rollback rejection scenarios on a disposable, scrubbed copy using the host's exact engine and settings.
- Take a database and private-storage backup. Restore both in staging and verify the assets and the audit records, including actor snapshots and account deletion. Rehearse restoring an application/asset bundle together. Retain the current app key across compatible releases so existing encrypted credentials remain readable.
- Use a migration account for DDL. Give the runtime account explicit table grants. For `activity_logs`, grant only SELECT and INSERT. Ensure broader schema or global grants do not grant UPDATE, DELETE, ALTER, DROP, or TRIGGER on that table. Verify runtime writes to operational tables, audit insertion and reads, denied direct audit mutations, and the FK's database-managed actor nulling. Do not grant around a failed check. Record a host limitation for the owner's release decision.
- Build from the lockfiles. Review `composer audit --locked` and `npm audit --package-lock-only`. Serve only the production `public/` directory. Verify HTTPS, secure session cookies, `APP_DEBUG=false`, stable app key, PHP ZIP/DOM/GD WebP, mail delivery, queues, health checks, private disk access, and non-serving of `.env`.
- Keep old portrait paths blocked at the origin and cache edge. Remove stale files in any reused document roots and purge edge caches. For each owner-approved consented mapping, upload the source through the existing roster or staff editor to get a private WebP. Leave unresolved mappings on the fallback and hold originals in an owner-approved private archive. Validate withdrawals from a new anonymous session against both the origin and the edge.

## Privileged authentication rollout

- Start with `LX_ENFORCE_PRIVILEGED_AUTHENTICATION=false`. Have each manager and the reserved owner complete TOTP enrollment and store recovery codes securely. Verify any configured email using profile settings. Username-only accounts may keep email blank.
- Rehearse the owner signing in with password and TOTP, then separately with a recovery code, on staging. After enrollment or a password change, sign out and authenticate again to establish a fresh verified session. Passkey sign-ins can use ordinary member flows. Privileged work requires a Fortify second-factor challenge in the current session.
- Enable enforcement in staging and rebuild the configuration cache. Verify direct privileged URLs, View As, and pre-rollout sessions. Enable on production only after independent security review and owner sign-off. If recovery fails, restrict privileged access during incident response and use the rehearsed owner recovery process.

## Independent acceptance and rollback

- Record CI status and independent frontend, database, security, privacy, and QA review. In staging, exercise each role, direct URL denials, recovery, View As and exit, revocation in a second tab, roster CRUD and XLSX import, consent withdrawal, and log scope. Check mobile layout and reduced motion. Sanitize screenshots and traces.
- Confirm required check names, main-branch rules and reviewer ownership in GitHub. Record exceptions with a named owner and expiry before production approval.
- After release check auth denials, mail and queue processing, app errors, roster consent, and audit writes. Use the recovery procedure below on failure.

## Recovery procedure

1. Record the release commit, migration state, and incident time. Keep retired portrait URLs blocked at the origin and edge. Capture the current database and private storage before fixing or restoring, so writes after the last backup can be reconciled.
2. Prefer a forward migration or compatible application and asset bundle. Rehearse on a copy at the affected migration state. Verify schema, accounts without email, audit append and snapshots, roster, photo consent, and session behavior before rollout.
3. If schema or data recovery requires restore, pause writes and workers. With owner approval, restore the verified database and matching private storage into separate destinations, using the same application key and a compatible bundle. Check migration records, row counts and representative audit snapshots, user roles and nullable emails, and the referenced private WebP bytes before switching traffic. Agree how to reconcile writes after the restore point.
4. Resume traffic only after health, login and recovery, audit writes, consent withdrawal, retired URLs, mail, and queues pass. Record the recovery point and result. The LX rollback commands are intentionally blocked, so use the rehearsal procedure even when a deployment failure appears reversible.

## Target-host staging guide

- Record the exact commit, isolated staging hostname and database, PHP version and ZIP/DOM/GD WebP support, engine/version and collation, and separate migration/runtime accounts. Verify `public/` document root, HTTPS and secure cookies, debug off, protected private storage, mail, and queues. Keep production credentials and member data out of the exercise.
- Rehearse on a disposable database with the target's settings. Record migration status before and after the upgrade. Run the documented fixture tests and verify rollback rejection leaves schema, data, and the migration ledger unchanged. Verify audit SELECT/INSERT and denied UPDATE/DELETE/DDL under the actual runtime identity.
- Restore the database and storage backup into a separate destination and collect checksum and data-comparison evidence. Exercise authenticated role boundaries and owner recovery with approved fixtures. Validate anonymous photo consent and retired URL cache behavior from both origin and CDN. Keep MFA off on production and record any staging-only enforcement.
- Attach sanitized evidence with exact commit and environment metadata. Keep staging PENDING until all required checks pass and the independent reviewer signs the form.

## Independent reviewer sign-off form

**Reviewer:** _____ · **Role/independence:** _____ · **Date (UTC):** _____
**Reviewed commit:** _____ · **Staging hostname:** _____ · **DB engine/version/collation:** _____

| Review area | PASS / FAIL / PENDING | Evidence link or finding |
|---|---|---|
| Hosted CI checks on reviewed SHA | PENDING | |
| Target-host upgrade and rejected rollback with unchanged data | PENDING | |
| Runtime grants, audit integrity, database/private storage restore | PENDING | |
| Authenticated browser flows, owner recovery, and role boundaries | PENDING | |
| Photo consent, retired URLs, origin/CDN, and hosting configuration | PENDING | |

**Reviewer decision (GO / NO-GO):** _____ · **Open findings and owners:** _____
**Owner release approval and date (UTC):** _____

Production remains gated on target-host validation, authenticated staging QA, and owner approval.
