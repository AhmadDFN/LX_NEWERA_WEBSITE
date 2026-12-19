# LX Activity Log Trigger Guard Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Enforce append-only behavior for `activity_logs` in MariaDB while retaining the current single-database transaction boundary.

**Architecture:** Add a forward-only migration and a shared idempotent installer that creates `BEFORE UPDATE` and `BEFORE DELETE` triggers which raise SQLSTATE `45000`. Add a narrowly scoped Artisan command to reinstall missing triggers after Hostinger SQL restore imports, since Hostinger's documented SQL import format excludes trigger statements. Keep Eloquent guards and all writes on the current connection. After installing on Hostinger, hPanel must retain required Data privileges but revoke runtime Structure and Advanced privileges; this plan does not make those production changes.

**Tech Stack:** Laravel 13, PHP 8.3+, MariaDB 12.3.4 production/portable rehearsal, Pest, Artisan.

**Spec:** [LX Alliance activity log trigger design](docs/01-phases/LX_ALLIANCE_ACTIVITY_LOG_TRIGGER_DESIGN.md); [Domain rules](docs/00-core/DOMAIN_RULES.md); [Stack and design](docs/00-core/STACK_AND_DESIGN.md).

## Global Constraints

- `activity_logs` is append-only and mutations must be audited in the same transaction.
- LX foundation migrations are forward-only; rollback must fail before DDL.
- Do not change production DB grants, run production migrations, transfer production data, deploy, merge, or publish a campaign as part of this implementation.
- Do not add dependencies or change Scrim V2.
- Preserve SQLite development/test compatibility; MariaDB guards must not break non-MySQL test runs.
- Hostinger hPanel has database-level, not table-level, privilege controls; host permission changes require a separate release action.
- Hostinger's documented SQL import path excludes trigger statements; recovery must explicitly reinstall and verify guards before reopening the application.
- Keep PR #50 Draft and the approved candidate SHA frozen until the owner reviews a new implementation head.

## Review Focus

- A partial install with only one of the two triggers present must safely install the missing trigger without dropping the existing guard.
- Existing trigger names with unexpected definitions must fail closed rather than silently replace a live guard; pin this with an integration test that restores the expected trigger definition in `finally`.
- `UPDATE`, `DELETE`, `REPLACE`, and `INSERT ... ON DUPLICATE KEY UPDATE` must not alter or remove existing audit rows.
- `TRUNCATE`, table DDL, and trigger DDL must be denied after runtime DDL/`TRIGGER` privileges are removed.
- A SQLite migration run must remain unaffected, while the MariaDB restore installer must recreate omitted triggers before traffic is enabled.

---

### Task 1: Shared idempotent trigger installer and forward-only migration

**Files:**
- Create: `app/Support/ActivityLogDatabaseGuard.php`
- Create: `database/migrations/2026_12_13_000001_enforce_activity_logs_append_only.php`
- Test: `tests/Feature/ActivityLogDatabaseGuardTest.php`

**Interfaces:**
- Produces `App\Support\ActivityLogDatabaseGuard::install(): void`.
- The installer skips SQLite, inspects `information_schema.TRIGGERS`, creates either missing named trigger, and throws if an existing trigger with the expected name has a different event or body. It never drops/replaces an existing trigger.
- Migration `up()` calls the installer; `down()` throws a forward-only `LogicException` before DDL.

- [x] **Step 1: Write the failing MariaDB-focused feature tests** named `creates_and_keeps_both_append_only_triggers_through_repeat_installation`, `recreates_only_a_missing_trigger_after_restore`, `fails_closed_when_a_named_trigger_definition_is_unexpected`, `allows_audit_inserts_but_rejects_update_delete_replace_and_duplicate_key_updates`, and `rejects_activity_log_guard_migration_rollback_before_ddl`. Add `skips_database_trigger_installation_on_sqlite` for the non-MySQL path.
- [x] **Step 2: Run `php artisan test tests/Feature/ActivityLogDatabaseGuardTest.php --compact`** with DB env pointed at the disposable portable MariaDB 12.3.4 database `lx_ci`, and confirm the new behavior assertions fail before implementation. Never point tests at XAMPP or production.
- [x] **Step 3: Implement the installer** with explicit expected trigger names and SQLSTATE `45000`; compare existing metadata and fail closed on mismatches, including mismatches where a trigger name is attached to a different table.
- [x] **Step 4: Add the forward-only migration** and verify SQLite runs skip trigger-specific DDL without changing its schema behavior.
- [x] **Step 5: Run the targeted test on isolated MariaDB**; verify both triggers are installed, a second installation is a no-op, a partial installation is repaired without dropping the existing trigger, and a mismatched trigger fails closed.
- [x] **Step 6: Run the migration rollback protection test** and verify the new migration throws before any DDL.

### Task 2: Restore installer command and operator procedure

**Files:**
- Create: `app/Console/Commands/InstallActivityLogGuards.php`
- Create: `docs/01-phases/LX_ALLIANCE_ACTIVITY_LOG_GUARD_RUNBOOK.md`
- Test: `tests/Feature/ActivityLogDatabaseGuardTest.php`

**Interfaces:**
- Command: `lx:install-activity-log-guards`; delegates to `ActivityLogDatabaseGuard::install()` and returns nonzero on missing privileges or mismatched existing triggers.
- Runbook states the sequence: restore database; do not reopen traffic; temporarily enable required DDL/`TRIGGER` rights; run command; verify both trigger names/events; return hPanel runtime permissions to the reviewed restricted set; verify denied UPDATE/DELETE and allowed INSERT; only then reopen traffic.

- [x] **Step 1: Add command assertions to `recreates_only_a_missing_trigger_after_restore`** proving `php artisan lx:install-activity-log-guards` restores a missing trigger idempotently and returns failure on a definition mismatch without dropping an existing guard.
- [x] **Step 2: Run the focused command test** against the isolated MariaDB database.
- [x] **Step 3: Implement the command** using the shared installer, with no production connection defaults or credentials in the command.
- [x] **Step 4: Rehearse the documented restore case synthetically** by removing guards from the disposable DB as an administrator, running the command, then checking guards and restricted-user behavior. The local MariaDB rehearsal used the synthetic DB only; prior isolated privilege rehearsal evidence is recorded in the approved design/checkpoint.
- [x] **Step 5: Run only the affected Pest tests and Pint**; record the existing Performance Schema concurrency test limitation separately rather than hiding it.

### Task 3: Candidate review and bounded release preparation

**Files:**
- Modify: `docs/01-phases/LX_ALLIANCE_ACTIVITY_LOG_TRIGGER_DESIGN.md`
- Modify: `docs/01-phases/LX_ALLIANCE_ACTIVITY_LOG_GUARD_RUNBOOK.md`
- No production files or settings.

- [ ] **Step 1: Review the diff** against the approved design, forward-only migration rule, atomic transaction requirement, and Hostinger restore limitation.
- [ ] **Step 2: Run the relevant Pest tests and formatting check**, then push the implementation to `feat/lx-alliance-launch` and keep Draft PR #50 open for review.
- [ ] **Step 3: Verify exact-head GitHub checks** for the changed code before reporting implementation readiness.
- [ ] **Step 4: Report exact SHA, test evidence, hPanel permissions that still require owner action, and remaining production blockers.** Stop before hPanel permission changes, production migrations, deployment, or campaign publication.

## Out of scope for this plan

- Obtaining/downloading/restoring a production backup or changing any storage encryption.
- Applying hPanel privilege changes, running either pending production migration, merging, deploying, changing headers, or publishing the Alliance campaign.
- Repeating approved Stage 1–3 or broad release QA.
