# Missing sessions table repair

## Intent

Restore Laravel requests on the Hostinger development/testing site after the live database reports that the configured `sessions` table is missing. The checked-in and deployed initial migration already create that table, so the likely defect is schema drift rather than missing application source.

## Goals and non-goals

- Add a forward-only migration that creates the Laravel-compatible `sessions` table only when absent.
- Preserve any existing table and its session rows.
- Add focused coverage for both missing and existing-table cases.
- Do not copy the full host tree, inspect or transfer `.env`, storage, database contents, or member data, and do not change a live database or deploy in this implementation.
- Production release remains gated by the Phase 1B.3 checklist and owner approval.

## Approaches

- **Run the existing migrator:** smallest operational action, but it will not recreate `sessions` if the initial migration is already recorded as complete; the remote migration file is already present.
- **Copy the complete deployed source:** unnecessary for this error because the deployed session configuration and initial migration match the repository; it risks replacing newer local files and includes sensitive/runtime areas that must not be copied.
- **Add an idempotent forward migration (chosen):** a new migration checks for `sessions` and creates the standard schema only when missing. This repairs a database whose migration ledger is ahead of its schema without touching other tables or existing session data.

## Constraints and implementation decisions

The referenced Hostinger website is documented as development/testing, not the official production target. Use the existing Laravel schema-builder conventions and preserve the project’s forward-only migration safety: the new migration must refuse rollback before performing DDL. For a fresh database, the initial migration creates `sessions` and the repair migration becomes a no-op.

## Acceptance

Focused tests prove the migration creates the expected table when missing, leaves an existing table and row intact, and rejects rollback without dropping anything. Host-side migration/deployment and production release are outside this change.
