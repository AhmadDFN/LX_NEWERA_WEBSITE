# Hostinger development deployment

**Current handoff (2026-12-06):** [deployment and owner acceptance status](HANDOFF_2026-12-06.md). PHP CLI 8.3 is available at /opt/alt/php83/usr/bin/php. Node was unavailable in the hPanel terminal. PR #10 deploys revision-matched public/lx-build via Git; see [build procedure](PHASE_1B_4_OFFICIAL_DATA.md#deployment-frontend-hostinger-melalui-git). Owner login and password change were reported successful; remaining security and restore gates are unchanged.

The temporary Hostinger test site uses the main branch and a fixed public_html document root. The repository-root .htaccess provides an Apache-compatible shared-host routing fallback to public/. This is not physical document-root isolation and is not production approval.

Before serving real member data, verify that the host serves only public/ (or deploy application files outside public_html), complete the Phase 1B.3 release checklist and obtain independent sign-off.

After each test deployment, check the deployed commit and HTTP status only (discard response bodies). Expect 200 for /, /roster, /login, /favicon.ico and actual compiled assets. Expect 403/404 for /.env, /.git/config, /composer.json, /app/Models/User.php, /vendor/autoload.php, /storage/logs/laravel.log, /public/.env and /public/storage/; expect 404/410 for retired portrait paths including both URL prefixes. Any unexpected success on a private URL is a stop condition. Verify against origin and any CDN. Use synthetic data only. Confirm debug is disabled and preserve the existing APP_KEY, database and private storage.

The initial manually created root .htaccess may be untracked on the host; if a deployment reports a file conflict, inspect the deploy log and back up the existing file outside public_html before resolving it. Do not force-reset, remove the live protection or run destructive migrations. Verify the actual deployed file after each update.

## Missing database-backed session table

If Laravel reports that the configured `sessions` table does not exist, do not edit the existing base migration or change `SESSION_DRIVER` as a workaround. The base migration already creates this table; its absence indicates database schema drift. On the Hostinger development/testing site only, after deploying the forward repair migration and taking a database backup, run this targeted migration from the Laravel application root:

```bash
/opt/alt/php83/usr/bin/php artisan migrate --path=database/migrations/2026_12_08_000001_repair_missing_sessions_table.php --force
```

The repair migration creates the standard Laravel session schema only when the table is absent and leaves an existing table untouched. Its rollback is intentionally blocked. Do not run `migrate:fresh`, a rollback, or a full database restore to address this error. This procedure does not approve a production release; follow the Phase 1B.3 checklist and obtain the required owner approval before any production change.

## Persistent private files — avatar-loss incident, 2026-12-06

Host terminal evidence: 11 profiles, 11 published, 11 registered avatar paths, zero corresponding files found on the local disk, correct APP_URL. In-place deployment or release switching is suspected; exact deletion mechanism has not been verified. The verified originals were previously copied outside the checkout. Do not reimport profiles: the official import intentionally keeps existing official keys.

Merged fix (PR #13, e194e46): set LX_PRIVATE_STORAGE_PATH in the host environment to an absolute, owner-only directory outside the checkout and web document root, e.g. a dedicated directory under the account home. Create it with mode 0700, preserve any existing private data before switching, clear configuration cache and verify the configured root and web process read/write access. Never point it at public_html, public storage, or a release directory. Preserve the value across deployments; verify physical document-root isolation and backup/restore before real-data release.

The recovery command `php artisan lx:restore-official-avatars --portraits=/private/source` defaults to dry run; use `--apply` only after reviewing the plan and confirming backup/permissions. It restores only missing original imported avatars whose current path matches the import audit and original manifest checksum; changed or ambiguous avatars require manual review. It does not change profile data or consent. Do not bulk reset avatar_path, enable publication, or run destructive migrations. After recovery verify file counts, consent-aware HTTP responses, and persistence after a subsequent deploy. CI on e194e46 passed 6/6 and host HEAD was verified. Owner terminal screenshot at 23:03 WIB confirmed dry run eligible 11, manual review 0; at 23:04 WIB confirmed 11 registered paths, 11 existing files and the external lx-private root. Owner subsequently reported the docs-only redeploy test on c63e64c was safe. This is owner acceptance, not independently captured post-deploy HTTP or filesystem evidence. Backup/restore, physical document-root isolation and production acceptance remain pending. Recovery is per-file and retryable; additional partial-failure/concurrency coverage remains desirable. Do not treat the file count as production acceptance.

### Post-redeploy acceptance

Confirm the new deployed HEAD, unchanged APP_KEY and database (do not print credentials), the same external local disk root and 11 existing avatar files. Test consented avatar HTTP responses for 200 and image/webp; test withdrawn consent and retired/private URLs remain denied. Check the deployment log and ensure the environment setting persists without manual edits. Record evidence before marking persistence complete. The official domain target is luxuryelite.web.id; migration requires separate release approval.
