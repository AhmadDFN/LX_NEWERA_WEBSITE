# Fonnte WhatsApp Agenda Integration — Design

## Intent
Send the existing scrim agenda text to the configured Luxury Elite WhatsApp group through Fonnte. Let Superadmin maintain the group ID and API token without putting secrets in `.env` or the browser.

## Goals
- Store Fonnte target and enabled state in the database; encrypt the API token using Laravel `Crypt` and the current `APP_KEY`.
- Allow Superadmin to update target and token in the existing system-governance area. Never return a stored token to the browser; blank token input keeps the current value.
- Send the existing WhatsApp-format agenda when a scrim is explicitly published, using `POST https://api.fonnte.com/send`, raw `Authorization` token, `target`, and `message`.
- Keep sending disabled until an administrator enables it. Do not send on ordinary edits or calendar reads.
- Test with HTTP fakes and never send a real WhatsApp message as part of automated tests.

## Non-goals
- No production deploy, live Fonnte credential handling, or real WhatsApp test without separate approval.
- No change to Discord behavior, retries, automatic reminders, or non-scrim agenda.

## Approaches
1. **Superadmin DB settings + explicit per-scrim publish action (chosen).** Fits existing `/superadmin/system` management and calendar publication model; token stays server-side, and a human action prevents accidental messages.
2. Store token and group in `.env`. Rejected because the owner wants editable dashboard settings and this requires an out-of-band deploy to change targets.
3. Automatically message on every event save. Rejected because routine edits could spam the group and there is no explicit publication intent.

## Design
- Normalize the migration to one unique index and create the canonical default group row; do not seed or overwrite a secret.
- Replace heuristic/decrypt-and-save behavior with strict `Crypt::encryptString` on writes and decrypt-only-in-memory reads. Fail closed when ciphertext cannot be decrypted.
- Add a narrow Superadmin form in the existing system page to set enabled, group ID, and optional new API token. Show only whether a token exists.
- Add a Fonnte sender service and a scrim publish endpoint. Reuse the project's canonical WhatsApp agenda formatter if one exists; otherwise extract it and test exact output. Mark duplicate publishes safely so retries do not send duplicates.
- Accept provider queue acknowledgement as queued, not delivered. Surface only sanitized status; never log tokens or full provider responses.

## Constraints and deployment gates
- Feature tests use isolated SQLite memory and `Http::fake`; no test sends externally.
- Deployment is not part of this change. Before production, require a real Superadmin to set token/group and enable Fonnte, confirm the group is correct, then separately authorize one real test send. Preserve the production deployment approval gate.
- Encrypted configuration requires the same Laravel `APP_KEY` for database restores.

## Implementation calls left to the builder
Use existing Laravel 13, Inertia/Svelte, middleware, feature test conventions and project design tokens. Run isolated migration tests, full relevant Pest, Pint, frontend type/lint/format/build checks, and update project docs before reporting readiness.
