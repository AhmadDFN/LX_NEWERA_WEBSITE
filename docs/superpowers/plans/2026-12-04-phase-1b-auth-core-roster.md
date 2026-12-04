# Phase 1B — Auth, Core Schema & Admin Roster Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:executing-plans` (inline) or `superpowers:subagent-driven-development` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax. Do not start before the user approves this plan.

**Goal:** Add admin-provisioned username/email authentication, role-protected roster management, the Part 1B relational schema, transactional Excel import, and complete browser verification of the public Roster using records read from a database.

**Architecture:** Extend Laravel 13 and its existing Fortify/Inertia Svelte starter instead of replacing authentication. Add explicit core migrations, foreign keys and unique constraints; keep public projections allow-listed. Admin create/update operations use validated Form Requests and transactions. Excel import parses and validates every row before any writes, then performs all writes in one transaction. The browser check uses a dedicated migrated SQLite test database and database records, never request interception or browser-side injected props.

**Tech Stack:** PHP 8.3+, Laravel 13, Fortify 1.37, Inertia Svelte 3, Svelte 5 Runes, MySQL/MariaDB production, SQLite for isolated tests, Pest 4, GSAP Flip, Laravel Excel (`maatwebsite/excel`, dependency not currently installed), Playwright browser runner (not currently installed; approval required before adding/installing).

**Spec:** `docs/01-phases/PHASE_1_PUBLIC_AND_ROSTER.md`, constrained by `AGENTS.md`, `docs/00-core/STACK_AND_DESIGN.md`, and `docs/00-core/DOMAIN_RULES.md`.

## Global Constraints

- Keep `username` required and unique; `email` nullable and unique; never create a hardcoded/default password.
- Official user roles are exactly `superadmin`, `manager`, `coach`, `competitive`, `trial`, `casual`. Only the first three can enter `/management/*`.
- Registration is admin-only; Excel import must not create authentication users or passwords.
- General membership status is `player_profiles.status` (`active`/`inactive`); placement rows have no independent status.
- Public profile/media data requires `publish_consent = true`; never expose UID, location, vehicle specialties, Ladies marker, contacts, role, or placement metadata.
- Only Management rows expose `title`; Management derives from user role `superadmin|manager|coach`.
- `division_placements` must enforce at most one placement/team per player per division; a player may be placed in multiple divisions.
- Recruitment is open only when `site_settings.recruitment_open` is true and `recruitment_url` is non-empty.
- Do not publish fake achievements, sponsors, events, users, or members. Seed only fixed lookup/config rows; create test fixtures only in an isolated test database.
- Photo uploads/URLs exposed publicly must use WebP. Preserve `/images/logo-lx.png` for the emblem.
- Use Svelte 5 Runes, Tailwind CSS v4 `@theme`, explicit role authorization, Laravel validation, CSRF protection, rate limits, and database constraints.
- Do not modify another project folder. Do not commit `.env`, credentials, logs, database files, or generated test artifacts.
- Do not use browser interception or client-side data injection for Flip verification. Browser reads page props produced from the dedicated test database.

## Review Focus

- Nullable email: username login works; email login/reset/verification do not crash for users without email.
- Unauthorized roles: guest redirects to login; authenticated `competitive`, `trial`, and `casual` accounts receive 403 on every management route.
- Spreadsheet duplicates and row errors: invalid headers, duplicate IGN/UID, unknown username/team, and capacity violation produce row-level errors and no writes.
- Concurrent or database constraint failure during import: transaction rolls back profiles, game accounts, and placements together.
- Multiple division placements and repeated spreadsheet members: one public All Members card, one card in each assigned division, no internal props.
- Reduced motion / real data browser path: category changes work without hidden content; Flip runs for roster rows read from the test database, with no hidden browser payload override.

---

## File Structure

- Modify `database/migrations/0001_01_01_000000_create_users_table.php` only if a safe migration path is impossible; prefer additive migrations because the existing migration has already run.
- Create migrations under `database/migrations/` for user auth fields, `site_settings`, `divisions`, `teams`, `player_profiles`, `player_game_accounts`, `division_placements`, `achievements`, and `sponsors`.
- Modify `app/Models/User.php`, `database/factories/UserFactory.php`, `database/seeders/DatabaseSeeder.php`; create role enum/value source and profile/division/team/account models and factories where used.
- Create `app/Http/Middleware/EnsureManagementRole.php` and register an alias in `bootstrap/app.php`.
- Modify `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`, `resources/js/pages/auth/Login.svelte`, `resources/js/app.ts`, and auth tests for username-or-email login and disabled registration.
- Create management controllers/Form Requests/routes under `app/Http/Controllers/Management`, `app/Http/Requests/Management`, and `routes/management.php` or the existing `routes/web.php` group.
- Create Svelte admin pages under `resources/js/pages/management/` for dashboard/navigation, player form/list/import preview, and site settings; reuse existing UI controls.
- Create Excel import service/import class, template, and row-error value representation under `app/Imports/` or `app/Services/Imports/`.
- Create Pest feature tests for migrations, authentication, RBAC, management CRUD, settings, and import atomicity; add `RefreshDatabase` to feature tests after migration compatibility is verified.
- Add an isolated browser test project/config only after approval to install the browser test dependency; its app must read a dedicated SQLite database and use test-only database factories.

## Design Calls for Review

1. **Role storage:** use a native Laravel enum column for the six official values (SQLite migration maps to text; MySQL/MariaDB stores enum), mirrored by one PHP backed enum/value source for validation and middleware. This keeps database values constrained without adding a permission package.
2. **Bootstrap admin:** remove the hardcoded `Test User` creation from `DatabaseSeeder`; seed only divisions and singleton settings. Add a console command for first-superadmin provisioning with a hidden password prompt, confirmation, password hashing, and idempotent refusal if an account already exists. Never read a default password from committed files.
3. **Excel library:** use Laravel Excel backed by PhpSpreadsheet because no XLSX parser is installed. Add it only after approval. Cap upload at 5 MB and 500 data rows for shared Business Web Hosting; both caps are explicit constants and surfaced in validation errors.
4. **Import contract:** one worksheet, one player per row, with three division team/slot pairs. The `username` must identify an existing admin-provisioned `users` row; import never creates users or changes roles/passwords. One row carries profile fields, Delta Force UID, and optional Warfare/Detonation/Operation assignments. This avoids ambiguous repeated-member rows while supporting cross-division placements.
5. **Role permissions:** all three admin roles can access the roster/settings module. `superadmin` alone can change user roles and create another management account; `manager` and `coach` may create/update member details and site settings but cannot assign a role above `casual` or promote anyone. Every route/action checks this server-side.
6. **Browser Flip verification:** install Playwright and its browser only after approval. The test starts Laravel against a dedicated SQLite file, migrates it, inserts test-only users/profiles/placements through factories/DB, then visits `/roster` normally. Fixtures never go to production or a public database.

## Task 1: Auth Schema, User Model and Fortify Login

**Files:**
- Create: user-auth migration, role enum, safe initial-superadmin command.
- Modify: `app/Models/User.php`, `database/factories/UserFactory.php`, `database/seeders/DatabaseSeeder.php`, `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`, `resources/js/pages/auth/Login.svelte`, relevant auth tests.

**Interfaces:**
- `App\Enums\UserRole`: backed string values exactly `superadmin`, `manager`, `coach`, `competitive`, `trial`, `casual`; exposes management-role predicate/value list.
- Login form sends `{ login: string, password: string, remember?: boolean }`; backend authenticates a normalized username OR a non-null email, then verifies the password through Fortify's supported authentication callback.
- No public registration route; password reset is available only to accounts with a non-null email.
- Existing passkey and two-factor columns/features remain intact unless a compatibility test proves a focused change is required.

- [ ] **Step 1: Add failing tests** for username login, email login, nullable-email username login, invalid credentials, role default/validation, registration disabled, and preservation of two-factor/passkey behavior.
- [ ] **Step 2: Run the focused auth tests** and confirm the expected missing-field/route behavior fails.
- [ ] **Step 3: Implement user migration/model/Fortify changes**. Add unique username, nullable unique email, role enum with least-privilege default `casual`; preserve existing password, verification, remember-token, 2FA and passkey fields. Backfill legacy rows with deterministic unique usernames before making the new field required; do not guess email addresses.
- [ ] **Step 4: Update factory/seeder** to use unique usernames and valid roles; remove any hardcoded demo account/password from `DatabaseSeeder`.
- [ ] **Step 5: Change login UI** from email-only to an accessible username-or-email field named `login`; retain password reset link only where applicable.
- [ ] **Step 6: Run `php artisan test --compact tests/Feature/Auth`**; expected: auth tests pass, registration is unavailable, legacy email flows still work for email-bearing accounts.

## Task 2: RBAC Middleware, Core Schema and Safe Seeders

**Files:**
- Create: core schema migrations/models/factories and `app/Http/Middleware/EnsureManagementRole.php`.
- Modify: `bootstrap/app.php`, `database/seeders/DatabaseSeeder.php`, `routes/web.php`, and existing public controllers/tests.

**Interfaces:**
- Middleware alias `role` accepts a list of `UserRole` values; missing role is 403, unauthenticated request follows `auth` redirect.
- Tables:
  - `site_settings`: singleton row/id, `recruitment_open` boolean default false, nullable `recruitment_url`, updater FK if compatible with delete behavior.
  - `divisions`: unique slug/name; seed exactly `warfare`, `detonation`, `operation` (Casual is a user role/category, not a division).
  - `teams`: belongs to one division; unique division/code; capacity and active state used for placement validation.
  - `player_profiles`: unique user FK and IGN; `status` enum active/inactive; consent; title; profile/location/roles/vehicle fields per `DOMAIN_RULES.md`; separate `is_competitive`; internal `is_ladies` never public.
  - `player_game_accounts`: profile FK, `game_slug`, `account_uid`; unique `(game_slug, account_uid)` and one account per `(player_profile_id, game_slug)`.
  - `division_placements`: player/profile FK, team FK (division derivable from team), slot and Warfare-only squad code; unique `(player_profile_id, division_id)` enforced by storing division FK and validating team belongs to it. No placement status column.
  - `achievements`: title/description/date/source URL and verification flag; `sponsors`: name/logo path/active flag; empty tables remain empty.
- Keep `events` out of Part 1B; Part 1A's guarded public event list stays empty until its own approved phase/schema.

- [ ] **Step 1: Add failing migration/model tests** for all foreign keys, nullability, unique constraints, six role values, settings singleton defaults, and exactly three seeded divisions.
- [ ] **Step 2: Run tests against SQLite** to expose unsupported constraints or a migration ordering error before admin code.
- [ ] **Step 3: Implement additive migrations** in dependency order: users update; divisions and teams; profiles/accounts; placements; settings/content tables. Make rollback explicit and avoid destructive drops of existing auth data.
- [ ] **Step 4: Implement models/relationships and factories** with casts for arrays/booleans/enums; avoid public serialization of internal columns.
- [ ] **Step 5: Implement middleware and register alias**; protect a sample management route with `auth` then `role:superadmin,manager,coach`.
- [ ] **Step 6: Seed fixed records idempotently** (divisions and closed recruitment settings only); do not generate member/sponsor/achievement records.
- [ ] **Step 7: Run migration and middleware tests**; expected: SQLite fresh migration and rollback work; role-denial cases pass.

## Task 3: Admin Player CRUD and Site Settings

**Files:**
- Create: management controllers, Form Requests, Svelte pages and role policy/helper.
- Modify: management route registration, `resources/js/app.ts`, `resources/js/routes/` generated types if relevant.

**Interfaces:**
- Routes under `/management/*`, all `auth` + `role:superadmin,manager,coach` protected: players index/create/store/edit/update; settings edit/update.
- Player form creates/updates a user and profile in one transaction, plus optional Delta Force account and zero-to-three division placements. No role escalation by manager/coach; only superadmin can set any official role or create management users.
- Reconcile placements by division: changing a team updates that division's single row; removing a placement deletes only the selected relation. Validate `team.division_id` matches submitted division, team is active and capacity is not exceeded.
- Settings validation enforces `recruitmentOpen = true` only with a valid non-empty `recruitment_url`; false clears/retains URL explicitly according to form contract and public controller must still report closed if URL absent.

- [ ] **Step 1: Add failing feature tests** for guest redirect, non-management 403, manager/coach permission boundary, superadmin role changes, CRUD validation, duplicate IGN/username/UID, profile consent, cross-division placements, single placement per division, team mismatch/capacity and recruitment URL requirement.
- [ ] **Step 2: Run tests and confirm missing routes/policies fail.**
- [ ] **Step 3: Implement Form Requests and controllers** with explicit allowlists and `DB::transaction()` for user/profile/account/placement changes.
- [ ] **Step 4: Implement Svelte 5 list/form/settings pages** using `$state`/`$derived`/`$props`, accessible labels/errors, Wayfinder where existing patterns support it, no client-only authorization.
- [ ] **Step 5: Add seed command tests** for hidden password, duplicate initial admin refusal, hashed password, and no credential output; document required operator setup without storing secrets.
- [ ] **Step 6: Run management tests**; expected: role denial and validation errors are consistent for direct HTTP requests, not only hidden UI controls.

## Task 4: All-or-Nothing XLSX Import

**Files:**
- Add approved Laravel Excel dependency and lockfile changes.
- Create: import parser/service, validated import request, preview/commit endpoints, per-row error type, Svelte preview page and sample template generator.
- Modify: `/management/players` page/routes and feature tests.

**Interfaces:**
- Upload endpoint accepts `.xlsx` only, max 5 MB and 500 data rows; one `players` worksheet and exact documented headers.
- Required `username` must resolve to an existing account. Columns: username, IGN, Delta Force UID, profile status, publication consent, management title (only for management user), province, city, primary/secondary roles, vehicle flags/specialties, `is_competitive`, and team/slot/squad columns for each of Warfare/Detonation/Operation.
- Preview returns normalized rows and `errors: list<{row: int, field: string, message: string}>`; does not write database records or expose password/hash/internal values.
- Commit is allowed only for a validated preview token/file hash that is still current and owned by the authenticated session; parse and validate again server-side before writing. No reliance on client-provided preview data.
- Import user accounts/roles are never created or changed. Rows write player profile, Delta Force account and placements together in one `DB::transaction()`; any validation or DB constraint error leaves all tables unchanged.

- [ ] **Step 1: Add failing tests** for extension/MIME/size/row limit, exact headers, invalid values, missing users/teams, wrong division/team, duplicate IGN/UID (within file and DB), inconsistent repeated fields, role/title restrictions, placement capacity and preview no-write.
- [ ] **Step 2: Add failing commit tests** proving valid rows persist atomically and any injected constraint failure rolls back all profiles/accounts/placements.
- [ ] **Step 3: Obtain approval before installing Laravel Excel**; then add the package and lockfile with the project PHP/Laravel compatibility constraints. Do not use a hand-written ZIP/XML parser.
- [ ] **Step 4: Parse the bounded workbook** into normalized row DTOs; collect all row errors before opening a write transaction. Validate uniqueness both in the workbook and against the database, validate team/division mapping and aggregate capacities.
- [ ] **Step 5: Implement preview and commit endpoints**; bind preview confirmation to current session/user and a server-side temporary file reference/hash; remove temporary uploads after expiry/commit.
- [ ] **Step 6: Implement Svelte preview UI** with row numbers, field-specific errors, counts, explicit all-or-nothing confirmation and no partial-import button.
- [ ] **Step 7: Run import tests**; expected: invalid preview/commit leaves counts unchanged; valid workbook writes all rows or none.

## Task 5: Public Roster Schema Integration and Browser Flip Check

**Files:**
- Modify: `app/Http/Controllers/Public/RosterController.php`, `HomeController.php`, `resources/js/pages/Roster/Index.svelte` only if evidence requires a correction.
- Create: browser test config/spec and isolated test database launcher after browser dependency approval.

**Interfaces:**
- Public categories: Management by user role; Warfare/Detonation/Operation by placements; Casual by `users.role = casual`; All Members includes each active, consented profile once. Trial profiles remain in All Members but not an invented sixth/seventh category.
- Public card shape remains exactly `{id, ign, avatarUrl, title?}`; title only in Management; all avatars WebP; no internal columns.
- Browser app obtains rows by normal HTTP response from Laravel reading dedicated test DB. No `page.route`, response replacement, direct DOM fixture injection, or production DB writes.

- [ ] **Step 1: Add feature tests** for each category with database records, trial/casual roles, management title allowlisting, multi-division rows, duplicate placements rejected, consent/inactive filtering and exact prop keys.
- [ ] **Step 2: Update guarded controllers** to query the new schema only after required tables/columns exist; absent schema returns safe empty data and closed recruitment.
- [ ] **Step 3: Add isolated browser test** using SQLite DB file outside tracked project paths, migrations and test-only factories. Start app with that DB, navigate Home -> Roster through Inertia, verify cards/tabs and image URLs, click category tabs, assert card DOM/order/layout changes, and capture Flip execution with reduced-motion disabled; run same path with reduced motion enabled and assert immediate usable state.
- [ ] **Step 4: Verify responsive/keyboard behavior** at desktop/mobile, selected category `aria-pressed`, focus visibility, no horizontal overflow, and no page errors.
- [ ] **Step 5: Confirm teardown** removes temporary DB/uploads and stops the local server; `git status` must show no browser fixtures, credentials, logs or database artifacts.

## Task 6: Full Verification and Handoff

**Files:**
- Modify: `AGENTS.md`, `docs/00-core/DOMAIN_RULES.md`, `docs/00-core/STACK_AND_DESIGN.md`, `docs/01-phases/PHASE_1_PUBLIC_AND_ROSTER.md` as schema/auth decisions are finalized.
- Test: full Pest suite, Svelte checks/build and browser roster test.

- [ ] **Step 1: Enable `RefreshDatabase` in Pest Feature tests** after confirming all existing migrations work on SQLite; fix/adjust tests only for intended auth behavior, preserve existing 2FA/passkey coverage.
- [ ] **Step 2: Run `php artisan migrate:fresh --seed` against a disposable SQLite DB**; assert no production or developer database is touched.
- [ ] **Step 3: Run `php artisan test`**; expected: full suite green, including auth, role, privacy, CRUD and import atomicity.
- [ ] **Step 4: Run `npm run types:check`, `npm run build`, Pint, and browser tests**; report existing tool warnings separately from failures.
- [ ] **Step 5: Audit staged diff and assets/secrets**, verify no `.env`, logs, database, upload or credentials were staged.
- [ ] **Step 6: Update docs with actual schema and operational setup; provide review summary.** Do not execute commit/push until user authorizes phase delivery.

## Scope Boundaries

- No public registration, recruitment form workflow, schedules/RSVP, scrim operations, or event-table migration.
- No hardcoded initial password, fake production members, sponsors, achievements or events.
- No import-created user credentials; accounts are provisioned by an admin before profile import.
- No persistent status column on `division_placements`; team active-state and one-placement-per-division constraint represent the current assignment.
- No browser payload interception/injection; Flip is verified against database-backed test records.
