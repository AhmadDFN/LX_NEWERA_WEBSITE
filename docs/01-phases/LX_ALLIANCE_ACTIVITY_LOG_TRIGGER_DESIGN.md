# LX Activity Log Database Guard Design

**Status:** Owner-approved for implementation on 2026-12-13
**Scope:** Close the production `activity_logs` append-only enforcement gap on Hostinger Business Web Hosting.

## Goal

Keep `activity_logs` in the application database and enforce append-only behavior inside MariaDB without relying only on Eloquent model hooks or unavailable table-level grants.

## Design

- Add forward-only MariaDB triggers on `activity_logs`: `BEFORE UPDATE` and `BEFORE DELETE` raise `SIGNAL SQLSTATE '45000'`.
- Install the triggers through an idempotent application migration while the migration/runtime database account has the needed DDL and `TRIGGER` privileges.
- After the migration succeeds, use hPanel's individual privilege controls to remove runtime `CREATE`, `ALTER`, `DROP`, and `TRIGGER` privileges (and other unnecessary Structure/Advanced privileges). Retain the Data privileges required by the application. The triggers protect audit rows while the same database connection and transaction are preserved.
- Keep the existing Eloquent immutability guards as defense in depth.
- Provide an explicit post-restore reinstallation path. Hostinger's documented SQL import flow excludes trigger statements, so an imported database must be checked and guarded again before the application is reopened. The reinstallation path must run with temporary DDL/`TRIGGER` privileges and hPanel must be returned to the restricted runtime profile afterward.

## Verification

- Use synthetic MariaDB only to verify append/read work, UPDATE/DELETE/REPLACE/upsert are rejected, and TRUNCATE/ALTER/DROP/trigger changes are denied after privileges are reduced.
- Verify triggers remain present and active after revoking DDL/`TRIGGER` rights.
- Verify migration is safe to rerun after partial trigger creation and remains compatible with SQLite test runs and the project's MySQL CI.
- Rehearse restore behavior with triggers omitted from the imported dump, then reinstall them before enabling application traffic.

## Constraints and risks

- Hostinger's hPanel does not support per-table grants or cross-database grants for one runtime identity; this design stays within the existing schema.
- hPanel privilege changes affect the whole application database. Normal application DML remains enabled, but later schema migrations require temporary DDL privilege elevation and re-restriction.
- The Hostinger import guide says SQL imports must not contain `DEFINER`, `PROCEDURE`, or `TRIGGER` statements. Trigger reinstallation after a restore is a mandatory operational step; automatic restore behavior must not be assumed.
- A hosting-account administrator or privileged provider operator can still change database structure. This protects against the restricted application runtime identity, not the hosting owner or provider.
- This design does not clear the separate secure-backup/restore, exact deployed revision, dynamic security-header, migration, or production authorization gates.

## Out of scope

- No production SQL, hPanel permission, backup, application, or campaign change in this design step.
- No changes to Scrim V2 or Alliance UI.
- No acceptance of application-only audit protection as equivalent to database enforcement.
