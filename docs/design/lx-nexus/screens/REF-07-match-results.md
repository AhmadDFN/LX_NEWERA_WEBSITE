# REF-07 — Match Results / Input Hasil
Status: ready for future mockup generation; not generated or implemented. Batch C. New screen proposal, owner review pending.
## Purpose, audience & scope
Match Results / Input Hasil. Audience: Management/Superadmin edit; member read authorized results. Existing/proposed route mapping: future. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Focused results workspace not cinematic full-screen hero; compact match header, mode-specific score fields per game, side and map visible; summary series wins/loss/draw or placement. Media attachment expandable per game and match. Review before finalize, edit history drawer.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary reference frame 1920×1080, extrapolated from REF-01/02 approved visual anchors; not a measured screenshot of this page. Follow [shared recipe](../visual-breakdown-standard.md). All dimensions are starting targets, not fixed clipping boxes.
### Environmental Art Direction — After-action analysis station
Muted records station with rear cyan monitors blurred into abstract waveform; warm edge light left. No fabricated score screen in artwork. Results form uses opaque navy; prioritize input labels, scores and audit review.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ XMB | Hasil / LX vs Opponent / Series summary ]
[     | Mode-aware scoreboard / Draft or completed ]
[     | Game1 map + side | score / winner | evidence ]
[     | Game2 map + side | score / winner | evidence ]
[     | Add evidence / Revision history / Review ]
[     | Save draft / Finalize (confirm) ]
```
Content 68:32 with summary side panel; rows80–112 grow for evidence; panel gap16. Mobile one game card per row. Title28–32, no full-page art hero.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Series summary | pad20, score24–32, status text | Actual computed outcome; unknown dash |
| Game block | header44, fields min44, 16px padding | Mode-specific score and winner, map/side read-only |
| Score input | numeric labels14, size20, min72 width | Unknown blank; show validation before finalize |
| Evidence | thumbnail96×54 placeholder, 44px add | Optional multiple screenshots/VOD per match/game, no fake evidence |
| Finalize | 44 gold, confirmation panel | BO majority vs fixed all; remaining NOT PLAYED not loss |
| Revision | drawer420, history rows56 | Reason required as supported, sanitized history |
### Concept-art and data correction
No PR1ME result fabricated. Separate synthetic BO3 outcome labelled DEMO; third game NOT PLAYED. Don't force Warfare scoring rules onto Operation; no unsupported formula or destructive history deletion.

## Content and data contract
Use PR1ME not played state; separate synthetic example BO3 2 wins, game3 NOT PLAYED labelled DEMO. Fixed N plays all; unknown scores blank. Warfare win/score, Detonation round score, Operation placement/points only if supported; no invented scoring formula.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Save draft, validate scores/winner consistency, finalize confirmation, later correction with reason + audit. Reject invalid game count, stale version; media upload progress/error, optional multiple shots/VOD. No destructive history deletion.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
One game card at a time, summary pinned only when safe, expand evidence, review screen before submit.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply the environmental layers, ASCII wireframe, micro-spec table and concept-art corrections above as the composition contract. Page-specific direction: Generate form state with blank game and a separate synthetic completed BO3 with NOT PLAYED, not a claimed PR1ME result.
Required composition: Focused results workspace not cinematic full-screen hero; compact match header, mode-specific score fields per game, side and map visible; summary series wins/loss/draw or placement. Media attachment expandable per game and match. Review before finalize, edit history drawer.
Data and role constraints: Use PR1ME not played state; separate synthetic example BO3 2 wins, game3 NOT PLAYED labelled DEMO. Fixed N plays all; unknown scores blank. Warfare win/score, Detonation round score, Operation placement/points only if supported; no invented scoring formula. Audience: Management/Superadmin edit; member read authorized results.
Mobile variant: One game card at a time, summary pinned only when safe, expand evidence, review screen before submit.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] Correct series math, no zero for unknown, accessible inputs and finalize/revision.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
