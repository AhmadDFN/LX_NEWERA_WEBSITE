# REF-04 — Smart Calendar / Jadwal
Status: ready for future mockup generation; not generated or implemented. Batch B. New screen proposal, owner review pending.
## Purpose, audience & scope
Smart Calendar / Jadwal. Audience: Member read; Management/Superadmin create/edit permitted. Existing/proposed route mapping: /calendar and /management/calendar — V1; V2 projection future. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Header month/year WIB, previous/today/next, Month Week Agenda segmented control; category/division/team/status filters and reset. 7-column Monday-start 42-day month; date today gold outline, selection different surface. Each event narrow chip with stripe and label/time, max 2–3 +N; right selected day agenda on wide desktop. Week time lanes and agenda list separate frames.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary reference frame 1920×1080, extrapolated from REF-01/02 approved visual anchors; not a measured screenshot of this page. Follow [shared recipe](../visual-breakdown-standard.md). All dimensions are starting targets, not fixed clipping boxes.
### Environmental Art Direction — Calendar intelligence wall
War-room scheduling wall, blurred cyan grid and amber clock motif at far right; no fake date text in art. Main calendar nearly opaque .90–.96 to preserve thin separators. Division accents only on event chips, never date background.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ XMB | JADWAL / month-year / Prev Today Next / + Event ]
[     | Month Week Agenda | Division Team Category Status ]
[     | MON TUE WED THU FRI SAT SUN | Selected day agenda ]
[     | 7 × 6 grid: date / green event / red event / +N    ]
[     | legend + timezone WIB        | sorted room times   ]
```
Desktop grid 7 equal columns; 75:25 main/agenda when width >=1440 and room; collapse agenda below before cells <112px. Month row min112px grow; 42 cells. Header 56px; gap16.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Month toolbar | 44px prev/next/today, 28px month title | Gold selected mode, clear reset |
| Filter row | 44px selects, gap12 | All divisions default; no options state/error |
| Date cell | min112×112, padding8, number14–16 | Today gold outline, selected navy raised, out-month muted but readable |
| Event chip | min24–28px visible, 3px stripe, 12–14 label | Time + short opponent + division accessible name; 2–3 then +N target44 |
| Agenda row | min56, padding12, divider | Room/start separate, division badge text, status |
| Week/agenda | time rail72; slots proportional | Overlaps displayed side by side/list, no hidden events |
| Conflict | border+icon+copy, no blocking all divisions | Same-team only warning; different teams coexist |
### Concept-art and data correction
Demo one date with 3 divisions and +N when crowded; no real schedule insert. Don't copy old 30-min gap. Existing V1 general/repeating events remain. Empty division dropdown is a separate known defect, never fake select options.

## Content and data contract
Demo 09 Dec: three synthetic events across green/red/blue divisions; label DEMO; no full-cell division fill. Preserve general events, weekly repetitions and single occurrence edits from V1. Same-team overlap warning only; unknown team no false conflict. Dropdown defect state 'Divisi belum tersedia' not fake options.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Click date opens sorted list; event opens detail, filters reset, next/prev/today; create visible only permitted. Editing linked scrim leads to authoritative Scrim Builder, not second record. Show empty month, 5 events +N, midnight, conflict, loading/no options/error.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Mobile month dots + count with selected-day agenda below, alternative Week/Agenda; accessible date cell labels include count/divisions, no tiny chips.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply the environmental layers, ASCII wireframe, micro-spec table and concept-art corrections above as the composition contract. Page-specific direction: Generate separate Month desktop, Week, Agenda and 390 mobile. Highlight one multi-division date with readable chips, not rainbow cells.
Required composition: Header month/year WIB, previous/today/next, Month Week Agenda segmented control; category/division/team/status filters and reset. 7-column Monday-start 42-day month; date today gold outline, selection different surface. Each event narrow chip with stripe and label/time, max 2–3 +N; right selected day agenda on wide desktop. Week time lanes and agenda list separate frames.
Data and role constraints: Demo 09 Dec: three synthetic events across green/red/blue divisions; label DEMO; no full-cell division fill. Preserve general events, weekly repetitions and single occurrence edits from V1. Same-team overlap warning only; unknown team no false conflict. Dropdown defect state 'Divisi belum tersedia' not fake options. Audience: Member read; Management/Superadmin create/edit permitted.
Mobile variant: Mobile month dots + count with selected-day agenda below, alternative Week/Agenda; accessible date cell labels include count/divisions, no tiny chips.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] All events reachable including overflow; filter default all; V1 features preserved; no event lost due to layout.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
