# Production Readiness Master — Luxury Elite (LX) New Era Website

> Dokumen ini adalah checklist produksi yang diperbarui saat pekerjaan berlangsung.
> Setiap gate memiliki status PASS/FAIL/PENDING dengan evidence aktual.
> Jangan menandai PASS tanpa bukti verifikasi.

## Checkpoint Saat Ini

| Item | Nilai |
|---|---|
| Kandidat branch | `feat/dashboard-lx-v63` |
| Kandidat SHA | `a796b085796c35e7fd02208ae8e75b7d4a26b27a` (CI-verified release assets, all 6 CI jobs PASS) |
| Main baseline | `6f432eacedfbea8d1e24b2f35ec1120ca01839c3` |
| Commits ahead of main | 8 |
| PR | [#15](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/pull/15) — open, mergeable=true, clean |
| Release revision | `86f7fc9` (source assets were built from) |
| Tanggal verifikasi | 2026-12-07 |

## Phase A — Dashboard Acceptance

### Visual acceptance

| Gate | Status | Evidence |
|---|---|---|
| Superadmin dashboard | PASS | 65 screenshot QA, 3 role × 5 viewport, status 200 |
| Management dashboard | PASS | Donut chart, KPI cards, activity feed, View As controls |
| Member dashboard | PASS | Member center dengan kartu akses cepat |
| Sidebar navigation | PASS | Active state cyan pill, grouped sections |
| Floating View As controls | PASS | Top-right pill, role transition berfungsi |
| Glass panel design | PASS | Translucent dark panels, gold+cyan palette |
| Mobile navigation drawer | PASS | SidebarTrigger di header, drawer drawer berfungsi |
| Responsive 1440/1280/768/390/375 | PASS | Zero horizontal overflow di semua viewport |
| Reduced motion | PASS | GSAP skip, CSS media query |
| Keyboard navigation | PASS | Focus-visible styles, tabbable elements |

### Minor visual polish (non-blocking)

1. Card description alignment tidak konsisten di grid rows.
2. Zero-data sections (divisi placement) ditampilkan sebagai filled content, bukan empty state.
3. Touch target View As pills ~28-32px (rekomendasi 44px).
4. Mixed ID/EN language labels di beberapa kartu.

### Functional acceptance

| Gate | Status | Evidence |
|---|---|---|
| Authorization (3 roles) | PASS | Pest: 93 passed, 2 skipped, 878 assertions |
| View As transitions | PASS | QA results.json: status 200 semua role |
| Direct URL authorization | PASS | Unauthenticated /management → redirect /login |
| Public roster consent | PASS | Pest PublicPagesTest |
| Excel import | PASS | Pest OperationsTest |
| Password confirmation | PASS | Pest PasswordConfirmationTest |

## Phase B — Quality and Security

### Quality checks

| Gate | Status | Evidence |
|---|---|---|
| Prettier | PASS | `npm run format:check` — all files use Prettier code style |
| ESLint | PASS | `npm run lint:check` — no errors |
| svelte-check | PASS | 0 errors, 0 warnings |
| Pint | PASS | `php vendor/bin/pint --test` — passed |
| Pest | PASS | 93 passed, 2 skipped, 878 assertions |
| npm build | PASS | Vite build sukses, 4762 modules |
| npm audit | PASS | 0 vulnerabilities |
| composer audit | PASS | No security vulnerability advisories found |

### Security review

| Gate | Status | Evidence |
|---|---|---|
| Authorization regressions | PASS | No PHP/backend changes in diff. Frontend only gates navigation; server-side middleware + policy unchanged. |
| Privilege escalation | PASS | MemberManagementPolicy::permits() enforces role boundaries. View As uses `abort_unless($target->level() < effective()->level(), 403)`. |
| CSRF protection | PASS | No backend route changes. All POST/PUT/DELETE use Inertia Link (CSRF via @csrf/middleware). |
| XSS | PASS | 0 `{@html}` occurrences in Svelte diff. All output escaped by default. |
| Input validation | PASS | No backend validation changes. AccountController::validated() has field whitelist + prohibited fields. |
| File upload validation | PASS | No upload code changes in diff. Existing avatar validation unchanged. |
| Private storage exposure | PASS | No storage route changes. LX_PRIVATE_STORAGE_PATH config unchanged. |
| Session handling | PASS | No session/View As backend changes. ViewAsController unchanged. |
| Audit integrity | PASS | No ActivityLogger changes. Audit scope enforced server-side. |
| Privacy/consent | PASS | No roster/consent code changes. publish_consent filter unchanged. |
| Mass assignment | PASS | forceFill uses validated data + explicit role. `profile`/`pathway` prohibited. |
| SQL injection | PASS | All raw queries parameterized. `$column` in FortifyServiceProvider hardcoded ('email'/'username'). |

## Phase C — Build and GitHub Delivery

| Gate | Status | Evidence |
|---|---|---|
| Source commit | PASS | `38def6c` — hanya docs + build artifacts, no source changes |
| Release bundle checksums | PASS | 52/52 files verified OK |
| CI tests | PASS | Run 47738606208 — success on 38def6c |
| CI linter | PASS | Run 47738606140 — success on 38def6c |
| PR mergeable | PASS | PR #15: mergeable=true, mergeable_state=clean |
| All 6 CI jobs | PASS | PHP 8.3 ✅ PHP 8.4 ✅ PHP 8.5 ✅ MySQL ✅ hostinger-assets ✅ linter ✅ — Run 47749589767 on `a796b08` |

## Phase D — Hostinger Development Acceptance

| Gate | Status | Evidence |
|---|---|---|
| Deployed commit | BLOCKED | No SSH/hPanel access from this session |
| PHP version | BLOCKED | No hosting access |
| MySQL engine | BLOCKED | No hosting access |
| Migration status | BLOCKED | No hosting access |
| Frontend release integrity | BLOCKED | No hosting access |
| APP_DEBUG disabled | BLOCKED | No hosting access |
| Persistent private storage | BLOCKED | No hosting access |
| HTTPS | BLOCKED | No hosting access |
| Session cookie security | BLOCKED | No hosting access |
| Avatar persistence | BLOCKED | No hosting access |

> Baseline tercatat: 11 profil, 11 consent, 11 avatar path, 11 avatar file.
> Perlu verifikasi ulang setelah akses hosting tersedia.

## Phase E — Backup and Disaster Recovery

| Gate | Status | Evidence |
|---|---|---|
| Database backup | BLOCKED | No hosting access |
| Private avatar storage backup | BLOCKED | No hosting access |
| Application release backup | BLOCKED | No hosting access |
| Restore rehearsal | BLOCKED | No hosting access |
| Recovery procedure documented | PENDING | |

## Phase F — Production Hardening

| Gate | Status | Evidence |
|---|---|---|
| Document-root isolation | BLOCKED | Needs hosting verification |
| Database permissions | BLOCKED | Needs hosting verification |
| HTTPS certificate | BLOCKED | Needs hosting verification |
| Session/cookie security | BLOCKED | Needs hosting verification |
| MFA enrollment | PENDING | Requires owner action |
| Privacy verification | PENDING | Code-level review in progress |
| Mail delivery | BLOCKED | Needs hosting verification |
| Queue processing | BLOCKED | Needs hosting verification |
| Storage permissions | BLOCKED | Needs hosting verification |
| PHP extensions (ZIP, DOM, GD WebP) | BLOCKED | Needs hosting verification |
| Branch protection | PENDING | Needs repository governance review |

## Phase G — Independent Release Acceptance

| Gate | Status | Evidence |
|---|---|---|
| Release readiness report | IN PROGRESS | This document |
| Independent security review | PASS | Manual scan: 0 XSS, all SQL parameterized, forceFill validated, authorization enforced. Diff murni frontend. |
| Independent architecture review | PASS | Subagent max-architect: 0 critical, 4 warning (fixed), 5 info. Svelte 5 Runes, GSAP cleanup correct. |
| GO / NO-GO recommendation | PENDING | Awaiting owner visual approval |

## Phase H — Official Domain Deployment

| Gate | Status | Evidence |
|---|---|---|
| Deployment runbook | PENDING | |
| Owner production approval | BLOCKED | Requires explicit owner GO |
| DNS change | BLOCKED | Requires owner approval |
| SSL certificate | BLOCKED | Requires hosting access |
| Post-deployment verification | BLOCKED | Requires deployment completion |

## Critical Blockers

1. **No hosting access** — Phase D, E, F partially blocked. Need SSH or hPanel access to verify deployment, backup, and hardening.
2. **Owner visual approval** — PR #15 must not be merged until owner approves dashboard appearance.
3. **Independent review** — Security and architecture reviews in progress via subagents.

## Owner Action Required

1. **Visual approval** — Inspect dashboard at local preview or screenshots, approve or request changes.
2. **Hosting access** — Provide SSH key or hPanel access for Phase D/E/F verification.
3. **MFA enrollment** — Enroll superadmin and management TOTP after approval.
4. **Production approval** — Explicit GO before any DNS or deployment change.

## Next Executable Tasks

1. Incorporate subagent findings into security/architecture gates.
2. If no critical defects found, request owner visual approval for PR #15 merge.
3. After merge, verify main CI.
4. Prepare Hostinger deployment commands for owner if SSH remains unavailable.
5. Prepare backup and restore procedure documentation.
