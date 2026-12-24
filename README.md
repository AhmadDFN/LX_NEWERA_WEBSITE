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
| Scrim Center V2 Phase 2B.1 | Foundation PR #49 merged; integration UI PR #60 merged; not a production release |
| Scrim Phase 2B.2 projection engine | Proposal / approval gate per project register |
| Recruitment Phase 3 | Locked pending approval |
| Controlled deployment | Implemented; latest production smoke failed |
| Security and recovery | Ongoing verification |

## Latest engineering checkpoint

Application baseline: [ee90def](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/commit/ee90def8ab7a2932d9dc94bbeede2f7815aeeadd) (23 December 2026).

- #91–92: Fonnte division mapping and verified asset revision alignment.
- #87–90: release packaging, snapshot reuse, migration gate and final-release cache fixes.
- #85: exact-revision quality gates and dependency security patch.

| Check on ee90def | Result |
| --- | --- |
| [Tests](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51272726323) | PASS |
| [Linter](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51272726288) | PASS |
| [Dependency audit](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51272727399) | PASS |
| [Calendar browser QA](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51272726298) | PASS |
| [Deployment dry-run](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51273618395) | PASS |
| [Latest production deployment](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51273795532) | FAIL — smoke and rollback safeguard steps |

A green build or merged PR does not establish production acceptance. The active production revision and rollback outcome must be independently verified. These results describe the application baseline, not a fresh test of this documentation commit.

Direct verification of the live site at `luxuryelite.web.id` returned HTTP 200 on `/`, `/roster`, `/login` and `/lx-build/release.json`, with the release marker at `ee90def8ab7a2932d9dc94bbeede2f7815aeeadd` and the Fonnte settings UI present in the served `System` bundle. The workflow's 403 smoke responses came from the GitHub-hosted runner, so the failed smoke and rollback safeguard remain a separate deployment-pipeline issue, not evidence of a failed activation.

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

1. Investigate the failed production smoke and rollback safeguard; verify active release and recovery state before another deployment.
2. Keep the Fonnte group catalogue and division targets under periodic review; no repeat sends are needed for the accepted test.
3. Continue Scrim Center V2 through the existing integration lane and approved subphases.
4. Close outstanding security, recovery and authenticated management acceptance checks.

## Project governance

Start with [LX Project State](docs/LX_PROJECT_STATE.md), [AGENTS.md](AGENTS.md), [Domain Rules](docs/00-core/DOMAIN_RULES.md) and [Stack and Design](docs/00-core/STACK_AND_DESIGN.md). This README is a landing-page snapshot, not a replacement for the canonical project-control register or owner approval gates.

Keep secrets and private operational data out of Git. Production deployment, migrations, destructive cleanup and new feature scope require the applicable owner approval.

**Luxury Elite — LX NEW ERA**
