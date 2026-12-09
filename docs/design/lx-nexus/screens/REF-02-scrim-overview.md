# REF-02 — Scrim Center Overview
Status: ready for future mockup generation; not generated or implemented. Batch A. Visual direction owner-approved; this is corrected specification.
## Purpose, audience & scope
Scrim Center Overview. Audience: All authorized members; private summary/create for effective Management/Superadmin. Existing/proposed route mapping: future Scrim V2; existing /calendar and /management/calendar remain. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
REF-02 interior war room, holographic table lower area, screens in background. Same shell, Scrim active. XMB rail 220–240px Overview/Negotiation/Jadwal/Hasil/Map Library, + Buat Scrim management only. Three large colored cards Warfare/Detonation/Operation and compact Semua Divisi default. Featured match full width gold frame with metadata date, room, start, map, series; bottom 3 summaries Upcoming, Recent Results, Negotiation.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — REF-02 anchor
Source: [REF-02 analysis](../sources/REF-02-original.md), detailed methodology adapted from REF-01 v2. Primary 1920×1080; new measurements proposed.
### Environmental Art Direction
Interior of the same snowy command base: deep #070E18 war room, curved intelligence screens at rear, cyan map table lower-center behind work panels, gold task lighting on structural beams. Rear screens diffuse and abstract, no readable fake intel. Foreground edge of holographic table blurred; keep rail and match title calm. Radial vignette; workspace panels rgba(10,19,31,.82–.86), top scrim same as Lobby. No atmospheric elements over interactive fields.
### Spatial & Grid Architecture
```text
[64 utility header][74 global tiles — SCRIM CENTER active]
[ XMB 232 | All filter | Warfare | Detonation | Operation ]
[ +Scrim  | FEATURED MATCH — LX / VS / PR1ME / status       ]
[ Overview| Date / Room / Start / Map / Series / Detail    ]
[ Nego    | Upcoming 1/3 | Recent Results 1/3 | Nego 1/3  ]
[ Jadwal  |                                               ]
[ Hasil   |                                               ]
[ Maps    |                                               ]
```
Outer32, gap24, rail232 and workspace fluid. Selector strip above hero, not overlay. Member layout removes management rail actions and negotiation summary; remaining two panels equal.
### Extreme Component Micro-Spec
| Component | Geometry | Appearance / data |
|---|---|---|
| Rail | 232px, row44–48, pad12–16, active stripe3 | navy slab, gold label, contextual not global sidebar |
| Create | 44px full rail width | gold CTA, management only |
| All filter | compact 112–148px, min44 | neutral selected gold edge; default |
| 3 mode cards | equal remaining width, 88–104px high, gap12 | stripe4 + 24px icon + label16; Warfare green, Detonation red, Operation blue; no hardcoded unconfirmed team size |
| Featured banner | title/status strip44, visual180–220, chamfer12, metadata5 columns/CTA | gold1.5, blue/crimson VS, confirmed status independent of division |
| Summary panels | 3 equal columns, min180px high if content, title44, row48 | calm glass; match time, honest empty result, authorized negotiation counts |
| Filtered empty | same hero footprint with title and reset | no unrelated other-division match |
### Concept-art correction
Keep war-room hierarchy and consistent shell. Three large modes plus compact All (proposal), no fixed Detonation/Operation team sizes; no invented result, private contacts, competitor logos or fake tactical screen data. DEMO match fixture 20:00/20:15, Fixed 2, Ascension; member has no negotiation/create access.

## Content and data contract
PR1ME demo confirmed; no results, Recent Results honest empty. Negotiation panel absent for member, redistribute columns. No fixed Operation/Detonation team size; mode text generic. Filters apply to featured match and summaries together.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Click division filters, All restores; detail, schedule and results links; + Buat Scrim opens builder only if authorized; empty division explains no scrims, no fallback to other filter silently.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Mobile division chips/cards with clear labels, XMB becomes tabs, featured metadata stacks, summaries single column.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Recreate REF-02 room and visual hierarchy with restrained gold hero, no invented competitor logos or scored matches. Show all-divisions default.
Required composition: REF-02 interior war room, holographic table lower area, screens in background. Same shell, Scrim active. XMB rail 220–240px Overview/Negotiation/Jadwal/Hasil/Map Library, + Buat Scrim management only. Three large colored cards Warfare/Detonation/Operation and compact Semua Divisi default. Featured match full width gold frame with metadata date, room, start, map, series; bottom 3 summaries Upcoming, Recent Results, Negotiation.
Data and role constraints: PR1ME demo confirmed; no results, Recent Results honest empty. Negotiation panel absent for member, redistribute columns. No fixed Operation/Detonation team size; mode text generic. Filters apply to featured match and summaries together. Audience: All authorized members; private summary/create for effective Management/Superadmin.
Mobile variant: Mobile division chips/cards with clear labels, XMB becomes tabs, featured metadata stacks, summaries single column.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] Shell identical to REF-01; 3 divisions readable; no contact/negotiation leakage; no duplicated schedule.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
