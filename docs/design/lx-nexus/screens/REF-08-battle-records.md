# REF-08 — Battle Records / Competitive Intelligence
Status: ready for future mockup generation; not generated or implemented. Batch C. New screen proposal, owner review pending.
## Purpose, audience & scope
Battle Records / Competitive Intelligence. Audience: Members permitted aggregate/detail; management expanded authorized data. Existing/proposed route mapping: future. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Archive-room backdrop subtle; compact header with period/division/team/map/opponent filters. Top verified series W/D/L and win rate with denominator; trend or breakdown only meaningful data. Below chronological results table/card (date/opponent/division/series/outcome/detail), clear count/pagination.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
No real result data available; honest empty on PR1ME. Optional clearly synthetic chart with label DEMO and denominator; separate game vs match and Operation metrics. No readiness/leaderboard fabrication.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Filter, reset, open match detail, toggle table/chart if available; no fake export. Empty data no zero wins misleading, error retry.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Summary one/two cards per row, filter drawer, list cards with date/result, charts accessible table alternative.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Show archive look, one honest empty and one labelled synthetic populated view; no fabricated live rankings.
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
