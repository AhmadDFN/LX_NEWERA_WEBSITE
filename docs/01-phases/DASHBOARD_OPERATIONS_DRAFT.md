# Dashboard Operations — draft design & implementation plan

Status: DRAFT FOR OWNER APPROVAL; no application changes, no deployment.
Baseline: integration/izuna-calendar @ 5341f115d200cddda63330a7f8dde48e99147127 (PR #25). Verified GitHub Actions tests 48069230876, quality 48069230924, calendar browser 48069231409 all success. Preserve this green baseline. Phase 2A only; Phase 2B/3 remain locked. This plan follows AGENTS.md: no application code before owner approves sub-phase.

## Objective
Make LX usable as an everyday clan operations workspace rather than a collection of pages. Keep the LX navy/gold/cyan identity, existing role boundaries, responsive Svelte 5 layout, existing routes and real data. No public homepage changes, no new dependencies, no fake KPI, no database migration, no new Discord permission or secret management.

## Evidence from current source
- AppSidebar.svelte has Member Center (5 links), Command Center (9 links) and System Governance (4 links). Superadmin sees all three simultaneously. Account settings and portal links compete with frequent daily actions; governance content route exists in Overview but lacks matching governance sidebar item.
- Dashboard.svelte has a roster-first hero and no Calendar action card, although /calendar is available to active members. Settings are duplicated in individual cards and sidebar.
- admin/Overview.svelte wraps the management CommandOverview, and renders a separate governance dashboard; owner has to navigate via member/management pages to scheduling.
- CommandOverview.svelte has a custom dark lx-command-canvas and separate cards/action list. Workspace.svelte renders member and admin pages with a consistent wrapper; WorkspaceAction.svelte currently has fixed min-height cards. Shared visual patterns should be reused rather than rewritten.
- NavMain.svelte uses exact matching for single-segment pages, prefix matching for nested pages. Need verify one most-specific active link, nested pages, query strings, sidebar collapsed state and mobile.
- SystemController exposes actual DB connection, environment, debug, WebP and storage diagnostics. System.svelte renders flags and their mutation controls. Do not claim production health, scheduler operation or bot online just from config.
- HandleInertiaRequests shares effectiveRole and viewAs. Navigation must follow effectiveRole; backend EnsureRole and EnsurePrivilegedAuthentication remain authoritative.
- Hermes reports previous review B-1 stale asset resolved by 5341f11, all three workflows green; code review suggestions L-2 date parse fallback, L-3 response length and oversized body test still to review separately, not silently mixed into dashboard work.

## Target navigation (same existing routes unless explicitly proposed)
Member Center
  Dashboard — /dashboard
  Jadwal LX — /calendar
  Roster LX — /roster
  Portal LX — /
Account section or footer
  Profil & pengaturan — /settings/profile
Management (effective management or superadmin)
  Ringkasan operasional — /management
  Jadwal & scrim — /management/calendar
  Roster & tim — /management/players
  Pengurus LX — /management/staff
  Akun member — /management/accounts
  Impor roster — /management/roster/import
  Rekrutmen — /management/settings
  Konten publik — /management/content
  Audit operasional — /management/logs
Governance (effective superadmin only)
  Ringkasan sistem — /superadmin
  Akun & hak akses — /superadmin/accounts
  Konten publik (owner context) — /superadmin/content
  Diagnostik & feature flags — /superadmin/system
  Discord Center — proposed /superadmin/discord, draft only until implemented
  Audit governance — /superadmin/logs

Preserve management and governance content routes rather than redirecting across privilege boundaries. Keep account navigation discoverable even when sidebar collapsed. Group long sections by work area; do not hide accessible functions behind hover. Use existing UI primitives, icon-only with accessible names in collapsed mode, link focus-visible, one active leaf, distinguish workspace context with label not color alone. Do not introduce dead links; Discord Center is omitted from active navigation until route exists.

## Wireframe: member center
Header: Member Center | effective role | View As banner when applicable.
Primary action row: Jadwal LX (open /calendar) | Profil saya | Roster LX.
Content: compact welcome; quick access to calendar, roster and portal.
Account area: profile, security, appearance. Staff-only workspaces visible only for effective role.
No counts, upcoming events or user names in preview unless backed by existing authorized props. No additional member payload in initial pass.

## Wireframe: management command center
Header: Ringkasan operasional | effective role | link Kelola jadwal.
First row: frequently used actions (calendar, roster/team, staff, member accounts).
Second row: existing real roster KPIs and recruitment status. Preserve placement counts versus unique players distinction.
Secondary: division/pathway distribution, latest authorized operational audit, import/content shortcuts.
Hermes owns detailed page-by-page audit and plan for staff, roster, accounts, import, recruitment, content, logs and calendar editor. No change to management permissions or query contracts without separate review. Calendar creation/edit/cancel/publish remains protected; no automatic publication.

## Wireframe: system governance
Header: System Governance | effective role | View As banner.
First row: Akun & hak akses | Diagnostik & feature flags | Discord Center (once implemented).
System readiness: actual diagnostics only, distinguish enabled, configured, unavailable, unverified. Production debug ON is a warning, not merely another neutral KPI.
Second row: Konten publik | Audit governance | Command Center.
Do not label any role as live, any host as healthy, or any Discord connection as online without evidence.
Feature flag buttons preserve backend audit and guards; use explicit pending/error feedback and do not hide current values while request processes.

## Discord Center design (owner-only; proposed future implementation within approved Phase 2A)
Purpose: one screen for operating iZuna and existing Calendar Discord sync without exposing credentials.
- Summary cards: iZuna enabled/disabled (config), application/public-key configured yes/no, PHP sodium available yes/no, guild/channel/role configuration valid yes/no. Show setup incomplete or configured, not 'online'. Calendar webhook configured yes/no, Calendar schema availability, sync enabled/disabled; cron status 'not verified' unless trusted execution evidence exists.
- Setup checklist: application created, guild install, private channel + member role, signed endpoint PING accepted, command registration, synthetic test, production release approved. Manual checks marked unverified unless persisted through reviewed workflow; initial draft can be read-only.
- Command catalog: /help, /calendar, /schedule, /today, /scrim, /nextscrim. 'Implemented' differs from registered and verified.
- Sync monitoring: bounded aggregate counts of synced/retry/review and last known attempt from calendar_discord_messages; avoid exposing webhook URL/token, raw interaction payload, notes or user identities. If table missing, display unavailable. No automatic retry/reset or blind resend. Link management calendar for actual events.
- Config server-only; no raw secret fields, no copy of token, no environment editing through web, no test send or register command button yet. No toggle pretending to modify env. Mutations and recovery workflow require separate explicit approval with audited server controls.
- Proposed new GET /superadmin/discord guarded by existing effective-role and privileged-auth middleware; read-only controller and feature tests. No access for management, member, guest or downward View As. This route and page are not implemented by this draft.

## Ownership and dependency order
ChatGPT (draft/dashboard-operations): this plan, future shared AppSidebar/NavMain/Workspace/WorkspaceAction, Dashboard.svelte, admin/Overview.svelte owner section, System.svelte and proposed Discord Center route/controller/test. Coordinate if editing admin/Overview.svelte because both branches render through it; Hermes may not edit it. Shared CSS changes scoped to dashboard shell only, no public portal. ChatGPT owns final integration and release asset build.
Hermes (review/hermes-dashboard-operations): docs/01-phases/HERMES_DASHBOARD_OPERATIONS_REVIEW.md only for now. Following plan approval, separate implementation branch may own CommandOverview.svelte, management-only pages/components and their specific tests. No shared sidebar/theme, overview wrapper, route file, bot source, settings, or production changes without transfer of ownership.
Integration branch integration/izuna-calendar remains untouched until approved. Merge docs/plans after review, then sequentially integrate source patches based on same snapshot. No merge main. Run full diff review, tests and official asset refresh.

## Acceptance gates
1. Navigation: all existing route destinations reachable, no duplicates within a workspace, no broken links, correct effective role and View As, exact active item, keyboard focus, collapsed and mobile controls.
2. Layout: 375/768/1440px, light/dark, no horizontal page overflow, readable sidebar, focus indicators, adequate contrast, usable tables (local scroll where necessary), dialogs and forms.
3. Operations: member can reach calendar but cannot mutate; management can create/edit/cancel/publish using existing gates; owner can reach all permitted workspaces; direct forbidden routes still 403. Test guest and downward preview.
4. Data: no fabricated KPI/status; existing counts, names and activity data stay within authorized props; no new production queries without tests. Discord diagnostics must not expose secrets, even in Inertia JSON.
5. Test existing PHP suite on SQLite + MySQL, role/privacy regressions, PHP Pint, npm format/lint/types/build, browser synthetic fixture checks for each role, responsive screenshots and no browser console errors. Match tracked assets to exact integrated source. Only report tested facts.
6. Production gates unchanged: verified backup/isolated restore, APP_DEBUG=false, host sodium/PHP/docroot/migration ledger, cron validation and explicit owner approval. No live Discord calls or production changes in draft.

## Recommended delivery slices
A: navigation + member/governance clarity (existing routes, no schema changes).
B: management operational layout and form UX (Hermes detailed plan; source after approval).
C: read-only Discord Center (owner-only, no credentials or live actions).
D: combined QA, screenshot comparison, accessibility and release handoff.
