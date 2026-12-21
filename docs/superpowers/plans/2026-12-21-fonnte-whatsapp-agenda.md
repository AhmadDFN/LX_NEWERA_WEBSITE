# Fonnte WhatsApp agenda — implementation plan

Approved scope: continue the existing Fonnte design through a deployable candidate. Production deploy and real messages remain separately gated.

Task ID: LX-FONNTE-01. Candidate: `feat/fonnte-whatsapp-agenda`, starting at `9607650114d6024cd603447d2ad50241fea54db5`, dedicated branch in the existing worktree. Preserve earlier Discord commits.

## 1. Settings and isolated migration regression
- Reproduce duplicate unique-index failure using the in-memory test database; remove only the redundant index.
- Replace the initial Fonnte model with strict encrypted token writes and in-memory, fail-closed reads. Never serialize stored values.
- Store enabled/group/token in DB, disabled by default, canonical default group inserted without overwriting later settings.
- Add Superadmin-only `PATCH /superadmin/fonnte`, safe props on `/superadmin/system`, blank token retains existing value, sanitized audit and secret-safe validation/session behavior.

## 2. Explicit scrim publication
- Locate existing WhatsApp formatter or create one canonical tested formatter if absent.
- Add `POST /management/calendar/{id}/whatsapp` with version validation, scrim-only/status checks and existing privileged middleware.
- Atomically claim a persistent publication before the outbound call. A duplicate/parallel request must not send again. Unknown provider outcomes stay blocked for manual review; no automatic retry.
- Provider endpoint fixed to `https://api.fonnte.com/send`, raw Authorization, form target/message, bounded timeout, no redirects/retries. Only boolean true acknowledgement means queued, never delivered.
- Persist sanitized queue/review outcome without raw provider body, token or message.

## 3. Existing Svelte UI
- System settings form: enabled, editable group, new-token password field, token-configured boolean, errors, no returned token.
- Calendar editor: explicit WhatsApp confirmation/action, version, processing, unavailable/queued/review states. Existing Discord behavior unchanged.

## 4. Verification and handoff
- TDD RED/GREEN with Http::fake and preventStrayRequests. Test RBAC, preview, token secrecy, corrupt ciphertext, migration defaults, duplicate/stale/non-scrim/invalid status and provider failures.
- Pint, format, lint, types, frontend build, full Pest. MySQL gate through candidate CI if available; report engine or Windows limits rather than claim PASS.
- Independent diff/security review, address material findings, update canonical project register and deployment runbook.
- Push named candidate paths, open PR, verify matching SHA and CI. No production writes or live send.

## Local verification checkpoint

- Pint 1.32.3 run directly from the installed PHAR passed after formatting the new migration/test files.
- Full Pest suite: 180 tests, 178 passed, 2 skipped, 1,966 assertions. Focused Fonnte suite: 6 passed, 35 assertions. HTTP calls are faked; no live send.
- Prettier, ESLint, Svelte type check (0 errors/warnings), and Vite production build passed. Build emitted existing optional fontaine and unresolved runtime logo-path warnings.
- Security review found that a rejected settings request could flash the submitted API token into session old input. Added `dontFlash(['token'])` and a regression test; focused and full suite pass afterward.
- `composer lint:check` is blocked because the local Composer launcher points to missing `/c/ProgramData/ComposerSetup/bin/composer.phar`; direct Pint works. PHPStan is unavailable (`vendor/bin/phpstan` missing).
- Independent review found two publication-state risks: edits could race a claimed WhatsApp message, and a process crash could leave `sending` forever. The update path now blocks edits after any publication claim; stale `sending` claims older than 120 seconds transition to `review` on a later request and are never resent. Added regression tests for both behaviors.
- Review follow-up focused suite: 8 passed, 42 assertions. Full suite and final checks still need rerunning after these fixes.
- Initial branch is `9607650114d6024cd603447d2ad50241fea54db5`. No upstream is configured and `git ls-remote --heads origin feat/fonnte-whatsapp-agenda` returned no branch. Changes remain uncommitted pending final verification and migration/CI evidence. Do not claim deploy readiness.
