# LX Project Control — Single Source of Truth

**Checkpoint:** 20 Desember 2026 (WIB) — update ini hanya dari register dokumentasi, bukan penetapan status produksi  
**Repository:** [AhmadDFN/LX_NEWERA_WEBSITE](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE)  
**Status:** Consolidated operational register; verified facts and recommended task assignments below. Not authorization for production, merge, destructive cleanup, new dependencies, or feature implementation beyond approved subphases.

## 0. Start here (all agents, every session)

This is the one current project-control document. Read this register FIRST, then AGENTS.md, docs/00-core/DOMAIN_RULES.md, docs/00-core/STACK_AND_DESIGN.md, and the linked contract for your assigned task. Existing dated handoffs, old issue bodies, design docs, conversation summaries and branch-specific AGENTS.md are evidence/history, not the current assignment queue. Never override a security/domain rule just because a status snapshot is newer. If evidence conflicts, stop that decision, record the discrepancy and verify the exact branch/host. Owner approval is authoritative only for the stated scope.

During review of this documentation PR, the canonical copy is on docs/lx-project-control. From ANY existing worktree, read it without checking out another branch:

    git fetch origin refs/heads/docs/lx-project-control:refs/remotes/origin/docs/lx-project-control
    git show origin/docs/lx-project-control:docs/LX_PROJECT_STATE.md

After this documentation PR is approved and merged, use origin/main instead and maintain ONLY that copy:

    git fetch origin main
    git show origin/main:docs/LX_PROJECT_STATE.md

Do not copy this file into multiple agent worktrees as independent truth. At session start report exact worktree, branch, HEAD, upstream, dirty files, operation in progress and assigned task ID. Read the live PR/CI and do not treat this timestamped snapshot as a real-time check. Fetch is safe; checkout/reset/clean/stash/pull/merge/rebase on another agent's worktree is not. Do not rerun finished missions. Update this register through a scoped documentation PR after each significant transition with evidence and next owner. A PR body may link here rather than duplicating the entire roadmap.

### Graphify — shared executable, isolated repository context

Owner direction 14 Dec: Graphify official [repository](https://github.com/Graphify-Labs/graphify), package [graphifyy](https://pypi.org/project/graphifyy/), existing Windows installation `%LOCALAPPDATA%\PPDBM-tools\graphify-0.9.130`. Version and package repository metadata verified. Do not reinstall or change dependencies. Official v0.9.130 skill bodies and eight matching reference files installed for default, aspri, backend, frontend, minsatama, minsatama-frontend, reviewer, rick, supervisor, tester and Codex (user skill directory), with mandatory local-only policy ahead of generic examples. No model/provider/9Router, PATH, hooks, cloud or gateway/session restart. Synthetic one-file AST smoke and explain passed (3 nodes/3 edges, no documents). Skill discovery in live sessions must be checked separately; filesystem read-back is not proof of runtime use.

Project separation: use `%LOCALAPPDATA%\ProjectCodeGraphs\<owner>\<repository>\<full-SHA>\graphify-out\graph.json` with explicit repo identity, source SHA, reviewed file manifest and separate source snapshot. LX owner/repo is `AhmadDFN/LX_NEWERA_WEBSITE`. PPDBM and Minsatama must use their own verified Git remote identities, with frontend as separate repo if actually distinct, never LX's graph. Existing PPDBM output must not be moved/reused without review. No global graph or merge-graphs. No assumptions about other project paths. Do not index private docs or the canonical register: read approved docs directly. Graph files and snapshots stay local and private; no Git/CI upload/deployment.

PowerShell (local only, use exact verified path):

    $env:GRAPHIFY_BACKEND = 'none'
    $g = Join-Path $env:LOCALAPPDATA 'PPDBM-tools\graphify-0.9.130\Scripts\graphify.exe'
    & $g extract $ReviewedCodeSnapshot --code-only --out $RepoShaDirectory --max-workers 2
    & $g query 'Calendar scheduling and validation' --graph $ExactGraphJson
    & $g explain 'CalendarEvent' --graph $ExactGraphJson

Verified LX initial graph: exact main application baseline `62d9614fc0917f3a658fcafaee13d9e760aa10cd`, three individually reviewed Git blobs (`app/Models/CalendarEvent.php`, `Team.php`, `Division.php`), 17 nodes, 28 edges, three source paths validated against `reviewed-source-manifest.json`; zero docs/papers/images. `explain CalendarEvent` passed. This is a deliberately limited model graph, NOT a full project graph or PR49 graph. Actual GitHub repository identities found for Minsatama: `AhmadDFN/PTSP_MINSATAMA` and `AhmadDFN/MINSATAMA_PPDB`; do not assume profile-to-repository assignment or index them without scoped review. Existing PPDBM sample output preserved; no new graph for other projects in this LX audit.

Snapshot must contain ONLY individually reviewed, approved committed source files. No entire working tree, .git, .env (including examples), credentials, tokens, keys, private/personal data even in tracked files, SQL/DB/dumps, docs/PDFs, storage, logs, private fixtures, vendor/node_modules/generated assets. Extensions/ignore patterns alone do not guarantee safety. Reject uncertain content and symlinks; compare graph source paths to approved manifest. Never use semantic extraction, label, --global, cloud, remote MCP, add, watch, auto hooks, remote fetch, database introspection, external export or Q&A memory. Don't change active worktrees. For stale graph, keep working using source/tests and build a separately reviewed snapshot when needed. Graphify is optional navigation, not a new gate or a reason to restart SCRIM-01. Skill is installed once per agent profile; fresh sessions can discover it, current sessions may require an explicit prompt. No automatic full scan. Each project register remains authoritative for work assignments.

## 1. Current baseline — deployed vs merged vs merely tested

| Surface | Verified status / evidence | Outstanding |
|---|---|---|
| main application baseline | `62d9614fc0917f3a658fcafaee13d9e760aa10cd` merge PR #54, fetch and GitHub confirmed. Tests [49261719179](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/49261719179) and linter 49261719187 passed. | Recheck HEAD after every subsequent merge. |
| ASTRA-CORE public portal / roster | Public /, /roster, /login returned 200 on 14 Dec. | Preserve existing UX; mandatory astra-core-ui skill for public UI. |
| LX ALLIANCE / RAPS POINT | PR #50 merged as e2e46cd. Local Codex handoff reports Featured Active, real desktop and mobile playback, owner physical-phone acceptance, reopening after refresh, editor/audit verified. | Do not reopen PR #51 or redo hero design without new owner request. Source of history: local b93c handoff below. |
| LX NEXUS | PR #52 merged as 902fb05520b889640198d3c99d85d7b6508ff428. Controlled frontend release at 16:37 WIB; verified 115 backend files, both frontend roots and all 57 HTTPS hashes, guest/private-path smoke. | Authorized production role smoke and feedback not yet independently closed. |
| Roster import | PR #54 merged, PR tests/browser/linter and main tests/linter pass. Public marker 74a13309937ffcd2178585b8c774177487770551, checksum d665fedd4807da14ca5c95093b7f6c34f31a0982d53eaa37d0d9b121037ad539 matches tracked main. SSH git hash-object matches both changed PHP files (RosterImportController 8dc1bd4b8bcc3d6188c09a6a69d75af1984c60e8; RosterWorkbook 2bd3ad390073a107eb09440439291a03e2ce73c3). | PRIVATE application/public/lx-build marker still 902fb055. Public entrypoint uses usePublicPath(public_html); do not infer full source SHA from either marker. Review/synchronize private assets under separate controlled approval, no DB migration; authenticated XLSX smoke via authorized user or disposable QA. |
| Phase 2A Calendar | Calendar code merged/live. Local Dec14 handoff reports Warfare private-channel Calendar Sync enabled, 3 distinct tentative scrim event bindings synced/read back, scheduler cron enabled. | Fresh read-only verification of scheduler tick, destination, binding status; no repeat posting. HB historical/operational (likely opponent team name; expansion not found) — ON HOLD only for one incomplete match schedule per handoff; not a development blocker. See historical note. Do not infer iZuna HTTP interaction flag from Calendar Sync. |
| LX SHIELD | feat/lx-shield-v1 commit in main ancestry. | No anti-devtools/bypass/prompt-injection expansion; verify actual runtime controls only when needed. |
| Scrim Center V2 | Phase 2B.1 foundation: PR #49 Draft (8f0711b). PR #60 merged ba76140 (19 Dec): linked Scrim calendar UI (management-only projection + drawer) on `integration/lx-scrim-center-v2` @ `ee782f2` base. No production release. | Next: LX-OPS-02 read-only (production access available; LX-OPS-01 recheck done, frontend alignment deferred by owner); Phase 2B.2 engine proposal still PROPOSAL ONLY. |
| Controlled deployment | PR #53 Draft e54b6df, 43 executable assertions pass in Linux run 49259614423; individual scripts improved. | End-to-end integration NOT accepted; auto-deploy remains OFF, no bootstrap, no production secret setup. |
| Production recovery/security | Physical private app root and public entrypoint verified; frontend rollback rehearsal succeeded for PR #52. Local RAPS POINT handoff reports independent archive SELECT/INSERT grants and 70 matching audit/outbox/archive digests at that earlier checkpoint. | Full scoped encrypted production DB + private storage restore rehearsal, current runtime grants/append-only distinction, current security headers, MFA/recovery, mail/queue and scheduler evidence remain open unless freshly verified. Archive DB is not proof that primary audit table is immutable. |

Production: https://luxuryelite.web.id. Hostinger Business shared hosting, PHP 8.3 web, MariaDB 12.3.4 historically. Known layout at `~/domains/luxuryelite.web.id/`: physical public_html, physical lx-app-current (no .git), historical lx-production-original-33c495f. public_html/index.php resolves lx-app-current and calls usePublicPath(__DIR__). Dedicated authorized SSH alias lx-prod; use trusted pinned host key and approved host connection, not unrelated credentials. Domain SSH timed out previously; approved hosting IP path worked with strict checking. No secrets in this document. Do not assume hPanel historical Git deployment record is the live release. Auto-deploy OFF last checked before PR52 release; reverify if needed. Never convert physical layout or edit DNS/grants/config/cron without distinct approval. Never use migrate:fresh, db:wipe or migrate:rollback on LX production.

## 2. Active tasks — TWO primary lanes (owner direction, 14 Dec)

ChatGPT = project control, review, QA, specifications, documentation, CI/CD review/continuation and release coordination. Codex = primary Scrim implementation engineer. Hermes and Copilot receive no new assignments; retain their existing evidence and worktrees. ChatGPT must not take over an active Hermes branch until ownership/dirty state is reconciled; pipeline work is independent of Scrim. Owner approval gates remain unchanged.

| ID | Priority / owner | Status | Next deliverable / completion gate |
|---|---|---|---|
| LX-CTRL-01 | P0 ChatGPT | This consolidation | Canonical register + AGENTS entrypoint, reviewed documentation PR. No app/runtime changes. |
| LX-SCRIM-01 | P0 Codex | IN PROGRESS, integration | Finish existing local merge of exact main 62d9614 into codex/scrim-nexus-sync, review staged tree, validate and publish a scoped integration PR to integration/lx-scrim-center-v2. Do not silently commit/merge another agent's work. |
| LX-SCRIM-02 | P1 Codex | BLOCKED on SCRIM-01 | Update existing PR #49 foundation against refreshed integration; verify migrations/policies/SQLite+MySQL and assets, independent review. No duplicate foundation branch. |
| LX-SCRIM-03 | P1 Codex | PROPOSAL ONLY | Calendar Projection Engine Phase 2B.2: publish reviewed proposal from local 12bb plan; obtain owner subphase approval before writing implementation code. |
| LX-SCRIM-04 | P1 ChatGPT | **MERGED** (19 Dec 2026, PR #60 → ba76140, acting Lead) | Closed: review complete (approve), CI exact-head green, UI merged to integration. Next: regression via LX-SCRIM-05. |
| LX-SCRIM-05 | P1 ChatGPT | **PASS** (19 Dec 2026, acting Lead) | Regression QA on integrated candidate ba76140: full suite 201 passed/3 skipped/2158 assertions, quality green, CI browser green on identical tree (76ea2ba). Local browser re-run blocked by harness only; no source changes. |
| LX-DEPLOY-01 | P0 ChatGPT | **MERGED** (20 Dec 2026, PR #53 → 61c8bf8, acting Lead) | Owner handoff + blanket GO (20 Dec); Draft marked ready with CI green at e54b6df (ci 8.3/8.4/8.5, quality, mysql, logic-tests, hostinger-assets) and merged as 61c8bf8. Workflow stays inactive (workflow_dispatch-only, no deploy, no secrets). Still blocked: bootstrap_release_layout.sh approval, Environment required-reviewers verification, separate production GO. |
| LX-OPS-01 | P0 ChatGPT | PARTIAL (19 Dec 2026) | Recheck read-only: public 74a1330/d665fedd... and private 902fb055/282455d0... match; PHP blobs match main (RosterWorkbook 2bd3ad39..., RosterImportController 8dc1bd4b...). Parity NOT met: private build 902fb055 vs public 74a1330 (46 of 57 asset entries differ; manifest.json differs). Owner deferred frontend-only alignment to later (19 Dec). Import smoke pending (authorized user/disposable QA + GO). No production mutation. |
| LX-OPS-02 | P0 ChatGPT / owner | PASS (19 Dec 2026) | Scheduler tick CONFIRMED via ~/.logs/cronjob_*: lx:calendar-sync-discord every minute (latest 19 Dec 17:19:02, 1s DONE); audit outbox publisher delivered 0/deferred 0/conflicts 0/pending 0 (17:15). Earlier 17 Dec PDO 2002 socket in ScheduleRunCommand was transient; failed_jobs 0. 3 webhook bindings verified live: warfare/detonation/operation -> channels 1579943019225030666/1579943013080109197/1579943030960693308 di guild 1370346992018133082 (name iZuna). Discord permissions: N/A (tidak ada VPS, iZuna disabled; webhook sudah terverifikasi). HB historical/operational only (likely opponent team name; not a dev/deployment blocker); see historical note. No production mutation. 20 Dec: LX_AUDIT_DB_* verified wired in prod .env (all 5 set) and audit connection OK to u925451093_lx_audit_prod (MariaDB 12.3.4, 1 table activity_log_archive, grants SELECT+INSERT only). |
| LX-OPS-03 | P1 ChatGPT | PARTIAL (19 Dec 2026) | Management handbook updated (PR #67: PR54 preview fields incl. consent + PR60 scrim/drawer); management feedback/reproducible issues pending. |
| LX-SEC-01 | P0 ChatGPT/owner | IN PROGRESS — recovery rehearsal PASS; initial header remediation APPLIED (20 Dec 2026) | 20 Dec acting Lead: Hostinger public_html/.htaccess backed up as .htaccess.bak-20261220-155704 (original SHA-256 8c7356f0…); applied HSTS max-age=300, unset X-Powered-By, CSP `default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; frame-src https://www.tiktok.com; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'; upgrade-insecure-requests`. Live `/` and `/login` both HTTP 200, new CSP and HSTS served, X-Powered-By absent; nosniff/referrer remain. Source templates: no inline script tags. Browser GUI smoke was attempted but blocked by local browser profile lock and harness `ModuleNotFoundError: agent_helpers`; response-header verification passed, visual/CSP console verification remains BLOCKED. Restore rehearsal PASS: disposable DB, mysqldump→restore, 26/26 tables, 368 rows, checksums identical, same MariaDB engine, DB deleted and temp creds removed. Snapshot-archive restore still untested. Backup/live SHA and detailed evidence in LX-SEC-01 note below. |
| LX-DEP-01 | P2 ChatGPT | REVIEWED (19 Dec 2026), no merge | 9 open Dependabot PRs: npm #7/#6/#5/#4 CI green but major bumps (QA before merge); composer #58/#57/#48 fail browser/hostinger-assets (likely infra; rerun); #11 actions group failing (audit/browser/hostinger/release-assets); #3 eslint/js 10 failing ci/mysql/quality. Changelog risk by major/minor. No merges without owner GO. |
| LX-CLEAN-01 | P2 ChatGPT | INVENTORY/PLAN (19 Dec 2026) | Captured: 20 open PRs (9 dependabot, 11 owner drafts incl. #53/#34/#33/#32/#31/#30/#28/#27/#26/#24/#23), worktree inventory (registered + scratch + copilot + D:/Luxury Elite), 1 stash preserved (PR12 formatting), no destructive cleanup. Awaiting owner releases and ignored/private data review before retirement. |
| LX-FUTURE-01 | Later | LOCKED | Phase 3 recruitment pipeline, further ASTRA/public redesign, Scrim result/media/Discord slices only at approved sequence. |

Owner decides subphase plan, merge and production GO.

**Acting Project Lead (19–26 Desember 2026, arah owner, sementara):** Hermes mencakup review dan merge PR ke `integration/lx-scrim-center-v2` saja; keputusan formal, produksi GO, dan pergeseran lane lain tetap milik owner (ChatGPT) dan boleh dicabut kapan saja. Pemberian lane baru hanya lewat register ini. ChatGPT coordinates/reviews/integrates/releases, owns QA and CI/CD coordination; Codex implements Scrim on existing branch. Hermes/Copilot historical assignments are paused; do not duplicate or overwrite their work. This revised assignment supersedes outdated Issue #41 lane ownership (Hermes backend, ChatGPT UI), not its product contract. No duplicate task assignment. Do not give agents credentials in a prompt. No agent claims a deployment merely from main or CI.

## 3. Exact Codex resume order (do not restart Phase 2B)

Reconciliation accepted: independent check confirmed HEAD 40eafa3, MERGE_HEAD 62d9614, 152 staged, 0 unstaged/untracked/unmerged; unstaged diff --check exit 0, staged check exit 2 on inherited whitespace. Staged runtime tree differs from MERGE_HEAD in ZERO files across app, bootstrap, config, database, routes, resources, public, dependencies, workflows, tests and scripts. Only AGENTS/docs/fixtures differ. Proceed with review/tests/commit/push/targeted integration PR; no need to stop again over this known whitespace. No manual edit of generated assets. Actual CI still required.

Current existing worktrees (iRzellA Windows):
- Sync: `C:\Users\ASUS\.codex\worktrees\scrim-nexus-sync\LX_NEWERA_WEBSITE`, branch codex/scrim-nexus-sync, HEAD 40eafa37b53dd42a4792e334b3f329f470b486a7, MERGE_HEAD 62d9614fc0917f3a658fcafaee13d9e760aa10cd. 152 staged files, 5,978 insertions/1,089 deletions, no unresolved conflict paths; no unstaged changes observed. It is an upstream merge, not 152 new Scrim feature edits. git diff --cached --check exits 2 on inherited Markdown whitespace and generated assets; do not hand-edit compiled assets or reformat unrelated docs.
- Foundation: `C:\Users\ASUS\.codex\worktrees\12bb\LX_NEWERA_WEBSITE`, branch feat/codex-scrim-v2-foundation, HEAD 8f0711b867cab411a9a366f35d436048c3051c76, PR #49 targets integration/lx-scrim-center-v2. 24 untracked entries (22 local skill directories, skills-lock.json, and Phase 2B.2 proposal); no tracked changes. Preserve all; do not stage skills or lock indiscriminately.

Resume:
1. Read canonical state and AGENTS; inspect git status, MERGE_HEAD, git diff --cached, git diff --check, git ls-files -u, exact main/integration SHAs. Compare staged tree with both parents. Verify intended merge scope; no unrelated changes, no secrets. If state changed since audit, stop and reconcile. Do NOT run git reset/merge --abort or create another sync worktree by default.
2. Complete and test the reviewed integration merge in that existing sync worktree (agent's own task), push only its named branch after review. Open/update PR targeting integration/lx-scrim-center-v2, NOT main. Keep current PR49 as separate foundation. Integration owner reviews/merges; no force push.
3. Refresh PR49 branch with the newly accepted integration baseline through safe reviewed merge, preserving its 15 ahead commits and plan. Run focused Phase2B tests, existing Calendar/RBAC/consent regression, full PHP+MySQL and quality. Resolve stale Hostinger-assets gate only with the official exact source CI artifact after source integration. Do not disable gates. Previous run 48824805050 failed asset gate; code tests were reported passed. Browser gate and official asset refresh are not optional for final integrated candidate.
4. Local proposal `docs/superpowers/plans/2026-12-14-phase-2b-2-calendar-projection-engine.md` was read and is still PROPOSAL ONLY. Preserve/publish reviewed plan in appropriate branch. After foundation acceptance and explicit owner plan approval, implement Phase 2B.2 engine in bounded task branch against integration. Do not begin UI/results/media/Discord implementation prematurely.
5. Return exact SHA(s), branch, PR(s), changed files, tests/logs, remaining blockers and recommended next task ID. Do not claim approval or merge yourself without authorization.

### Phase 2B contract and current proposal (consolidated)

Authoritative detailed contract: [PHASE_2B_SCRIM_CENTER_V2_CONTRACT.md](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/blob/integration/lx-scrim-center-v2/docs/01-phases/PHASE_2B_SCRIM_CENTER_V2_CONTRACT.md). Owner requirements: docs/01-phases/SCRIM_CENTER_V2_OWNER_REQUIREMENTS.md (main). Earlier wording permits override; latest contract/proposal locks default Open Room +15 minutes (no override until owner separately confirms). Use this conservative rule.

- Calendar is projection, never second independently editable match record. Unscheduled BID/NEGOTIABLE no arbitrary event. Scheduled match at most one nullable unique Calendar event link. Preserve unlinked Calendar V1 events and current manual Discord behavior.
- Asia/Jakarta input/render, UTC persistence, start = room +15 including midnight/year rollover. Active team must match supported division (proposal requirement; confirm exact schema before coding). Reject invalid transition and overlapping scheduled same-team scrims; distinct teams may overlap. Contract does not assert conflict for unassigned teams.
- Transaction locks match/team/Calendar in consistent order, optimistic version, validate original/effective role + current MFA proof, create/update exactly one linked event, increment version and sanitized audit in same transaction. Stale/concurrent/failure cases roll back fully, never duplicate projection. Cancel keeps match/history and projection consistent; no hard deletion. Linked Calendar V1 edits cannot diverge; missing table fails closed.
- Member safe projection only; contacts, negotiation/private room notes and media excluded from member/Calendar/Discord/audit. No live messages, no external side effects, no real schedule import in engine.
- Test matrix: UTC/WIB round-trip and midnight/year boundary; create/reschedule/idempotency; injected failures at each write/audit; stale/concurrent/same vs different team; mismatched/inactive team and transitions; schema missing; guest/member/Management/Superadmin/View As/MFA; privacy; V1 regression/linked edit rejection; no Discord call; SQLite and disposable MySQL; quality and verified artifact.
- Later sequence: NEXUS negotiation/build/detail/multi-event calendar UI, match result semantics, private media, manual Discord separately. Warfare fixed BO2 = both games on same map reversed sides; odd best-of ends at majority; fixed N plays all. Map fixture from PR #47 contains approved 14 Warfare maps: Ascension, Cracked, Threshold, Trench Lines, Trainwreck, Cyclone, Fault, Aftershock, Zenith Port, The Mog, Coliseum, Monument, Knife Edge, Shafted. No invented thumbnails, Detonation/Operation pool requires verification/approval. UI division colors Warfare green, Detonation red, Operation blue; retain LX NEXUS shell, responsive/accessibility. No fake live roster/results, synthetic QA only.

## 4. CI/CD handoff to ChatGPT (PR #53; previous Hermes work preserved)

Branch docs/lx-controlled-deployment, worktree D:\Luxury Elite\LX_NEWERA_WEBSITE, HEAD e54b6df58ff1927dc7809009643c80b9394e67ed at audit, clean. [PR #53](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/pull/53). Linux [CI](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/49259614423) 43 PASS/0 FAIL/0 SKIP; app CI and linter green. This is NOT end-to-end workflow acceptance.

Remaining P0: duplicate snapshot vs deploy txid; LX_BASE vs REMOTE_ROOT; missing actual CI artifact download before verify; package shape vs extractor/RELEASE_INFO; manual rollback must accept existing txid; smoke rollback environment secrets/authorization; bootstrap cannot assume Git metadata; domain-scoped root. Correct pr:browser check partition and trusted exact CI run/attempt identity; use artifact/source checksums appropriately, pin SSH host key, maintain actual locks and fail closed if missing; verify public/private consistency and real migration inventory (not just mocked count) before reopening. Test end-to-end exact job sequence from verify to snapshot/deploy/smoke/rollback, including failure after activation, no-op, reactivation, invalid checksum, denied approval, stale CI, real encrypted backup format, migration failure. No architecture expansion. Validate GitHub plan/Environment restrictions; no production secrets or bootstrap. Preserve physical layout. Manual PR52 deployment proved additive hashed asset upload followed by manifest swaps retaining old chunks; prefer that scoped path for frontend-only releases, not full application bootstrap.

## 5. Worktree inventory (read-only snapshot)

All 32 registered worktrees checked via git status and ancestry on iRzellA. 9 have local changes, 23 clean (tracked/untracked only; ignored files/processes not inspected). 1 merge in progress, no unresolved paths observed. Ahead/behind refers to origin/main at 62d9614. 'Historical' means no active assignment, NOT permission to remove. Ancestor means Git history included, not every feature still behaves identically. Unique commits or worktree changes must be preserved.

Path roots:
- R = D:/Luxury Elite
- C = C:/Users/ASUS/.codex/worktrees
- P = D:/.copilot/repos/copilot-worktrees/LX_NEWERA_WEBSITE

| Path | Branch / HEAD | Behind/Ahead | Tracked/Untracked | Disposition |
|---|---|---:|---:|---|
| R/LX_NEWERA_WEBSITE | docs/lx-controlled-deployment e54b6df | 10/8 | 0/0 | PRESERVE: previous Hermes pipeline, handoff required |
| C/12bb/LX_NEWERA_WEBSITE | feat/codex-scrim-v2-foundation 8f0711b | 43/15 | 0/24 | ACTIVE Codex foundation + proposal; preserve skills |
| C/b93c/LX_NEWERA_WEBSITE | feat/lx-alliance-launch 804c232 | 11/0 | 1/2 | HOLD: local Phase2A edit + 2 new handoffs; owner save approved sanitized docs separately |
| C/lx-roster-import/LX_NEWERA_WEBSITE | codex/roster-import a0b1304 | 1/0 | 0/1 | HOLD: merged PR54, preserve local 2026-12-14-roster-import plan |
| C/pr50-evidence/LX_NEWERA_WEBSITE | codex/pr50-stage1-evidence d225488 | 270/4 | 0/0 | EVIDENCE only; unrelated history, preserve |
| C/scrim-nexus-sync/LX_NEWERA_WEBSITE | codex/scrim-nexus-sync 40eafa3 | 43/12 | 152/0 | ACTIVE merge in progress; preserve |
| P/ahmaddfn-crispy-bassoon | ahmaddfn-crispy-bassoon b73d3f6 | 170/0 | 0/0 | Historical |
| P/ahmaddfn-laughing-invention | ahmaddfn-production-database-fix 96ff48e | 222/4 | 0/0 | EVIDENCE unique migration/repair history; compare patches first |
| P/ahmaddfn-literate-eureka | ahmaddfn-feat/copilot-calendar-dashboard-qa a19f73d | 62/0 | 0/0 | Historical |
| P/ahmaddfn-supreme-broccoli | ahmaddfn-lx-nexus-operational-qa 20baa8c | 7/0 | 0/0 | Historical QA |
| P/copilot-prewarm-friendly-tribble | detached e2e46cd | 10/0 | 0/0 | Historical |
| R/LX-avatar-editor | feat/avatar-editor 5f88f35 | 171/0 | 0/0 | Historical |
| R/LX-calendar | feat/lx-calendar b73d3f6 | 170/0 | 6/4 | HOLD old interrupted Calendar changes; compare individually, never push over cloud branch |
| R/LX-dashboard-account-ux | feat/dashboard-account-ux 5438f2f | 88/0 | 0/0 | Historical; remote head differs, already ancestor |
| R/LX-dashboard-operations-draft | draft/dashboard-operations 530ac8f | 93/0 | 0/0 | Historical |
| R/LX-dashboard-operations-integration | integration/dashboard-operations 76e40af | 89/0 | 0/0 | Historical |
| R/LX-dashboard-preview-5e122c7 | detached 5e122c7 | 194/0 | 0/3 | HOLD QA probe/seed/log; do not upload sensitive data |
| R/LX-dashboard-preview-8b8ad4c | detached 82cd6aa | 209/0 | 0/1 | HOLD QA artifacts |
| R/LX-dashboard-preview-91f2fb5 | detached 91f2fb5 | 206/0 | 0/1 | HOLD QA artifacts |
| R/LX-hermes-calendar-fix | fix/hermes-calendar-hardening 09dd7a3 | 120/0 | 0/0 | Historical |
| R/LX-hermes-calendar-review | detached 07c9f94 | 121/0 | 0/0 | Historical |
| R/LX-hermes-dashboard-review | review/hermes-dashboard-operations c7ba6a8 | 107/0 | 0/0 | Historical |
| R/LX-hermes-management-ux | feat/hermes-management-ux 7083a91 | 106/0 | 0/0 | Historical |
| R/LX-hermes-roster-import | feat/hermes-roster-import-ux a20ccf7 | 89/0 | 0/0 | Historical |
| R/LX-integrated-release | integration/dashboard-personal-release c1d707f | 174/0 | 0/0 | Historical |
| R/LX-izuna-center-v2 | integration/lx-operations-release 33c495f | 48/0 | 0/1 | HOLD untracked Python cache; owner review |
| R/LX-izuna-integration | integration/izuna-calendar 5341f11 | 108/0 | 0/0 | Historical |
| R/LX-izuna-multi-division | docs/izuna-scrim-center-handoff 8c6c836 | 170/2 | 0/0 | EVIDENCE sanitized Discord handoff, preserve |
| R/LX-management-public-content | feat/management-public-content 48652eb | 219/0 | 0/0 | Historical |
| R/LX-personal-profile | feat/personal-profile-governance a8c7d27 | 216/0 | 0/0 | Historical |
| R/LX-registration-release-prep | detached 6838ffc | 64/0 | 0/0 | Historical |
| R/LX_CALENDAR_REVIEW | review/hermes-calendar-release 352a765 | 121/1 | 0/0 | EVIDENCE audit, preserve |

Local branch count 36. Ten local refs without worktree: audit/pr13-persistent-avatars, feat/dashboard-glass-pilot, feat/dashboard-lx-v63, feat/izuna-discord-center-v2, feat/izuna-multi-division-routing, feat/lx-nexus-dashboard-shell, feat/management-staff-profiles, feat/phase-1b-foundation, fix/persistent-private-avatars, main (ten entries; 26 attached named branches, six detached worktrees). Local main e2e46cd is behind origin/main; read origin/main, do not reset local main. Stash count 1: stash@{0} a011286 unrelated PR12 formatting on feat/management-staff-profiles; preserve, do not pop/drop. Worktrees outside this repository or disconnected devices were not examined.

### Remote branch inventory (54 confirmed by git ls-remote --heads before this control branch)

Active: main; integration/lx-scrim-center-v2; feat/codex-scrim-v2-foundation; docs/lx-controlled-deployment.
Reserved/reference-only Scrim lanes: feat/scrim-v2-domain, feat/scrim-v2-map-catalog, feat/scrim-v2-ui (all d7776c6), docs/scrim-v2-map-fixture-and-release-prep (11573ca merged in integration); don't resume original lane allocation.
Unique evidence, preserve and reconcile relevant docs only: ahmaddfn-production-database-fix, codex/pr50-stage1-evidence, docs/izuna-scrim-center-handoff, docs/lx-nexus-design-blueprint, docs/lx-nexus-visual-spec-v2, review/hermes-calendar-release. Visual spec includes docs/design/lx-nexus/MASTER-PROMPT.md and design contract; use for later UI review, not duplicate shell task. Evidence branch pr50 has unrelated history (no merge base); never merge it to main. Database repair branch contains four unique commits but repair migration is present on live; compare before closing.
Closed, rejected alternative: test/alliance-desktop-intro-auto-open (PR51 unmerged), do not revive.
Ancestor historical refs (all 32 listed here; preserve until review): codex/roster-import; draft/dashboard-operations; draft/izuna-division-routing; feat/avatar-editor; feat/copilot-calendar-dashboard-qa; feat/dashboard-account-ux; feat/dashboard-glass-pilot; feat/dashboard-lx-v63; feat/hermes-management-ux; feat/hermes-roster-import-ux; feat/izuna-core; feat/izuna-discord-center-v2; feat/izuna-multi-division-routing; feat/izuna-registration-release-prep; feat/lx-alliance-launch; feat/lx-calendar-cloud; feat/lx-nexus-dashboard-shell; feat/lx-shield-v1; feat/management-public-content; feat/management-staff-profiles; feat/personal-profile-governance; feat/phase-1b-foundation; feat/phase-1b3-stabilization; feat/phase-1b4-official-data; fix/calendar-division-availability; fix/hermes-calendar-hardening; fix/hostinger-vite-artifacts; fix/persistent-private-avatars; integration/dashboard-operations; integration/izuna-calendar; integration/lx-operations-release; review/hermes-dashboard-operations.
Dependabot (7, defer): composer/laravel/sail-1.72.0; github_actions/github-actions-a07b86d747; npm_and_yarn/eslint/js-10.0.1; npm_and_yarn/rollup/rollup-linux-x64-gnu-4.69.3; npm_and_yarn/rollup/rollup-win32-x64-msvc-4.69.3; npm_and_yarn/stylistic/eslint-plugin-6.0.1; npm_and_yarn/svelte-sonner-1.2.3 (all prefixed dependabot/).
No pruning or deletion performed. Branch/worktree counts are point-in-time and exclude the new control branch.

## 6. GitHub queue triage (20 open PRs, 4 issues before control PR)

| PRs | Disposition |
|---|---|
| #49, #53 | Only active feature/pipeline PRs. Keep draft until scoped acceptance. |
| #34, #33, #32, #31, #30, #28, #27, #26, #24, #23 | Historical stacked draft heads reachable from main; no active work assignment. Recommend close as superseded after confirming evidence/owner and not merging again. |
| #22 | Unique audit docs; preserve/read/reconcile remaining risks before close. |
| #48, #11, #7, #6, #5, #4, #3 | Dependabot; deferred separate review; no blind merge. |
| #50, #52, #54 | Merged; release evidence above. |
| #51 | Closed without merge; obsolete. |

Issue #41 = active Phase 2B coordination, reference this register for updated lane owners. #37 = split unresolved host recovery/Discord permissions into LX-SEC-01 and LX-OPS-02. #36 = historical visual QA request; NEXUS CI screenshots/handbooks available, authenticated production feedback still separate. #21 = historical independent Calendar release audit; keep unresolved recovery/TimeTree transition in current task register, no duplicate implementation. No issue or PR auto-closed. #44 is referenced by PR49 but not in the current open-issue list; verify its state before acting.

## 7. Documentation map — current vs historical

- Canonical live task register: THIS FILE. AGENTS.md = immutable engineering guardrails + pointer; old phase bullets/handoffs no longer current queue.
- Source rules: docs/00-core/DOMAIN_RULES.md, STACK_AND_DESIGN.md. Release safety: docs/01-phases/PRODUCTION_RELEASE_RUNBOOK.md and PHASE_1B_3_RELEASE.md; old PRODUCTION_READINESS_MASTER.md checkpoint Dec7 is historical, not current host evidence.
- Scrim: integration contract linked in section 3, owner requirements in main; local proposal path in section 3. Do not duplicate plans. Review proposal before code.
- Pipeline: [V3 design](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/blob/docs/lx-controlled-deployment/docs/01-phases/CONTROLLED_DEPLOYMENT_PIPELINE.md), draft workflow and scripts; current blockers section 4 takes precedence over success claims.
- NEXUS visual references: docs/lx-nexus-design-blueprint and docs/lx-nexus-visual-spec-v2 (GitHub branches); actual AppNexusLayout and merged PR52 govern current UI.
- Operational manuals: [Management](https://docs.google.com/document/d/112HtLbF8W27bJfWE7OT8UQ-QLf4TJpEStEj1uAMPN1A/edit), [Superadmin](https://docs.google.com/document/d/1iIxFWL4VyYoOpDKkrBU4tJ_1TQPD-vlsimwUrH_ijzo/edit). Existing docs/02-reference guides remain useful; Google Docs are training material, not task queue. Update PR54 Excel and verified Discord status, label QA screenshots.
- Calendar and Alliance local handoffs under C/b93c/.../docs/01-phases/HANDOFF_2026-12-14_LX_CALENDAR_DISCORD.md and HANDOFF_2026-12-14_RAPS_POINT_PRODUCTION.md, plus modified PHASE_2A_LX_CALENDAR.md. Read and reconciled sanitized operational facts in section 1. Do not blindly publish event IDs, webhook metadata or sensitive operational records. Owner can approve scoped sanitized archival commit. Local handoff reports three Warfare events (15, 16, 18 December), tentative, synced and read-back verified; don't send again. HB held (historical/operational; see historical note). RAPS POINT owner acceptance includes real physical mobile playback; desktop panel reopens after refresh, one click to load/play if browser permits; mobile load then native Play; loop off; campaign open-ended active at checkpoint. No new publication requested.
- Dated handoffs 6/7/8/9/12 Dec, old PR15, old staging markers and issue text preserved as history. Historical status phrases like "Phase 2B locked", "Discord always OFF", "public_html contains Laravel", "PR50 Draft" must not be treated as current without checking this register and runtime. Preserve runbook gates regardless of historical status.

## 8. Cleanup rules and practical checkpoints

No branch/worktree/stash deletion, reset, force push, ignored-file sweep, production changes, or mass merge as part of this audit. Worktree status excludes ignored .env, vendor, node_modules, private DB/QA files; don't read/copy secrets. Inspect process ownership/active sessions and preserve any unique evidence before removal. Use non-force git worktree remove only after owner releases a clean worktree, verifies ignored/private material retention and exact remote ancestry; then consider branch deletion separately. Historical PRs are not permission to merge again. Prioritize Codex sync/foundation; preserve the former Hermes pipeline worktree pending handoff. Preserve HOLD worktrees. Do not convert a worktree into shared multi-agent scratch space.

Required completion report per task: task ID; repo path; branch; initial/final exact SHA; base; status and dirty state; changed files; test commands and actual outputs/CI run links; acceptance not yet performed; security/recovery blockers; precise next owner/action. Distinguish PLANNED, IMPLEMENTED, CI PASS, ACCEPTED, MERGED and DEPLOYED. Production actions require exact owner GO, verified backups/rollback and fresh smoke evidence. Update this register once with each accepted transition, not separate competing handoffs.

## 9. ChatGPT follow-up acceptance and verified evidence (14 Dec)

### LX-OPS-01 / LX-OPS-02 read-only recheck
- SSH strict host-key verified: public marker 74a1330 / d665fedd...; private marker 902fb055 / 282455d0...; both PR54 changed PHP blob hashes exactly match main. Public and private asset parity still OPEN. Do not redeploy PHP or migrate solely for this. Before authorized frontend-only alignment: check manifest/57 hashes, backup old private bundle, preserve hashed chunks, verify parity and HTTPS/role smoke.
- 19 Dec recheck (read-only, key auth): metadata match confirmed; parity mismatch quantified (46 asset entries only-public / 46 only-private; manifest.json sha256 46ebd9de... vs 57966610...); public HTTPS 200. Owner deferred frontend alignment (19 Dec); import smoke still pending.
- 19 Dec LX-OPS-02 read-only: 3 webhook bindings verified (warfare 1579943019225030666, detonation 1579943013080109197, operation 1579943030960693308; guild 1370346992018133082; name iZuna). Scheduler log terakhir PDO 2002 socket (17 Dec 08:55). Discord permissions N/A (no VPS, iZuna disabled; webhooks verified). HB historical/operational only (see historical note); not an active blocker.
- Laravel effective calendar_enabled=yes, Warfare configuration present, database binding count=3, grouped states synced=3, distinct non-null message IDs=3; APP_DEBUG=no. No IDs, URLs, token values or private records copied. Hostinger cron list confirms one calendar schedule:run every minute and one audit outbox publisher every five minutes. Scheduler registration does NOT establish a successful tick; actual tick/read-back evidence and destination permission recheck remain OPEN. No repeat sends. HB historical/operational only (see historical note); not an active blocker.
- Historical operational note (HB): HB is likely a nickname/abbreviation of an opposing Scrim team (expansion not found in checked docs). Source: HANDOFF_2026-12-14_LX_CALENDAR_DISCORD.md lines 22/26 — no production calendar event with title/opponent HB; ON HOLD until finish time/division clear; do not publish/import HB without owner decision. Not a Scrim V2 or deployment blocker; not a development task.

### LX-SEC-01 header + recovery evidence (20 Dec 2026, acting Lead, owner handoff)
- Before: live response header check `/` and `/login` = 200; no HSTS; `X-Powered-By: PHP/8.3.38`; existing CSP set in Hostinger `public_html/.htaccess` (outside repo). Source Blade templates have no inline script tags.
- Header change: backup `.htaccess.bak-20261220-155704` preserved with original SHA-256 `8c7356f0d86e5c84814c7924ee9e9bc5db04312bddd591e09fd296f61128993c`. Updated same file to HSTS `max-age=300`, `Header always unset X-Powered-By`, and CSP `default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; frame-src https://www.tiktok.com; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'; upgrade-insecure-requests`. Live file SHA-256 after change `fe9a7c477f6fa77f173951ccf9ca520314da4522d0626308582e49b4246ebd4f`.
- After: `curl` verified `/` and `/login` both return 200, the new CSP + `Strict-Transport-Security: max-age=300` appear, `X-Powered-By` absent; `X-Content-Type-Options: nosniff` and strict-origin referrer policy remain. Admin route `/admin` returned 404 in unauthenticated check (not used as admin validation).
- Browser smoke (isolated cloud, 20 Dec): after the edge challenge cleared, `/` rendered (title Luxury Elite, document height 6444px at 1512px viewport) and `/login` rendered the expected login form; both reported no horizontal overflow. Public-page images loaded; all 8 CSS/JS/font references on each page returned HTTP 200. TikTok button created the expected player iframe; no `securitypolicyviolation` events or failed resources observed. Initial local real-profile browser was blocked by Chrome profile lock, but cloud browser worked. Mobile viewport emulation did not apply (`innerWidth` remained 1512), so mobile layout remains unverified. No authenticated admin page was available; `/admin` unauthenticated returned 404. Keep HSTS at 300s pending mobile/admin review; do not raise max-age yet. Rollback copy `.htaccess.bak-20261220-155704` remains on host.
- Recovery rehearsal details above remain valid. Hostinger snapshot-archive restore test still requires manual download in hPanel and remains open.


### LX-SCRIM-03 acceptance criteria (review draft, not permission to implement)
- Entry gates: SCRIM-01 targeted integration accepted, SCRIM-02 exact PR49 foundation accepted, owner explicitly approves proposal. No UI/Discord/media work in engine slice.
- Test A: valid management/superadmin session with MFA creates one scheduled match/one linked event, version and sanitized audit in same transaction; member and guest denied, View As cannot elevate.
- Test B: input WIB 23:50 yields start 00:05 next day, UTC persistence and correct date rollover (including year boundary); no override until owner confirms. Unscheduled negotiation no projection.
- Test C: reschedule retains link ID; duplicate/stale requests cannot add second event; real independent concurrent transactions on disposable MySQL prove locking and no overlap for same assigned team; different teams allowed. Reject invalid transition, inactive/mismatched team, invalid range; resolve schema-specific unassigned-team rule against contract, do not invent one.
- Test D: failure of match/event/audit writes rolls back all related writes; cancellation preserves history and marks projection consistently; direct V1 edit/delete/duplicate of linked projection cannot cause divergence; V1 unlinked events continue existing behavior. Missing schema safe response.
- Test E: inspect member props, Calendar projection, audit and HTTP output for absence of private contacts/room/negotiation notes/media; no Discord send invoked. Check existing Calendar Sync behavior unchanged for V1.
- Test F: focused tests on SQLite and disposable MySQL, full Pest/CI quality, browser regression at integrated candidate, exact verified frontend artifact. Record exact source/release SHA and CI job IDs. No test data in production. ChatGPT reviews diff and evidence; Codex fixes only actionable findings.

## 10. Evidence and scope of this audit

GitHub PR metadata #49/#52/#53/#54 and their runs; git fetch + actual ls-remote --heads, worktree list --porcelain, status, ancestry and in-progress operation checks on iRzellA; gh pr/issue list; local handoff/proposal reads; main AGENTS, DOMAIN_RULES, historical readiness/runbook, Phase2A, owner requirements, integration Phase2B contract and V3 design; current HTTPS marker/status and two changed PHP blob hashes via authorized read-only SSH. No local branch or in-progress merge was modified. Exact status may change while agents work; refresh before making decisions. No code implementation or production mutation authorized by the audit.
