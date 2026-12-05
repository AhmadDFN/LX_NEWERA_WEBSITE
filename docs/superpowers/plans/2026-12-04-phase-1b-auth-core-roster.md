# Phase 1B — Auth 3-Level RBAC, Superadmin Audit & Admin Roster Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:executing-plans` (inline) or `superpowers:subagent-driven-development` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax. Do not start before the user approves this plan.

**Goal:** Implement 3-tier access control (`superadmin` -> `management` -> `user`), automatic login/session revocation for inactive members, per-management isolated audit logs, `View As` role previewing, transactional single/bulk roster management, and browser verification of the database-backed public `/roster` page.

**Architecture:** Extend Laravel 13 and its existing Fortify/Inertia Svelte starter. Separate **system access roles** (`users.role`: `superadmin`, `management`, `user`) from **clan membership pathway** (`player_profiles.pathway`: `competitive`, `trial`, `casual`) and **Delta Force in-game roles** (`divisions` + `primary_role`/`secondary_roles` + `vehicle_specialties`). Enforce strict mutation boundaries server-side via Policies and Form Requests: `management` users have full operational control over `user`-level members and site settings, while only `superadmin` (`iRzell`) can create/modify `management` accounts/profiles or view per-manager isolated audit logs.

**Tech Stack:** PHP 8.3+, Laravel 13, Fortify 1.37, Inertia Svelte 3, Svelte 5 Runes, MySQL/MariaDB production, SQLite for isolated tests, Pest 4, GSAP Flip, Laravel Excel (`maatwebsite/excel`, approval required before install), Playwright browser runner (approval required before install).

**Spec:** `docs/01-phases/PHASE_1_PUBLIC_AND_ROSTER.md`, constrained by `AGENTS.md`, `docs/00-core/STACK_AND_DESIGN.md`, and `docs/00-core/DOMAIN_RULES.md`.

## Global Constraints

- Keep `username` required and unique; `email` nullable and unique; never hardcode or commit default passwords.
- Official `users.role` values are strictly `superadmin`, `management`, and `user`.
- `users.is_active` stays synchronized with `player_profiles.status` (`active` => `true`, `inactive` => `false`); inactive members cannot log in and existing sessions are invalidated on their next authenticated request.
- Mutation hierarchy: `management` users can CRUD/import `user`-level members and update recruitment settings, but receive `403` when attempting to create or promote to staff, or edit/deactivate/reset/import any `management` or `superadmin` account/profile. Only `superadmin` (`iRzell`) can modify `management` accounts/profiles (including setting ``IronFist`LX``, ``Xua`LX``, ``Tuff`LX`` to `competitive` and the remaining 8 staff to `casual`).
- `View As` session preview works strictly downward (`superadmin` -> `management` | `user`; `management` -> `user`) with a persistent banner and server-side checks against both the effective role and the real actor/target policy; no identity change, with exit always available to the real actor.
- `activity_logs` is append-only: `/management/logs` shows filtered `All Logs` excluding `superadmin` actors; `/superadmin/logs` provides `All Logs`, `Superadmin`, and isolated per-management-account tabs with Before → After.
- Public profile/media data requires `publish_consent = true` and `status = 'active'`; never expose UID, location, in-game class roles, vehicle specialties, `is_ladies`, `pathway`, or contacts in public props.
- `title` is exposed only on the `Management` tab; `Casual` tab queries `pathway = 'casual'`; `All Members` deduplicates active consented profiles once per member.
- `division_placements` enforces `unique(['player_profile_id', 'division_id'])`.
- Photo URLs exposed publicly must end in `.webp`; preserve `/images/logo-lx.png` for the emblem.

---

> **Execution gate:** 1A complete. 1B.1 foundation and system-first 1B.2 implementation are present locally. Deployment and authenticated browser verification are separate.

## Sub-Phase 1B.1: Core Schema, Auth, 3-Level RBAC, `View As` & Audit Logs

### Task 1: Auth Schema, `UserRole` Enum, Inactive Lockout & Fortify Login
- **Files:**
  - Create: additive migration on `users` (`username` unique, nullable `email` unique, `role` enum `superadmin|management|user` default `user`, `is_active` boolean default `true`), `app/Enums/UserRole.php`, `app/Http/Middleware/EnsureActiveUser.php`, `app/Console/Commands/ProvisionSuperadminCommand.php`.
  - Modify: `app/Models/User.php`, `database/factories/UserFactory.php`, `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`, `bootstrap/app.php`, `resources/js/pages/auth/Login.svelte`, auth tests.
- **Behavior:**
  - `Fortify::authenticateUsing` matches normalized `username` or non-null `email`, verifies password, and rejects `is_active === false` (or linked `playerProfile.status === 'inactive'`).
  - `EnsureActiveUser` middleware logs out, invalidates the session, and regenerates CSRF on the next authenticated request after deactivation.
  - Add an explicit existing-user username backfill before enforcing NOT NULL/unique; no destructive rebuild. Reserve username `iRzell` and `superadmin` promotion to explicit protected provisioning; no seeder-created privileged account.
  - Login UI uses `login` (Username or Email) + `password` with Precision Tactical Luxury styling; public self-registration is disabled.

### Task 2: Core Roster Schema, `activity_logs`, Models & Safe Seeders
- **Files:**
  - Create migrations & models for `site_settings`, `divisions` (`warfare`, `detonation`, `operation`), `teams`, `player_profiles` (`user_id`, `ign`, `title`, `avatar_path`, `status`, `pathway` enum `competitive|trial|casual`, `publish_consent`, `province`, `city`, `primary_role`, `secondary_roles`, `is_vehicle_user`, `vehicle_specialties`, `is_ladies`), `player_game_accounts`, `division_placements` (`unique(['player_profile_id', 'division_id'])`), `activity_logs`, `achievements`, `sponsors`.
  - Modify: `database/seeders/DatabaseSeeder.php` (seed only `site_settings` default closed and the 3 Delta Force divisions `warfare`, `detonation`, `operation`; no fake members/passwords).
- **Behavior:**
  - Synchronize linked `users.is_active` with `player_profiles.status` in the same transaction across both single and bulk writes. Require `pathway` for Level 1. Validate `slot` (`starter|substitute`), `squad_code` only for Warfare, mode/team consistency, and one current placement per profile/division; allow cross-division placements. Apply the class and vehicle allowlists in `DOMAIN_RULES.md`.
  - `ActivityLogger` service records `actor_user_id`, `actor_role`, `actor_snapshot`, `module`, `action`, `subject_type`, `subject_id`, `summary`, `changes` (`before`/`after`), `ip_address`, and `created_at`. Use a nullable actor FK with `nullOnDelete`; preserve a stable actor key and display identity in `actor_snapshot`. Write logs atomically with sensitive mutations; exclude secrets and expose no update/delete endpoints.

### Task 3: RBAC Middleware, Target-Level Policy, `View As` & Superadmin/Management Shells
- **Files:**
  - Create: `app/Http/Middleware/EnsureRole.php`, `app/Policies/MemberManagementPolicy.php`, `app/Http/Controllers/ViewAsController.php`, `app/Http/Controllers/Superadmin/SystemDashboardController.php`, `app/Http/Controllers/Superadmin/ManagementAccountController.php`, `app/Http/Controllers/Superadmin/ActivityLogController.php`, `app/Http/Controllers/Management/DashboardController.php`, `app/Http/Controllers/Management/ActivityLogController.php`.
  - Share `auth.user`, `auth.effectiveRole`, and `auth.viewAs` via `HandleInertiaRequests`.
  - Create Svelte 5 layouts/pages for `/superadmin/*` (System Health, Management Accounts & Pathway Control, Per-Management Isolated Logs + All Logs + Superadmin tab, System Switches) and `/management/*` (Command Overview, Filtered Operational Logs excluding `superadmin`, `View As: User` toggle).

### 1B.1 Acceptance Checklist

- [ ] Add `tests/Feature/Phase1B/CoreSchemaTest.php`: run failing tests for seed idempotency, closed recruitment, three official modes, official enums and pathway policy, unique UID per game, allowed cross-division placements, and rejection of duplicate placement or non-Warfare `squad_code`. Implement additive migrations/models/seeds; rerun until green. Confirm existing public data is not rewritten and no fake staff or credentials are seeded.
- [ ] Add `tests/Feature/Phase1B/ActiveAuthenticationTest.php`: username and non-null email logins succeed for active users; inactive account/profile cannot log in; after profile deactivation, the next authenticated request logs out and invalidates the prior session. Implement Fortify and `EnsureActiveUser`; rerun until green.
- [ ] Add `tests/Feature/Phase1B/AuthorizationTest.php`: Level 1 receives `403` for both admin families; management reaches its own area but not `/superadmin/*`; protected-account create/promotion, edit, deactivation, role/profile/pathway mutation and password reset are denied even via direct requests. Verify only `iRzell` can be provisioned as superadmin. Verify all allowed downward View As choices, invalid choices, persistent banner, restricted writes, and exit restoring privileges. Implement middleware, policies, and shells; rerun until green.
- [ ] Add `tests/Feature/Phase1B/ActivityLogsTest.php`: management All Logs excludes superadmin entries on both index and detail; superadmin sees All Logs, Superadmin and per-account groupings with Before → After. Verify actor snapshots survive account deletion, actual actor identity remains during View As, and transaction rollback leaves no log. Implement logger and scoped read surfaces; rerun until green.
- [ ] Run `php artisan test`, Pint for changed PHP, `npm run types:check`, and `npm run build`. Verify the auth banner and audit filtering in a real browser with approved accounts; report blockers. Stop for acceptance before operational CRUD/import.

**Delivery notes:** The 1B.1 acceptance tests are consolidated in `tests/Feature/Phase1B/FoundationTest.php` and exercised by the full Pest suite on SQLite. Account CRUD is server-authorized, with a management/staff account screen, downward role preview and separate audit screens. The fixtures do not provision production accounts. No credentials are seeded. Diagnostics and roster/import were deferred from 1B.1 to 1B.2.

---

## Sub-Phase 1B.2: Admin Player CRUD, Recruitment Settings & All-or-Nothing XLSX Import

### Task 4: Management Player CRUD & Recruitment Settings (`/management/players`, `/management/settings`)
- Enforce `MemberManagementPolicy`: `management` users can create/update `role = user` accounts/profiles and update `site_settings` (`recruitment_open`, `recruitment_url`), while `403` blocks modifying `management` or `superadmin` targets.
- Superadmin account interface (`/superadmin/accounts`) allows `iRzell` to manage initial staff profiles (``IronFist`LX``, ``Xua`LX``, ``Tuff`LX`` as `competitive`; remaining 8 as `casual`), titles, divisions, and passwords.

### Task 5: All-or-Nothing XLSX Import (PHP ZIP/DOM; no Composer package)
- Validate `.xlsx` (max 5 MB, 500 rows), headers, unique `ign`/`account_uid`, valid divisions/teams/capacities, and reject any row targeting a `management` or `superadmin` username before opening a single `DB::transaction()`.

### Task 6: Public Roster Schema Integration, Browser Flip Verification & Handoff
- Verify `HomeController` and `RosterController` with database records across all 6 public tabs (`Management`, `Warfare`, `Detonation`, `Operation`, `Casual`, `All Members`), ensuring ``IronFist`LX``, ``Xua`LX``, ``Tuff`LX`` appear in `Management`, their assigned divisions, and once in `All Members`, while the 8 casual staff appear in `Management`, `Casual`, and once in `All Members`.
- Run Pest suite, Pint, `npm run types:check`, `npm run build`, and isolated Playwright `gsap/Flip` verification.

**1B.2 implementation record:** The latest system-first brief uses `/management/players` and `/superadmin/accounts` with starter-kit forms. Initial staff pathways are assigned when creating a profile, not by seeding staff identities. Import uses a bounded single-sheet template without a new dependency, validates on preview, binds confirmation to the same bytes, and checks concurrent capacity again inside the transaction. Home no longer falls back to a hardcoded management list. Pest covers endpoint RBAC, roster privacy, recruitment, team lifecycle, private WebP and transactional rollback in SQLite. Authenticated browser, official-data Flip, and deployment-engine checks remain pending.
