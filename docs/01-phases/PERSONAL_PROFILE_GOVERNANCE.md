# Phase 1B.6 — Personal Profile & Staff Governance

Owner approved the scope on 2026-12-08. Personal account settings now use the existing linked player profile, not a second profile or new schema. Users can view their own login identity, game UID and organizational/team placement; edit IGN, avatar, province/city, game classes, vehicle specialties and publication consent. Username, UID, role, status, pathway, staff title/division, placement and display order remain administrative. No profile is automatically created for an unlinked account. Private avatar endpoint is authenticated, scoped to the current account and no-store. Public avatar consent restrictions are unchanged.

Self roster edits use a server allowlist and an audited transaction; audit stores changed field names and consent rather than private values. New or changed published IGN/avatar requires explicit consent. View As cannot submit self roster edits. Existing name/email/security settings remain available. Management staff editor displays order read-only and rejects the field on direct requests, including View As Management. Only the Superadmin editor can change staff display order. No Phase 2/3 changes, schema migration or production data edits. CI and authenticated host QA remain release gates.

## Local candidate verification (2026-12-08)

- SQLite: 102 passed, 1131 assertions; two engine-specific tests skipped.
- Pint, Prettier, ESLint, Svelte types (0 errors/warnings) and Vite build passed. Vite emitted a chunk-size advisory.
- Isolated Chromium QA with synthetic Management account: login, profile and roster form saves, 1440px and 375px without horizontal overflow, staff display order read-only, zero browser JS errors. First two automation attempts failed due to incorrect selector and expected redirect; corrected and passed. No production credentials or data used.
