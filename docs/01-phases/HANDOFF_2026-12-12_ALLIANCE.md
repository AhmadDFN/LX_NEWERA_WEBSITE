# Handoff — LX ALLIANCE 1A — 12 Desember 2026

## Checkpoint

- Branch: `feat/lx-alliance-launch`; PR #50 remains a Draft against `main`.
- Worktree: `C:\Users\ASUS\.codex\worktrees\b93c\LX_NEWERA_WEBSITE`.
- Alliance 1A implementation is locally complete and verified, but source changes have not yet been committed or pushed. The next step is review/stage/commit/push to the existing branch; this is authorized by the original launch request.
- No merge, deploy, production database operation, or campaign seed was performed. Public Hero Takeover 1B remains behind its separate review gate.
- Upstream source base remains `7c73ef29c13e517e3ed60aa4df43142291c244d7`; approved `main` base is `a2c3fcd41f62c4df9f47b19119d14aeb0c47b4da`.

## Implemented scope

- Additive `alliance_campaigns` and singleton `alliance_settings` schema; sponsor relation reuses existing sponsor records.
- Management/Superadmin editor, preview, lifecycle controls, exclusive Featured selection, WIB-to-UTC dates, optimistic version checks, and audit writes.
- Strict TikTok URL validation without remote fetch, plus validated/re-encoded private WebP uploads.
- Public projection only exposes the selected, published, in-window campaign with an active partner. Public image requests re-check eligibility; media is served only from private storage.
- Tests cover additive compatibility, missing schema, roles/View As/privileged auth, optimistic conflicts, audit attribution, URL spoofing/XSS, public leakage, schedule bounds, image privacy, missing media, and partner eligibility.
- Home includes a safe optional typed campaign projection only; public rendering/takeover remains unimplemented for 1B.

## Verification on 12 Desember 2026

- Focused Alliance suite: 12 passed, 139 assertions.
- Full Pest suite: 164 tests, 162 passed, 2 skipped, 1,839 assertions.
- `vendor/bin/pint --test --dirty --format agent`: passed; final `vendor/bin/pint --dirty --format agent`: passed.
- `npm run format:check`, `npm run lint:check`, and `npm run types:check`: passed; Svelte reported 0 errors and 0 warnings.
- `npm run build`: passed. Existing/general warnings: optional `fontaine` is absent, `/images/logo-lx.png` remains runtime-resolved, and the app chunk is 552 kB (>500 kB warning).
- `git diff --check`: passed.
- Local MySQL is unavailable; CI MySQL verification must be checked on PR #50 after push.

## QA artifact and local services

- Synthetic management editor screenshot: `C:\Users\ASUS\.codex\visualizations\2026\12\11\01a26608-9a4b-7151-ac82-e1ab5e1fbe11\lx-alliance-management-editor.jpg` (outside repository; synthetic SQLite database/account only).
- The former selected-image 404 was a test fixture state issue: the test retained a member session before privileged mutations. The fixture now switches back to its manager, asserts selection, and passes the media delivery test.
- Build outputs, `.env`, `vendor`, `node_modules`, Vite `public/hot`, and temporary SQLite QA database are local-only and must not be committed.
- Stop local QA sessions 40395 (screenshot sink), 71897 (Vite), and 89694 (Laravel QA) before ending work.

## Next steps

1. Review the full staged source, tests, and this handoff; stage only intended project files.
2. Commit and push the verified source to `feat/lx-alliance-launch`.
3. Monitor PR #50 CI, including MySQL. Download the Hostinger frontend bundle from the matching CI run, confirm its source commit and checksums, then refresh only `public/lx-build` from that artifact in a separate commit and push.
4. Confirm final CI and update the Draft PR #50 description. Stop at the Alliance 1A review gate; do not merge or deploy.
