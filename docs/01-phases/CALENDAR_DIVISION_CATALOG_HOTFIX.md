# Calendar V1 official division catalog hotfix — Issue #44

Production observation on 9 Dec 2026: authenticated SSH read-only Laravel query returned an empty divisions table. The existing CalendarController and EventEditor intentionally permit only warfare, detonation and operation for scrims. The initial catalog was only in DatabaseSeeder; applying migrations alone did not populate it. Owner approved inserting these three canonical rows on 10 Dec 2026. Desktop Commander is offline; production mutation remains pending.

## Candidate
Forward-only migration 2026_12_10_000001_ensure_official_scrim_divisions.php. Single transaction, insert only missing canonical slugs, no updates/deletes, no fixed IDs, no broad reseed, no other tables or feature flags. Existing unique slug and foreign keys remain intact. Apply during controlled release, not on HTTP request. Regression covers migration-only install, empty catalog repair, repeat invocation, existing names/IDs/timestamps/teams, all three modes selectable/creatable with Discord off and refusal to roll back. Fixtures are test-only.

## Release gate
- Review exact diff and CI including SQLite/MySQL; this is not a deployed fix.
- Source checksum includes database migrations: use the official revision-matched frontend artifact workflow, never fake the stamp or bypass asset gate.
- Keep Git auto-deployment OFF; do not use hPanel Git checkout to overwrite public-only layout.
- Verify backup and database identity, inspect current catalog and relation integrity, then apply forward migration using established private app deployment and owner-approved controlled procedure. No fresh/reset/seed, no cron or flag activation.
- Verify all three rows and authenticated management editor, create only an authorized actual schedule or isolated QA fixture, confirm member access and team relationships. Existing app code can use the rows even before the candidate releases, so owner may separately perform the approved data-only insert via hPanel after confirming backup/schema and checking current rows; migration will later be idempotent.
- No production access or writes in this GitHub-only session. Main remains unchanged until release gates pass. Scrim V2 integration is separate.
