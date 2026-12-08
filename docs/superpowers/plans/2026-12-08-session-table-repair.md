# Missing sessions Table Repair Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Restore requests on the Hostinger testing site when Laravel's configured `sessions` table is missing, without modifying existing session data or other tables.

**Architecture:** Add one forward-only Laravel migration that checks for the `sessions` table and creates the standard Laravel schema only when absent. Add a focused Pest feature test that invokes the migration directly against the test SQLite database and covers creation, preservation, and rollback rejection.

**Tech Stack:** Laravel 13, PHP 8.3+, Pest 4, SQLite test database.

**Spec:** `docs/superpowers/specs/2026-12-08-session-table-repair-design.md`

## Global Constraints

- The referenced Hostinger website is development/testing, not the official production target.
- The new migration must create the standard `sessions` table only when it is missing.
- The migration must refuse rollback before performing DDL.
- Do not copy the full host tree, inspect or transfer `.env`, storage, database contents, or member data, and do not change a live database or deploy in this implementation.
- Production release remains gated by the Phase 1B.3 checklist and owner approval.

## Review Focus

- Missing `sessions` table — migration creates all Laravel-compatible columns; test asserts the schema.
- Existing `sessions` table with a valid row — migration leaves the row and schema intact; test asserts preservation.
- Rollback attempt — migration throws before DDL; test asserts the table and row remain.
- Fresh install where the initial migration already created `sessions` — repair migration is a no-op; covered by the existing-table test.
- Session table name remains the configured default `sessions` — exact name is fixed by the migration and schema assertions.

---

### Task 1: Add guarded session-table repair migration

**Files:**
- Create: `database/migrations/2026_12_08_000001_repair_missing_sessions_table.php`
- Test: `tests/Feature/SessionTableRepairMigrationTest.php`
- Modify: `docs/01-phases/HOSTINGER_TEST_DEPLOYMENT.md`

**Interfaces:**
- Consumes: Laravel `Schema` facade and `Blueprint`; default database connection from the test configuration.
- Produces: An `up()` method that creates `sessions` only when `Schema::hasTable('sessions')` is false; a `down()` method that throws `LogicException` with `Session table repair is forward-only. Use a forward fix or restore a verified backup.`

- [x] **Step 1: Write the failing migration tests**

Add three Pest tests to `tests/Feature/SessionTableRepairMigrationTest.php`:

1. `it('creates the missing sessions table')` — call the migration's `up()` with no table present; assert the table exists and its columns are `id`, `user_id`, `ip_address`, `user_agent`, `payload`, and `last_activity`.
2. `it('preserves an existing sessions table and row')` — create the Laravel-compatible table, insert a row with a known ID and payload, call `up()`, and assert the row remains unchanged.
3. `it('rejects rollback without dropping the sessions table')` — create the table, insert a row, call `down()`, assert the exact `LogicException` message, then assert the table and row remain.

Load the anonymous migration from the exact migration path with `require database_path(...)` inside each test.

- [x] **Step 2: Run the focused tests and verify they fail**

Run: `php artisan test --compact tests/Feature/SessionTableRepairMigrationTest.php`
Expected: FAIL because the migration file does not exist.

- [x] **Step 3: Implement the migration**

Create `database/migrations/2026_12_08_000001_repair_missing_sessions_table.php`. In `up()`, return immediately when `sessions` exists; otherwise create the six columns using the same definitions as `0001_01_01_000000_create_users_table.php`. In `down()`, throw the exact `LogicException` specified in Interfaces before any schema operation.

- [x] **Step 4: Run the focused tests**

Run: `php artisan test --compact tests/Feature/SessionTableRepairMigrationTest.php`
Expected: PASS for creation, existing-row preservation, and rollback rejection.

- [x] **Step 5: Review the diff and run relevant PHP formatting**

Run: `vendor/bin/pint --dirty --format agent`
Expected: No formatting changes required after Pint completes.

- [x] **Step 6: Document the Hostinger testing-site repair procedure**

Update `docs/01-phases/HOSTINGER_TEST_DEPLOYMENT.md` with the exact targeted `migrate --path=database/migrations/2026_12_08_000001_repair_missing_sessions_table.php --force` command, to be used only after deploying the repair migration and taking a database backup. State that it creates the table only when absent, does not justify a full reset/rollback, and does not approve production release.
