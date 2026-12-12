# LX Alliance — ASTRA-CORE Stage 3 Final RC Handoff

Date: 12 Desember 2026 (WIB)  
Branch: `feat/lx-alliance-launch` · Draft PR #50  
Approved Stage 2 head: `8e2906afc9fd615eac17fddb19529b23f3614754`

Stage 3 source commit: `ed333f584de7311a11d9c6cd17a5a27afe5ced37`
Stage 3 deploy bundle commit: `6cfb1a381e30403e3302004ab68f4d3e658e6bac`

## Stage 3 result

- The mobile portrait player now uses up to 84% of the viewport width, capped by 64% of viewport height while preserving 9:16. At 390 × 844 it measures 303.8 × 540.1 px (77.9% viewport width). Desktop width remains 208 × 369.8 px.
- Mobile TikTok campaigns without an uploaded poster show a restrained LX cyan/gold placeholder and the explicit **Muat video TikTok** control. Existing management poster media still takes precedence; the `Watch on TikTok` fallback remains available. No third-party thumbnail was fetched and no sponsor mark was invented.
- Mobile close remains fixed in the safe-area inset during dialog scrolling. The short-screen dialog remains scrollable. The Hero Mini Card translation is gated by `motion-safe`.
- No GSAP timeline or media lifecycle changed. The iframe remains click-to-load, autoplay/loop remain off, the same iframe survives the readiness timeout, and close removes it. Existing request abort, polling, timeout, resize, and listener cleanup paths were reviewed.

## Verification

- Focused Alliance Pest: **14 passed, 184 assertions**.
- Full Pest on local SQLite: **166 total, 164 passed, 2 skipped, 1,884 assertions**. Calendar: **7 passed, 108 assertions**. Auth: **25 passed, 74 assertions**. The local host does not provide the MySQL integration lane; exact-head CI must supply that evidence.
- Pint, Prettier, ESLint, and `npm run types:check` passed; Svelte reported **0 errors and 0 warnings**. `npm run build` passed.
- Browser QA passed all six approved sizes: 1920 × 1080, 1440 × 900, 1366 × 768, 1024 × 768, 390 × 844, and 375 × 812. It covered intro handoff, session suppression, close/reopen, expiry and replacement, error fallback, readiness timeout with iframe identity, no TikTok request before click, reduced motion, keyboard/focus, sponsor section and unchanged normal Hero. Mobile orientation change (390 × 844 → 844 × 390 → 390 × 400), 9:16 sizing, safe close access, short-screen scrolling, and horizontal overflow also passed.
- Actual TikTok verification used the official post `7718034632498761012` in a local Chromium browser with mobile emulation at 390 × 844; this is **not physical-device verification**. No TikTok request occurred before the load button. The player showed `00:00/00:09` before Play, progressed after clicking TikTok's native Play control, reached `00:09/00:09`, did not loop, and left the Alliance panel visible. Closing removed the iframe. The player URL includes `autoplay=0&loop=0`; the deterministic browser stub separately covered blocked/error fallback and delayed readiness. The same frame element survived the timeout and playback.
- Screenshots captured in `C:\Users\ASUS\.codex\visualizations\2026\12\12\lx-alliance-stage3\`: `stage3-final-desktop-tiktok-ready.png`, `stage3-final-mobile-tiktok-ready.png`, `stage3-tiktok-mobile-playing.png`, plus synthetic neutral-preview and timeout captures under `lx-alliance-browser/`. Uploaded review captures are on evidence commit `d2254888ac2caf551c0a295dbd8bae955722cc75`; preview campaign fixtures are explicitly QA-only.

## Build warning and size review

The warnings remain visible and match the existing baseline causes: optional `fontaine` is not installed, `/images/logo-lx.png` is intentionally resolved at runtime, and the app JS chunk exceeds Vite's 500 kB advisory. The Stage 3 app chunk is **553,224 bytes (553.22 kB)**, unchanged from Stage 2. The `main` tracked bundle app chunk is **539,651 bytes**, so most of the 13,573-byte difference predates Stage 3 and is part of the already-reviewed Alliance feature. Stage 3 adds about 1.19 kB of CSS for responsive media and its placeholder. No dependency, warning suppression, or broad bundle optimization was added.

## Production release preflight — status

| Review item | Status and required evidence |
| --- | --- |
| Exact Git SHA | Stage 3 source: `ed333f584de7311a11d9c6cd17a5a27afe5ced37`. Deploy bundle: commit `6cfb1a381e30403e3302004ab68f4d3e658e6bac`; its official CI source revision is `ed333f584de7311a11d9c6cd17a5a27afe5ced37`. |
| Migration compatibility and sponsor preservation | Stage 3 changes no PHP, schema, or sponsor data. The prior Alliance schema is additive and reuses existing sponsors. Verify the production migration ledger and sponsor counts only after separate release authorization; no production query or mutation was run here. |
| PHP 8.3 / MariaDB and GD/WebP | CI covers PHP and MySQL. Exact Hostinger PHP, MariaDB version/collation, and GD/WebP availability remain unverified. Hostinger MCP returned `UNAUTHORIZED` and requires reauthentication. |
| Private storage and document-root isolation | Verify persistence and that private campaign media is physically outside the public document root and checkout. Host verification is pending. |
| Backup, restore, and APP_KEY | A current production database plus private-storage backup and isolated restore rehearsal are release prerequisites. Preserve the existing APP_KEY; never print or rotate it. Host evidence is pending. |
| Asset integrity | Official `lx-hostinger-frontend` artifact from Actions run `48969045340` matches source SHA `ed333f584de7311a11d9c6cd17a5a27afe5ced37`; archive SHA-256 `ab754befe7fbedb0ad3244d171a5b26c8b022d9dc4cfffc7b77cd8ffd28d78e6`. Installed in `public/lx-build`; `node scripts/hostinger-assets.mjs verify` passed. Exact-head Actions after the bundle commit are the final CI gate. |
| Security headers and TikTok | The local preview loaded the official TikTok player with the existing `allow="fullscreen"` and `strict-origin-when-cross-origin` policy. No app-layer CSP/header configuration was found in this repository. Verify deployed CSP/frame policy and edge headers on the target host; host verification is pending. |
| Calendar and authentication | Local targeted tests passed (Calendar 7; Auth 25) and are included in full Pest. Recheck host smoke after a separately approved deployment. |
| Pause and rollback | A management user can pause the Alliance in `/management/alliance/campaigns`; revalidate the guest page and iframe removal. LX migrations are forward-only: prefer a compatible app/asset revert or forward fix. Restore DB plus matching private storage only into an isolated destination first, verify checksums/counts, and reconcile later writes with owner approval. |

## Campaign publication steps after separate approvals

1. After production deployment approval and guest/editor smoke, use an authorized Management account with required MFA at `/management/alliance/campaigns`.
2. Reuse the existing active RAPS POINT sponsor if present; do not create a duplicate. Confirm partner relationship, campaign rights, and any approved poster before publication.
3. Create `LX × RAPS POINT`, placement **Featured**, media **TikTok**, priority **100**, mode **Exclusive**. Keep the campaign manual and open-ended only if the owner confirms that choice; otherwise enter the owner-approved start/end dates in WIB.
4. Save as draft, review the preview, explicitly publish, then select Featured. Verify the guest hero, click-to-load behavior, canonical TikTok fallback, and management pause control. Every mutation should appear in the existing audit trail.

Final dates, media rights, and poster approval are still owner decisions. The Hostinger connection currently requires reauthentication, so host-only preflight items remain blockers. **Production recommendation: NO-GO pending host verification, backup/restore rehearsal, owner media/date acceptance, and separate production GO.** No merge, deployment, production database mutation, campaign publication, or Scrim V2 change was performed. Stop at the Stage 3 final release candidate review gate.
