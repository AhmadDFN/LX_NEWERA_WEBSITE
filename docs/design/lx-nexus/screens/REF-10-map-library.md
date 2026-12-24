# REF-10 — Map Library / Mode & Map Selector
Status: ready for future mockup generation; not generated or implemented. Batch C. New screen proposal, owner review pending.
## Purpose, audience & scope
Map Library / Mode & Map Selector. Audience: Member read; management authorized editing. Existing/proposed route mapping: future. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Tactical map archive; mode selector, search and active/inactive filter. Grid 3–4 desktop, each map label, mode, provenance and placeholder artwork (16:9). Map detail availability/source, editor drawer, selected outline. Compact list fallback.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary reference frame 1920×1080, extrapolated from REF-01/02 approved visual anchors; not a measured screenshot of this page. Follow [shared recipe](../visual-breakdown-standard.md). All dimensions are starting targets, not fixed clipping boxes.
### Environmental Art Direction — Cartography library
Command-base map archive with rear dark map racks, subtle cyan contour lines on walls, warm task lamp. No actual maps or tactical layouts invented in background. Card art neutral topographic placeholder.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ XMB | MAP LIBRARY / search / active filter ]
[     | Warfare | Detonation | Operation ]
[     | map card | map card | map card | map card ]
[     | thumbnail / name / mode / provenance / state ]
[     | map detail or editor drawer ]
```
Grid 4 wide, 3 medium, 2 tablet, 1–2 mobile; min220, gap16. Header56, selector44–72. Details drawer420–480.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Mode selector | min44, colored stripe4, icon24 | Warfare green, Detonation red, Operation blue, labels |
| Map card | aspect16:9 thumb, pad12–16, name16–18 | Neutral schematic placeholder, mode + source badge text, active/inactive status |
| Search/filter | 44px; reset visible | All active by default as supported; no results message |
| Provenance | 12–14 metadata, detail rows44 | Owner-confirmed pool vs independent source explicit |
| Editor | drawer440, fields44, confirm44 | Management only; deactivate not destructive delete; stable slug |
| Builder selection | gold outline + check/text | Only active valid map for mode; no selection from unavailable pool |
### Concept-art and data correction
Use all 14 exact owner-confirmed names in existing doc; no DFNC S2 cap. No fabricated Operation/Detonation catalog, logos, map layouts or licensing. Never claim image verification from placeholder.

## Content and data contract
14 owner-confirmed Warfare names: Ascension, Cracked, Threshold, Trench Lines, Trainwreck, Cyclone, Fault, Aftershock, Zenith Port, The Mog, Coliseum, Monument, Knife Edge, Shafted. Detonation/Operation unconfirmed: no fake list. No DFNC S2 cap; no invented map thumbnails or licensing.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Select map in builder; activate/deactivate only authorized with explanation; historical matches retain labels; search, reset, no results. No hard-delete referenced map.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
2 columns tablet, one or two mobile based readability, search and chips.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply the environmental layers, ASCII wireframe, micro-spec table and concept-art corrections above as the composition contract. Page-specific direction: Show Warfare library with neutral schematic placeholders and owner-confirmed labels, separate unavailable mode state.
Required composition: Tactical map archive; mode selector, search and active/inactive filter. Grid 3–4 desktop, each map label, mode, provenance and placeholder artwork (16:9). Map detail availability/source, editor drawer, selected outline. Compact list fallback.
Data and role constraints: 14 owner-confirmed Warfare names: Ascension, Cracked, Threshold, Trench Lines, Trainwreck, Cyclone, Fault, Aftershock, Zenith Port, The Mog, Coliseum, Monument, Knife Edge, Shafted. Detonation/Operation unconfirmed: no fake list. No DFNC S2 cap; no invented map thumbnails or licensing. Audience: Member read; management authorized editing.
Mobile variant: 2 columns tablet, one or two mobile based readability, search and chips.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] All 14 unique names, no assertion of independent verification, no fake images, inactive maps excluded from new picks.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
