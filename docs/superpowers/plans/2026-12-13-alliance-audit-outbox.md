# LX Alliance Audit Outbox Implementation Plan

> **For agentic workers:** Use superpowers:executing-plans to implement this plan task by task after owner approval. Steps use checkboxes for tracking.

**Goal:** Ship the LX Alliance release on Hostinger Business with an independently protected archive for delivered audit events.

**Architecture:** Keep the primary audit table and write an outbox entry in the same local transaction. A bounded publisher sends events to a separate MariaDB database with an insert-only writer and read access for duplicate verification.

**Tech Stack:** Laravel 13, MariaDB 12.3.4, Pest, Hostinger hPanel and cron.

**Spec:** `docs/01-phases/LX_ALLIANCE_AUDIT_OUTBOX_DESIGN.md` and `docs/00-core/DOMAIN_RULES.md`.

## Global constraints

- Protect delivered archive rows. Pending rows remain on the writable primary database. Preserve the current admin audit reads and the transaction boundary for business mutations.
- No dependencies, Alliance UI, or Scrim V2 expansion. No production data or credential use in tests. Keep PR #50 Draft during implementation.
- Preserve original candidate SHA and evidence. Recheck head, build artifact integrity and CI for the new candidate.

## Task 1: Validate the hosting path in parallel

- [ ] In a separately approved disposable Hostinger database, provision the archive table and use hPanel to restrict the database user to `SELECT` and `INSERT`. Reconnect and check effective grants. Use synthetic rows to verify permitted inserts and reads and denied update, delete, alter, drop and truncate.
- [ ] Run a harmless dedicated cron probe at an interval the plan supports. Record actual execution timestamps and the slowest observed interval. Remove the probe after recording evidence. Keep existing Discord and iZuna scheduling out of the test.
- [ ] Stop release preparation for this design if grants or cron cannot be verified. Local development can proceed while these checks are prepared.

## Task 2: Make audit capture atomic

**Files:** `app/Services/ActivityLogger.php`, new migration `database/migrations/2026_12_13_000002_create_activity_log_outbox.php`, `tests/Feature/ActivityLogOutboxTest.php`, and any confirmed transaction boundaries at audited mutation call sites.

- [ ] Add tests for business transaction rollback, direct audit calls and outbox insertion failure. Assert the visible audit row and outbox entry commit together, including when outbox insertion fails. Assert the snapshot follows existing redaction rules.
- [ ] Add `activity_log_outbox` with a unique event ID, unique primary audit-row ID, versioned immutable payload, digest, timestamps and delivery state. Have `ActivityLogger::recordFor()` write both rows on the primary connection in one transaction. Keep actor IDs and snapshots compatible with existing readers.
- [ ] Review callers of `ActivityLogger` for database writes followed by audit outside a transaction. Wrap any confirmed paths that must commit atomically. Add focused tests for altered callers.
- [ ] Confirm no shared release environment ran the pending trigger migration from `d8e0dbf` before removing it from the new release candidate. Remove its installer, command and dedicated tests as superseded by this design. Rebuild disposable databases created for the trigger rehearsal from the verified baseline. If any shared environment already ran it, stop and design a forward migration for that environment.
- [ ] Run `php artisan test tests/Feature/ActivityLogOutboxTest.php` on isolated storage, then Pint for the touched PHP files. Commit the reviewed capture change separately.

## Task 3: Publish and reconcile

**Files:** `config/database.php`, `.env.example`, `app/Services/ActivityLogArchivePublisher.php`, `app/Console/Commands/PublishActivityLogOutbox.php`, `tests/Feature/ActivityLogArchivePublisherTest.php` and an operator procedure under `docs/01-phases/`.

- [ ] Add tests for success, archive outage before insert, interruption after insert and before acknowledgment, concurrent attempts, and duplicate IDs with identical or differing digests. A differing digest must produce a failure and preserve the pending row. Test incomplete archive configuration and accidental same-schema destinations.
- [ ] Add an explicit `audit_archive` connection with archive-specific environment variables and no fallback to the primary connection. Provision the archive table through an operator step before applying restricted grants. Give the table a unique event ID and digest field. Validate that the publisher is connected to the configured archive database and that the primary and archive connection identities differ.
- [ ] Implement `ActivityLogArchivePublisher::publish(int $limit): array` and `lx:audit-outbox:publish`. Insert first, acknowledge locally after success, and verify matching digests when a retry encounters a duplicate event. Bound each invocation and report delivered, retried, conflicted, pending and oldest pending age without payloads. Document overlap prevention for the dedicated cron entry.
- [ ] Define a deterministic historical backfill using the existing audit row IDs, a declared snapshot boundary and reconciliation of IDs and digests. Keep retries idempotent and document how to verify archive completeness. Record privacy and retention rules agreed with the owner.
- [ ] Run targeted MariaDB tests with two isolated databases, PHP formatting, and the repository's normal CI checks. Commit after review.

## Task 4: Release review

- [ ] Rehearse primary and archive recovery, replay pending items, and check that all acknowledged event IDs exist in the archive. Verify historic backfill and prove the archive account cannot delete archived rows. Keep any production backup local and encrypted.
- [ ] Verify the supported Hostinger cron and grants, applicable security headers and TikTok framing, and exact release and rollback paths. Use a fresh verified LX-only backup if the earlier snapshot is too old for the release window.
- [ ] Refresh the official frontend release marker from the revision-matched artifact if required by the verifier. Wait for all checks on the exact PR head. Present release SHA, archive profile, observed delivery interval, and rollback evidence. Keep the campaign publication as a separate authorized action after smoke checks.
