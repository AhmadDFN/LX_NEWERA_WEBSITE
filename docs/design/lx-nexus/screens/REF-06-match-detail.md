# REF-06 — Match Detail / Mission Briefing
Status: ready for future mockup generation; not generated or implemented. Batch B. New screen proposal, owner review pending.
## Purpose, audience & scope
Match Detail / Mission Briefing. Audience: Member safe view; Management/Superadmin private actions. Existing/proposed route mapping: future match deep link; do not invent live route. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Versus hero with status/date/room/start/map/series, back breadcrumb. Tabs Ringkasan/Game/Media/Riwayat; game rows numbered and sides, per-game status and score dash. Private management panel for opponent contact/notes/room; notification action separate.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary reference frame 1920×1080, extrapolated from REF-01/02 approved visual anchors; not a measured screenshot of this page. Follow [shared recipe](../visual-breakdown-standard.md). All dimensions are starting targets, not fixed clipping boxes.
### Environmental Art Direction — Mission briefing theatre
War-room projection bay with low amber edge lights and softly blurred cyan hologram behind top banner. Versus art uses blue/crimson silhouette framing; keep metadata solid. No generated actual logos or private content in backdrop.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ XMB | Back / Match Detail / Status / Actions ]
[     | LX (blue)          VS          PR1ME (red) ]
[     | DATE | ROOM | START | MAP | SERIES ]
[     | Summary | Game | Media | History ]
[     | game #1 / map / side / score — | permitted info ]
[     | game #2 / map / side / score — | private panel (M) ]
```
Workspace header56; banner visual 180–220 high, metadata strip64–80, tab44. Body 65:35 only for management with permitted panel; member full-width. Gap16–24.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Back/header | 44px link and actions, title28 | Plain status label, cancel warning independent of division |
| VS banner | chamfer12, gold1.5, VS40–48 | official LX or approved mark, opponent text, no results |
| Metadata | 5 cells min100px, icon22 label12 value16 | UTC rendered WIB; room/start distinct |
| Tabs | 44px, underline3 gold | Keyboard focus cyan, no invisible tabs |
| Game row | min56, index40, map flexible, side/status | Unknown score dash, not 0; not-played separate |
| Private panel | pad20, header44 | Only management; contact/notes/room never in member DTO |
| Actions | 44px, confirm modal | Edit, result, cancel, notify only permitted |
### Concept-art and data correction
PR1ME DEMO with no result, date/room/start corrected. Never leak room credentials or contacts; notification link internal/authenticated. Member and management separate frames.

## Content and data contract
DEMO PR1ME no score; two games, no private info in member projection. Cancellation banner reason only safe portion. Match link authenticated.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
View game/detail/media; management edit schedule, enter result, cancel with confirmation, open notification preview; member read only. Unknown result dash not zero. Version conflict and unavailable media.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Hero compact, metadata 2 columns then stacked game cards; actions menu avoids clutter.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply the environmental layers, ASCII wireframe, micro-spec table and concept-art corrections above as the composition contract. Page-specific direction: Show member version and management version separately, same hero and distinct permitted actions.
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
