# REF-10 — Map Library / Mode & Map Selector
Status: ready for future mockup generation; not generated or implemented. Batch C. New screen proposal, owner review pending.
## Purpose, audience & scope
Map Library / Mode & Map Selector. Audience: Member read; management authorized editing. Existing/proposed route mapping: future. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Tactical map archive; mode selector, search and active/inactive filter. Grid 3–4 desktop, each map label, mode, provenance and placeholder artwork (16:9). Map detail availability/source, editor drawer, selected outline. Compact list fallback.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
14 owner-confirmed Warfare names: Ascension, Cracked, Threshold, Trench Lines, Trainwreck, Cyclone, Fault, Aftershock, Zenith Port, The Mog, Coliseum, Monument, Knife Edge, Shafted. Detonation/Operation unconfirmed: no fake list. No DFNC S2 cap; no invented map thumbnails or licensing.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Select map in builder; activate/deactivate only authorized with explanation; historical matches retain labels; search, reset, no results. No hard-delete referenced map.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
2 columns tablet, one or two mobile based readability, search and chips.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Show Warfare library with neutral schematic placeholders and owner-confirmed labels, separate unavailable mode state.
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
