# LX audit archive operator procedure

## Provision and verify

Use separate databases in hPanel for the primary LX application and its archive with distinct accounts. Rehearse this on the current hosting plan with synthetic data first. Provision the archive table with temporary DDL access to the archive schema:

```sql
CREATE TABLE activity_log_archive (
    event_id VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    payload LONGTEXT NOT NULL,
    payload_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    received_at TIMESTAMP NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Set archive-account privileges to `SELECT` and `INSERT`. Reconnect, inspect effective grants and use synthetic records to verify successful insertion and reading, and denial of update, delete, alter, drop and truncate. Store `LX_AUDIT_DB_*` values privately in the deployment environment. Verify the default connection still targets the primary LX database.

Configure a dedicated non-overlapping cron job for `php artisan lx:audit-outbox:publish --limit=100`. Use the verified CLI PHP binary and release directory. For example, where available, wrap the invocation in `flock -n` with a lock file in private persistent storage shared by cron invocations. Capture sanitized output in private logs and verify the job actually runs at the supported interval. Keep error output, backlog age, and a stale delivery timestamp visible to operators. A crash before acknowledging delivery can be retried.

## Backfill and reconcile

Record the historical maximum `activity_logs.id` after enabling transactional capture, while traffic is closed. Run `php artisan lx:audit-outbox:backfill --through=<reviewed-id> --limit=100` repeatedly until remaining reaches zero. Keep the same bound across retries. Run the publisher until pending reaches zero. Compare primary audit IDs with outbox IDs through that bound, then compare archived IDs and payload digests with the outbox. Inspect conflicts before declaring coverage. The archive contains its own immutable copy of the payload taken at capture or backfill time.

For recovery, restore both databases and the trusted private application configuration into isolated targets. Keep archive account permissions narrow after any temporary DDL elevation. Reconcile delivered IDs and digests against the archive before enabling the publisher and replay pending rows. If the preserved archive is ahead of the primary snapshot, reconcile those events before reusing any ID and advance the primary `activity_logs` auto-increment past the highest preserved source ID before reopening traffic. Preserve the outbox through application rollbacks. The business transaction can commit when the outbox row is durable, and archive protection begins upon delivery.
