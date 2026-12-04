# Phase 1A Public Portal Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver a public Luxury Elite portal with a persistent HUD shell, verified/empty-state landing content, and privacy-safe six-category roster.

**Architecture:** Keep Laravel controllers and named routes responsible for public page data; render through the existing Inertia Svelte entrypoint under `resources/js/pages`. Add a dedicated public persistent Svelte layout with Lenis/GSAP lifecycle ownership, and keep motion helpers local to that shell and roster view. Do not introduce persistence/database migrations as part of Part 1A; use existing available content only and explicit empty states where structured live data does not exist.

**Tech Stack:** Laravel 13, PHP 8.3+, Inertia.js Svelte 3, Svelte 5 Runes, Vite, Tailwind CSS v4, GSAP (ScrollTrigger + Flip), Lenis, Pest.

**Spec:** `docs/01-phases/PHASE_1_PUBLIC_AND_ROSTER.md`, constrained by `docs/00-core/STACK_AND_DESIGN.md`, `docs/00-core/DOMAIN_RULES.md`, and `AGENTS.md`.

## Global Constraints

- Use Laravel 13 (PHP 8.3+), MySQL/MariaDB, Inertia.js and Svelte 5 Runes.
- Tailwind CSS v4 tokens belong in `resources/css/app.css` under `@theme`; do not use Tailwind CDN.
- Canvas `#020612`; surfaces `#090b10` and `#111625`; cyan interaction, gold prestige; Instrument Sans for heading/body.
- Lenis uses `lerp: 0.09`, `smoothWheel: true`, synchronized to `ScrollTrigger.update` and `gsap.ticker`.
- Tactical Impact begins at `y: 44, scale: 0.82, opacity: 0` and resolves with `back.out(1.4)`; reveals animate only `transform`, `opacity`, `clip-path`, with `0.06s` stagger.
- GSAP work is scoped with `gsap.context()` in `onMount`, reverted on unmount; honor `prefers-reduced-motion` and keep content visible without animation.
- Public props must exclude UID, location, vehicle specialties, Ladies marker, contacts, internal role/competitive and team-placement data. Publish IGN/photo only with `publish_consent = true`.
- Roster includes only `player_profiles.status = 'active'`; Management uses `users.role` in `superadmin|manager|coach` and `player_profiles.title`. `title` is included only for Management. Division placement status is not assumed because the phase/domain schema does not define one.
- Portrait URLs must end in `.webp`; legacy `.png` paths are mapped to their `.webp` counterpart in props. Preserve original public PNG files because external URLs may depend on them.
- No fabricated members, achievements, sponsors, or current events. Use honest empty states.
- Production must use static Vite build; do not require a Node SSR daemon.
- Existing dependencies already include GSAP, Lenis, Tailwind v4, and `@tailwindcss/vite`; do not install packages for this work unless discovery proves a missing API dependency and user approves.

## Review Focus

- Zero consent or inactive member: omitted from public roster and preview (feature test asserts this).
- Player in multiple divisions or duplicate placements: deduplicated once in All Members, but present in each applicable division tab (feature test asserts counts and public shape).
- Internal/private profile fields: never present in serialized Inertia props (assert exact public keys and absence of private fields).
- Empty schedule, sponsor, or verified achievement source: render labeled empty state and no invented item (feature test asserts states).
- Reduced motion or destroyed layout: no hidden content or surviving GSAP/Lenis listeners after teardown (component tests or a focused manual browser check records this limitation if no DOM harness exists).

---

## File Structure

- Modify `routes/web.php`: replace public welcome closure with named public GET routes and keep authenticated routes intact.
- Create `app/Http/Controllers/Public/HomeController.php`: prepare public landing props with explicit allow-listed fields and accurate empty values.
- Create `app/Http/Controllers/Public/RosterController.php`: retrieve only consented active public profile fields, categories, and management titles; return six category datasets without private columns.
- Create focused query/model support only if required by schema; do not add migrations in Part 1A.
- Create `resources/js/layouts/public/MainLayout.svelte`: HUD nav/footer and one owned Lenis/GSAP lifecycle.
- Create `resources/js/pages/Home.svelte`: hero, community paths, roster preview, legacy/verified achievement, upcoming event and sponsor sections.
- Create `resources/js/pages/Roster/Index.svelte`: six category controls and animated roster grid.
- Modify `resources/css/app.css`: add LX semantic `@theme` tokens while preserving unrelated shadcn/application variables.
- Create/update `tests/Feature/PublicPagesTest.php`: public routes, consent/privacy projection, deduplication, states, and navigation.
- Reuse `public/images/logo-lx.png`; use existing `public/images/Pengurus/*.webp` only where identity/title and publication consent are confirmed. Frontend portrait references must use `.webp`, with `logo-lx.png` for the emblem. Preserve original PNG files in `public/images/`; they may be externally referenced.

## Task 1: Public Landing Route and Server Props

**Files:**
- Create: `app/Http/Controllers/Public/HomeController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/PublicPagesTest.php`

**Interfaces:**
- Produces `HomeController::__invoke(): \Inertia\Response`, rendering `Home` with `recruitmentOpen: bool`, nullable recruitment URL only when open, `rosterPreview: list<{ign: string, avatarUrl: ?string}>`, verified legacy/achievement entries only, upcoming events and sponsors as lists (empty if no valid current records).
- Route names: `home` (`GET /`) and `roster.index` (`GET /roster`).

- [ ] **Step 1: Write failing landing route/props tests** — assert `GET /` returns Inertia component `Home`, home route name resolves `/`, recruitment closed renders `recruitmentOpen === false` and no enabled form URL, and empty event/sponsor lists are empty.
- [ ] **Step 2: Run `php artisan test --compact tests/Feature/PublicPagesTest.php`** — confirm the new assertions fail before implementation.
- [ ] **Step 3: Implement `HomeController::__invoke()` and named route** — select only records and public fields that exist in the current schema; if no structured source exists, pass empty lists instead of hardcoded sample data. Preserve existing auth routes.
- [ ] **Step 4: Run the focused test** — expected: PASS; props contain only the defined public shape.

## Task 2: Public Roster Projection and Route

**Files:**
- Create: `app/Http/Controllers/Public/RosterController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/PublicPagesTest.php`

**Interfaces:**
- Produces `RosterController::__invoke(): \Inertia\Response`, rendering `Roster/Index` with `categories: list<{key: 'management'|'warfare'|'detonation'|'operation'|'casual'|'all', label: string}>` and `membersByCategory: Record<Category, list<{id: int|string, ign: string, avatarUrl: ?string, title?: string}>>`.
- Public member rows include active status and `publish_consent = true` criteria server-side. `title` exists only in Management rows. The All Members list is unique by player identity.

- [ ] **Step 1: Add failing feature tests** — cover six category labels, consent=false and inactive exclusion, deduplicated All Members, multi-division inclusion, title only on management, and exact safe public keys with UID/location/is_ladies/team/vehicle/contact absent.
- [ ] **Step 2: Run the focused test** — expected: FAIL on missing route/controller and privacy behavior.
- [ ] **Step 3: Implement the controller projection** — use schema-backed query joins/relationships and explicit `select()` columns only; avoid serializing Eloquent models directly. Guard each potential table with `Schema::hasTable(...)`; when required tables are absent, return all six categories with empty lists without issuing queries, plus `recruitmentOpen: false`. This enables a fully built/tested empty-state UI before Part 1B, without creating its migrations.
- [ ] **Step 4: Run the focused roster tests** — expected: PASS for all privacy, filtering, and deduplication assertions.

## Task 3: LX Theme Tokens and Persistent Public Shell

**Files:**
- Modify: `resources/css/app.css`
- Create: `resources/js/layouts/public/MainLayout.svelte`
- Create: `resources/js/components/public/SfxToggle.svelte`
- Create: `resources/js/components/public/TiltCard.svelte`
- Modify: `resources/js/app.ts`
- Test: `tests/Feature/PublicPagesTest.php` plus Svelte type/build checks.

**Interfaces:**
- Layout accepts standard Inertia page children/props and renders HUD links to `home`, `roster.index`, legacy/trophies destination (only if route exists; otherwise anchor to `#legacy`), recruitment state, and footer.
- Layout owns one Lenis instance and one Web Audio API SFX toggle (default OFF until user gesture); on mount it wires `lenis.on('scroll', ScrollTrigger.update)`, `gsap.ticker.add()` using Lenis RAF, and `gsap.ticker.lagSmoothing(0)`. On teardown remove ticker callback, destroy Lenis and close any AudioContext. Reusable cards use `gsap.quickTo()` for pointer tilt/return and respect reduced motion.

- [ ] **Step 1: Add a focused route/layout assertion** — assert public pages select the public layout and expose accessible Home/Roster nav labels.
- [ ] **Step 2: Add LX semantic tokens under `@theme`** — `--color-lx-canvas: #020612`, `--color-lx-surface: #090b10`, `--color-lx-elevated: #111625`, cyan/gold/status colors and mono label family; retain existing font and shadcn tokens.
- [ ] **Step 3: Implement `MainLayout.svelte` with Svelte 5 lifecycle and Runed/GSAP ownership** — initialize Lenis once, synchronize RAF, provide responsive nav/footer, `aria-current`/visible focus, and tear down every listener/instance.
- [ ] **Step 4: Select layout for `Home` and `Roster/Index` in `resources/js/app.ts`** — preserve auth, settings and dashboard layout behavior.
- [ ] **Step 5: Run focused tests, `npm run types:check`, and `npm run build`** — expected: pass; no new Svelte/Tailwind compile errors.

## Task 4: Landing Page Content and Motion

**Files:**
- Create: `resources/js/pages/Home.svelte`
- Modify: `tests/Feature/PublicPagesTest.php`

**Interfaces:**
- `Home.svelte` consumes the `HomeController` props defined in Task 1; no fabricated fallback records.
- Sections have stable IDs: `hero`, `community`, `roster-preview`, `legacy`, `events`, `sponsors`.

- [ ] **Step 1: Add failing assertions for key page content** — hero identity/logo path, CTA open/closed label, Competitive/Trial/Casual, legacy labels, empty event/sponsor states and roster preview consent filter.
- [ ] **Step 2: Run focused feature test** — expected: FAIL before page implementation.
- [ ] **Step 3: Implement responsive `Home.svelte`** — logo at `/images/logo-lx.png`; use Tactical Impact on a dedicated wrapper (`y: 44`, `scale: 0.82`, `opacity: 0`, `back.out(1.4)`), then restore static visibility; use approved existing WebP portraits only for consented records. Empty states are visually intentional and explicit.
- [ ] **Step 4: Add GSAP lifecycle and reduced-motion branch** — scoped `gsap.context()` in `onMount`, cleanup with `revert()`, no delayed/invisible content under reduced motion.
- [ ] **Step 5: Run focused tests, type check, and production build** — expected: pass.

## Task 5: Six-Category Roster and GSAP Flip

**Files:**
- Create: `resources/js/pages/Roster/Index.svelte`
- Modify: `tests/Feature/PublicPagesTest.php`

**Interfaces:**
- `Roster/Index.svelte` consumes `categories` and `membersByCategory` from `RosterController`.
- Uses a `$state` selected category; changes filter the displayed members; `Flip` animates layout changes within a `gsap.context()` scoped to the roster grid.

- [ ] **Step 1: Add failing assertions for six controls and initial category** — verify all category labels and accessible selected state.
- [ ] **Step 2: Implement roster grid and category state** — use semantic buttons, keyboard support, stable keys, privacy-safe card fields, alt text and honest no-members state.
- [ ] **Step 3: Add GSAP Flip transition** — register/import `Flip` plugin; capture state before category update and animate only transform/opacity behavior; on reduced motion update immediately without animation. Avoid animating unsupported clip-path properties through Flip.
- [ ] **Step 4: Run focused route tests, `npm run types:check`, and `npm run build`** — expected: pass with no compile warnings introduced.
- [ ] **Step 5: Browser-check desktop and mobile** — verify nav and filter keyboard operation, no horizontal overflow, layout persistence across Inertia navigation, image loading, and motion cleanup on navigation.

## Task 6: Production Asset Reference Audit

**Files:**
- Verify only: `public/images/Pengurus/*.webp` and `public/images/logo-lx.png`

- [ ] **Step 1: Verify all frontend photo references use `.webp` and the emblem uses `logo-lx.png`.**
- [ ] **Step 2: Preserve original PNG files because they are tracked public URLs and may be externally consumed.**
- [ ] **Step 3: Run asset listing and `git diff --check`; expected: original assets remain and there are no frontend references to full-size portrait PNGs.**

## Final Verification

- Run `php artisan test` and `npm run build`; also run `npm run types:check`.
- Confirm public Inertia props contain no internal domain fields and no fabricated event/sponsor/achievement rows.
- Confirm static assets resolve from `public/images/` and final diff is limited to Part 1A, tests, and its plan/documentation.
- Do not implement Part 1B migrations/auth/admin, schedule/RSVP, or recruitment form in this phase.
