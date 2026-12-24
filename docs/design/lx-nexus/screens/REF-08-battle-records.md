# REF-08 — Battle Records / Competitive Intelligence
Status: ready for future mockup generation; not generated or implemented. Batch C. New screen proposal, owner review pending.
## Purpose, audience & scope
Battle Records / Competitive Intelligence. Audience: Members permitted aggregate/detail; management expanded authorized data. Existing/proposed route mapping: future. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Archive-room backdrop subtle; compact header with period/division/team/map/opponent filters. Top verified series W/D/L and win rate with denominator; trend or breakdown only meaningful data. Below chronological results table/card (date/opponent/division/series/outcome/detail), clear count/pagination.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary reference frame 1920×1080, extrapolated from REF-01/02 approved visual anchors; not a measured screenshot of this page. Follow [shared recipe](../visual-breakdown-standard.md). All dimensions are starting targets, not fixed clipping boxes.
### Environmental Art Direction — Competitive records archive
Archive room with rows of dark storage cabinets, distant cyan glass display upper right, small amber title light. Chart canvas solid; no random graphics/number strings in art. Gold focal header, cyan instrumentation.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ RECORDS active | BATTLE RECORDS / period / filters ]
[ W | D | L | Win Rate (denominator) ]
[ Verified trend / breakdown 65% | mode/map detail 35% ]
[ Historical results table / date / opponent / mode / outcome ]
[ Pagination / count / open detail ]
```
4 metric cards equal, min110px, gap16. Chart region 65:35 min240px if actual data; table full width; avoid charts entirely for empty.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Filters | 44px dates/select/search, reset | Default all, selected labels readable |
| Metric | padding16–20, title14, value32–36 | W/D/L distinct labels; rate denominator; dash when no games |
| Chart | plot min200 high, legend14, axis12+ | Cyan/neutral with text, division accent semantic only; table alternative |
| Table | header44, rows52–60, columns date/opponent/division/series/outcome | Sort only if supported, no tiny scores |
| Empty | centered honest message, CTA44 | No results yet, no fake chart |
| Details | row link44, pagination44 | Matches authoritative source, preserve filters |
### Concept-art and data correction
Demo chart only with explicit synthetic counts and coherent denominator. Do not imply real statistics, player readiness, ranking or cross-mode comparability. No results for PR1ME fixture.

## Content and data contract
No real result data available; honest empty on PR1ME. Optional clearly synthetic chart with label DEMO and denominator; separate game vs match and Operation metrics. No readiness/leaderboard fabrication.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Filter, reset, open match detail, toggle table/chart if available; no fake export. Empty data no zero wins misleading, error retry.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Summary one/two cards per row, filter drawer, list cards with date/result, charts accessible table alternative.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply the environmental layers, ASCII wireframe, micro-spec table and concept-art corrections above as the composition contract. Page-specific direction: Show archive look, one honest empty and one labelled synthetic populated view; no fabricated live rankings.
Required composition: Archive-room backdrop subtle; compact header with period/division/team/map/opponent filters. Top verified series W/D/L and win rate with denominator; trend or breakdown only meaningful data. Below chronological results table/card (date/opponent/division/series/outcome/detail), clear count/pagination.
Data and role constraints: No real result data available; honest empty on PR1ME. Optional clearly synthetic chart with label DEMO and denominator; separate game vs match and Operation metrics. No readiness/leaderboard fabrication. Audience: Members permitted aggregate/detail; management expanded authorized data.
Mobile variant: Summary one/two cards per row, filter drawer, list cards with date/result, charts accessible table alternative.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] Counts reconcile, denominators visible, accessible non-color legend, same match source as Results.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
