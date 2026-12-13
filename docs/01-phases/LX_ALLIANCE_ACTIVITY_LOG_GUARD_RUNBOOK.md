# LX Alliance Activity Log Guard Runbook

Historical procedure for the trigger candidate. The Business Web Hosting outbox candidate uses the [audit archive procedure](LX_ALLIANCE_AUDIT_OUTBOX_RUNBOOK.md).

This procedure is for an explicitly approved recovery or deployment window. It is not authorization to operate on production. The current release remains blocked until the owner separately approves the production change.

## Restore and guard order

1. Restore the verified LX database backup while application traffic is closed. Never restore over a live production database.
2. Confirm the Laravel environment points at the intended database and verify its identity before running any command.
3. Temporarily grant the deployment operator the Structure privileges needed to create triggers, including `CREATE`, `TRIGGER`, and any provider-required related privilege. Do not grant runtime DDL privileges as a permanent workaround.
4. From the exact reviewed application release, run:

   ```sh
   php artisan lx:install-activity-log-guards
   ```

   The command creates only missing named triggers. If a trigger with an expected name has an unexpected definition or required privileges are absent, it exits nonzero and does not replace that trigger. Keep traffic closed and investigate.

5. Verify both `activity_logs_reject_update` and `activity_logs_reject_delete` are `BEFORE` triggers on `activity_logs`, and review their definitions against `App\\Support\\ActivityLogDatabaseGuard`. Do not proceed if either is missing or mismatched.
6. Restore the runtime account to the separately reviewed least-privilege configuration in hPanel. Revoke runtime `CREATE`, `ALTER`, `DROP`, and `TRIGGER` privileges. Do not assume hPanel accepted a restriction until effective grants and a negative DDL check confirm it.
7. With the runtime identity, verify an append succeeds and `UPDATE` and `DELETE` fail. Also confirm `TRUNCATE` and trigger/table DDL are denied. Use an approved synthetic row or a controlled release check that cannot touch real audit records.
8. Recheck the application database identity, migration ledger, deployed revision, headers, and smoke checks. Reopen traffic only after the release owner approves and every gate passes.

## Failure and rollback

- On any error, keep traffic closed; do not drop or replace a trigger to make the installer pass.
- These guards are forward-only. The migration cannot roll them back. Correct a mismatch with a reviewed forward repair or restore a verified backup into an isolated target.
- Never run a restore, migration, or guard installation against the live database during rehearsal.
- Hostinger SQL import may omit trigger definitions, so trigger verification and installation are mandatory after restore. Confirm the provider's current import behavior before a real recovery window.
