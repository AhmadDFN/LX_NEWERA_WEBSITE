# REF-06 — Match Detail / Mission Briefing
Status: ready for future mockup generation; not generated or implemented. Batch B. New screen proposal, owner review pending.
## Purpose, audience & scope
Match Detail / Mission Briefing. Audience: Member safe view; Management/Superadmin private actions. Existing/proposed route mapping: future match deep link; do not invent live route. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Versus hero with status/date/room/start/map/series, back breadcrumb. Tabs Ringkasan/Game/Media/Riwayat; game rows numbered and sides, per-game status and score dash. Private management panel for opponent contact/notes/room; notification action separate.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
DEMO PR1ME no score; two games, no private info in member projection. Cancellation banner reason only safe portion. Match link authenticated.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
View game/detail/media; management edit schedule, enter result, cancel with confirmation, open notification preview; member read only. Unknown result dash not zero. Version conflict and unavailable media.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Hero compact, metadata 2 columns then stacked game cards; actions menu avoids clutter.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Show member version and management version separately, same hero and distinct permitted actions.
Required composition: Versus hero with status/date/room/start/map/series, back breadcrumb. Tabs Ringkasan/Game/Media/Riwayat; game rows numbered and sides, per-game status and score dash. Private management panel for opponent contact/notes/room; notification action separate.
Data and role constraints: DEMO PR1ME no score; two games, no private info in member projection. Cancellation banner reason only safe portion. Match link authenticated. Audience: Member safe view; Management/Superadmin private actions.
Mobile variant: Hero compact, metadata 2 columns then stacked game cards; actions menu avoids clutter.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] No duplicate result entry or private notes in member; room vs start clear; all game states represented.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
