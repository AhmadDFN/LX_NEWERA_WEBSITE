# LX NEW ERA — Luxury Elite

Official web platform and internal operations hub for Luxury Elite esports.

**Production:** [luxuryelite.web.id](https://luxuryelite.web.id/) · **Repository:** Private · **Status snapshot:** 24 December 2026 (WIB)

## Project overview

LX NEW ERA combines the public esports portal with role-based management, roster administration, scheduling, communication integrations and controlled releases.

## Technology stack

| Layer | Technology |
| --- | --- |
| Backend | Laravel 13, PHP 8.3+ |
| Frontend | Svelte 5, Inertia.js 3, TypeScript |
| UI | Tailwind CSS 4, Bits UI, Lucide, GSAP, Lenis |
| Build | Vite 8, npm |
| Authentication | Laravel Fortify, passkeys, role-based access |
| Database | MariaDB (production), SQLite/MySQL testing |
| Quality | Pest 4, Pint, ESLint, Prettier, svelte-check |
| Operations | GitHub Actions, Hostinger, Discord, Fonnte WhatsApp |

## Development status

| Module | Status |
| --- | --- |
| ASTRA-CORE public portal and roster | Implemented on main |
| LX ALLIANCE / RAPS POINT | Merged |
| LX NEXUS | Merged |
| LX SHIELD | Merged; runtime controls require verification |
| Roster, teams, staff, XLSX import | Implemented on main |
| Management and superadmin, content, accounts, activity logs | Implemented on main |
| Calendar Phase 2A and Discord sync | Implemented on main |
| Fonnte WhatsApp and division group mapping | Merged in #91; production acceptance verified 23 December 2026 |
| Scrim Center V2 Phase 2B | Foundation #49, projection engine #59 and linked calendar UI #60 merged to the integration lane; integrated to main in #96 and deployed in release `ed50ca8` with forward-only Scrim migrations |
| Recruitment Phase 3 | Locked pending approval |
| Controlled deployment | Implemented; smoke and rollback safeguard verified 24 December 2026 |
| Security and recovery | Ongoing verification |

## Latest engineering checkpoint

Application baseline: [ed50ca8](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/commit/ed50ca84e94752f0ea46365efb8ad3b2b0ea5305) (24 December 2026).

- #96: integrated Phase 2B Scrim candidate onto main (source merge + official asset refresh).
- #95: host-side smoke execution and rollback-safeguard secret fix.
- #94: `spomky-labs/pki-framework` 1.6.5 lock bump for PKSA-5fcg-ymjr-sx1z.
- #91–93: Fonnte division mapping, asset revision alignment and production acceptance.

| Check on ed50ca8 | Result |
| --- | --- |
| [Tests](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51636367183) | PASS |
| [Linter](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51636367178) | PASS |
| [Dependency audit](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51636367166) | PASS |
| [Calendar browser QA](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51636367110) | PASS |
| [Deployment dry-run](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51636837683) | PASS |
| [Latest production deployment](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51637071484) | PASS — deploy, forward-only migrations, smoke |

A green build or merged PR does not establish production acceptance. The active production revision and rollback outcome must be independently verified. These results describe the application baseline, not a fresh test of this documentation commit.

Direct verification after the release reported the public marker at `ed50ca84e94752f0ea46365efb8ad3b2b0ea5305`, HTTP 200 on `/`, `/roster`, `/login` and `/lx-build/release.json`, the Fonnte settings UI in the served `System` bundle, and the Scrim schedule drawer in the served `Calendar/Index` bundle. Production `migrate:status` shows both `2026_12_11_000001_create_scrim_domain_tables` and `2026_12_19_125609_add_scrim_schedule_times_to_scrim_matches` as Ran in batch 8, with `scrim_matches`, `scrim_games` and `scrim_maps` present; `route:list --path=scrims` returns the two expected management routes. Earlier 403 smoke responses came from GitHub-hosted runner IPs, so the smoke job now runs the unchanged script over the approved SSH channel from the hosting host.

## Local development

Use an isolated local database and local environment configuration. Never use production credentials or run destructive migrations against production.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure the local database in .env (create the SQLite file first if using SQLite), then:

```bash
php artisan migrate
npm ci
npm run build
composer dev
```

Quality checks:

```bash
composer ci:check
npm run build
composer audit --locked
```

## Repository map

| Path | Purpose |
| --- | --- |
| app/ | Controllers, models, services and middleware |
| resources/ | Svelte frontend and styling |
| routes/ | Application and API routes |
| database/ | Migrations, factories and seeders |
| tests/ | Automated tests |
| scripts/ | Release and operational tooling |
| .github/workflows/ | CI/CD workflows |
| docs/ | Project control, contracts and technical references |

## Next priorities

1. Setujui rencana sub-fase 2B.4 (`docs/superpowers/plans/2026-12-25-phase-2b-4-negotiation-board-builder.md`) untuk negotiation board + Scrim builder, lalu lanjut ke results/media dan Discord manual sesuai urutan owner.
2. Keep the Fonnte group catalogue and division targets under periodic review; no repeat sends are needed for the accepted test.
3. Putuskan Discord closeout: verifikasi manual 3 channel target atau buat ulang/perbarui binding webhook (lihat `docs/01-phases/PHASE_2B_ACCEPTANCE_EVIDENCE.md`).
4. Close outstanding security, recovery and authenticated management acceptance checks.

## Project governance

Start with [LX Project State](docs/LX_PROJECT_STATE.md), [AGENTS.md](AGENTS.md), [Domain Rules](docs/00-core/DOMAIN_RULES.md) and [Stack and Design](docs/00-core/STACK_AND_DESIGN.md). This README is a landing-page snapshot, not a replacement for the canonical project-control register or owner approval gates.

Keep secrets and private operational data out of Git. Production deployment, migrations, destructive cleanup and new feature scope require the applicable owner approval.

**Luxury Elite — LX NEW ERA**
