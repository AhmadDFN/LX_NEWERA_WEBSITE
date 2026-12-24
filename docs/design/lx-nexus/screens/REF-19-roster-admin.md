# REF-19 — Command — Roster & Teams
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
Command — Roster & Teams. Audience: Management/Superadmin per existing routes. Existing/proposed route mapping: /management/players, /management/roster, /management/teams — admin/Roster.svelte. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Roster operations table with division/team/status/consent filters; separate Teams tab and player editor; avatar preview/crop entry point, consent clearly labelled. Table first, quiet image behind.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). All dimensions are flexible starting targets.
### Environmental Art Direction — Roster operations bay
Blurred personnel wing at top, dark opaque work area, muted cyan edge. Avatar/crop surface solid; no stock face used as member.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ XMB | PLAYERS | TEAMS / + Add ]
[     | division / team / status / consent ]
[     | avatar / IGN / division / team / consent / action ]
[     | detail editor / avatar crop ]
```
Tabs44, table rows60–64, min columns with bounded scroll, drawer480; crop max560.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Player row | avatar40, min60, gap12 | Name and consent text, no hidden privacy state |
| Filter bar | 44 fields | Actual taxonomy, reset |
| Team editor | fields44, pad20 | Validate division relationship |
| Consent control | 44px checkbox/label | Explicit publication effect |
| Avatar crop | square preview + controls44 | Progress/error/replace, no personal photo fixture |
| Actions | 44px with confirm | Supported mutations only |
### Concept-art and data correction
Do not invent personal data, silently publish consent or delete a team without impact explanation.

## Content and data contract
Preserve roster/team CRUD, actual taxonomy, consent flags, private avatar storage; no real personal info in mockups. Team deletion impact explained, existing backend semantics unchanged.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Search/filter, create/update/delete with guard/confirm; change team validates division; avatar upload progress/crop/invalid state; publish consent explicit.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Table cards, tabs, crop dialog full width, label controls.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Generate player list, team tab, avatar editor and mobile; privacy labels visible.
Required composition: Roster operations table with division/team/status/consent filters; separate Teams tab and player editor; avatar preview/crop entry point, consent clearly labelled. Table first, quiet image behind.
Data and role constraints: Preserve roster/team CRUD, actual taxonomy, consent flags, private avatar storage; no real personal info in mockups. Team deletion impact explained, existing backend semantics unchanged. Audience: Management/Superadmin per existing routes.
Mobile variant: Table cards, tabs, crop dialog full width, label controls.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] No accidental consent change, no invalid team, no omitted legacy action.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
