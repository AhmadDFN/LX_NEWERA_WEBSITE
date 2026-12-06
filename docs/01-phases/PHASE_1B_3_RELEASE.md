# Phase 1B.3 release checklist

**Staging validation: PENDING.** Target-host checks and independent staging sign-off are outstanding.

The canonical [domain rules](../00-core/DOMAIN_RULES.md) govern the existing Laravel, Inertia, and Svelte implementation. Phase 2 stays locked. The historical 1B plan's Laravel Excel proposal was superseded by the bounded native workbook parser. The current CI commands are `composer lint:check`, `npm run lint:check`, `npm run format:check`, `php artisan wayfinder:generate --with-form --skip-database`, `npm run types:check`, `npm run build`, and `php vendor/bin/pest`.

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

## Database and release preparation

- Record the actual hosting engine, version, collation, PHP version, and support for separate database accounts. The MySQL 8.4 CI lane checks fresh migrations, legacy upgrades, and contended writes using a disposable `lx_ci` database. Repeat the upgrade and capacity, UID, import/manual-edit, and rollback scenarios on a scrubbed copy using the host's exact engine and settings.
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
- After release check auth denials, mail and queue processing, app errors, roster consent, and audit writes. Deploy a compatible forward fix when possible. If schema recovery requires a restore, stop writes and restore the verified backup with owner approval. Keep retired portrait URLs blocked through rollback and preserve audit history.

Production remains gated on target-host validation, authenticated staging QA, and owner approval.
