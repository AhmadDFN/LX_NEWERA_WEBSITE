# LX Alliance audit archive with a transactional outbox

Status: Draft for owner review. Prepared 13 December 2026 WIB.

## Decision

Keep the Business Web Hosting database and its current Laravel audit readers. Write a copy of each new audit event to a separate LX audit database using a transactional outbox. The destination will have its own database user with effective `SELECT` and `INSERT` privileges only. Verify that hPanel preserves this restriction in a disposable synthetic database before accepting the design for production.

Hostinger confirmed one database user per database on this plan. The trigger design in `LX_ALLIANCE_ACTIVITY_LOG_TRIGGER_DESIGN.md` required the trigger definer and runtime to be distinct. The local MariaDB rehearsal showed error 1142 after removing `TRIGGER` from a shared definer/runtime account, whereas a separate definer produced the intended SQLSTATE 45000. The existing trigger migration on Draft PR #50 has not run in production. A future implementation plan must explicitly replace that pending migration in the release candidate and account for any disposable database that already ran it.

## Write and delivery

1. Update `ActivityLogger::recordFor()` so the existing audit row and an immutable outbox payload are committed together on the primary connection. Its transaction must join any transaction already opened for the business change. Review callers that write audited state outside a transaction and bring affected mutations into the same boundary. Preserve the current audit payload projections and secret exclusions.
2. Store a stable unique event ID, source audit ID, schema version, timestamp and payload in the outbox. Track delivery attempts and timestamps separately from the payload. Keep the existing `activity_logs` identifiers and reads used by the admin screens and recovery commands.
3. Add a dedicated Artisan command that sends bounded batches via the audit connection. The destination has a unique event ID. An ordinary `INSERT` delivers an event. If the ID already exists, compare the stored payload digest and accept the retry only when it matches. A mismatch must surface as an error and remain pending. Acknowledge delivery locally only after the destination insert or identical duplicate is confirmed. This covers a worker crash after the destination committed but before the primary database recorded delivery.
4. Use a dedicated host cron entry for this command with overlap prevention. The initial interval proposal is one minute, subject to what the plan permits. Verify that the cron actually runs. Record backlog count, oldest pending age, last successful delivery and persistent errors. Keep failed rows available for retry and avoid logging the payload or credentials.

## Access, history and failure behavior

- The audit destination user serves only the dedicated connection. Verify effective grants after opening a new session. Prove with synthetic fixtures that `SELECT` and `INSERT` work and that `UPDATE`, `DELETE`, `ALTER`, `DROP` and `TRUNCATE` are denied. Any temporary elevation for schema creation or restore needs its own operator procedure, followed by readback of effective grants.
- If the audit destination is unavailable, the application transaction can still finish once the local audit row and outbox are durable. Backlog must be visible. A credential with write access to the primary database can still alter unpublished events; possession of the archive writer credential can permit forged inserts. The archive's protection applies to already delivered rows and does not make the hPanel owner administrative access immutable.
- Keep historical rows on the primary database for existing readers. Before claiming complete archive coverage, backfill historical rows with deterministic identifiers, reconcile counts and digests, and record the point at which all new writes entered the outbox. Review retention, backup and recovery of the second database before production. Apply the same privacy requirements to archive data and credentials.

## Acceptance before release

- On a disposable database, cover shared-transaction rollback, caller read compatibility, retry after connection failure, duplicate delivery, differing payload conflict, and backlog recovery after interruption.
- Verify the precise hPanel grant profile and cron execution with synthetic data in this hosting plan. Confirm which existing admin screens remain on primary data and document how operators verify the protected archive.
- Rehearse backup, restore and replay with both databases, then rerun the relevant release checks on the new candidate SHA. The existing LX backup and restore evidence covers the primary database layout, before this design.
- During design review, confirm that protection of delivered rows and an observable delivery delay satisfy the audit requirement. Plan implementation only after owner approval.
