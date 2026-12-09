# REF-05 — Scrim Builder / Mission Setup
Status: ready for future mockup generation; not generated or implemented. Batch B. New screen proposal, owner review pending.
## Purpose, audience & scope
Scrim Builder / Mission Setup. Audience: Management/Superadmin. Existing/proposed route mapping: future Scrim V2 create/edit; V1 modal unchanged until approved. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Step or section layout: 1 Opponent & division/team/status, 2 Schedule Open Room+read-only derived Start, 3 Series & map/game rotation, 4 Private contacts/notes, 5 Review. Desktop form 7–8 cols, sticky review 4–5 only if not obscuring. Calm panel, explicit required labels and clear CTA Simpan.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary reference frame 1920×1080, extrapolated from REF-01/02 approved visual anchors; not a measured screenshot of this page. Follow [shared recipe](../visual-breakdown-standard.md). All dimensions are starting targets, not fixed clipping boxes.
### Environmental Art Direction — Mission planning desk
Dark mission planner inside command room: faint angled map-table edge below, cyan wall grid far right, warm task lamp top. Form surfaces .90–.96; image visible only in margins. Primary review action gold; no background imagery behind labels.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ XMB | BUAT SCRIM / Step 1—5 / Draft status ]
[     | Opponent + Division + Team + Status | Live review ]
[     | Room date/time → derived Start     | Match summary ]
[     | Series / Map / Game 1 / Game 2     | Conflict note ]
[     | Private contacts / notes          | No auto send ]
[     | Back / Cancel / Review / Save                     ]
```
Form 65%, review 35%, gap24; max form content 900px; 2 fields per row at wide, single mobile. Step strip height56; sections pad24 gap20; review sticky only where safe.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Stepper | 5 labelled segments min44 | Gold current, text/check completed, not color-only |
| Form control | min44, label14, helper12–14 | Dark raised, border1, focus cyan2; clear validation |
| Time pair | 2 columns, read-only start | WIB, +15 helper, next-date rollover displayed |
| Series picker | 2 or 3 card options min72 | Fixed N vs BO odd; active gold outline, explanation |
| Game table | header44 rows56, map/side columns | Game2 paired map locked, Attack/Defend label, decider manual |
| Private contact | repeater row44, add/remove44 | Management only, optional WhatsApp/TikTok, no actual values |
| Review panel | padding20, rows40, CTA44 | Date/room/start/series; conflict amber; save disabled with explanation |
### Concept-art and data correction
No live create, unapproved start override, real phone, fake map entries or automatic Discord. DEMO Fixed 2 paired Ascension and distinct sides. BID unscheduled possible. Show loading/no divisions, invalid field and version conflict.

## Content and data contract
PR1ME example Fixed 2 Ascension; table Game1 LX Attack, Game2 LX Defend; game2 map same locked in pair. Odd BO threshold, decider manual; no start override. Map only mode pool, empty pool disabled explanation. BID can omit schedule. Contacts optional management-only; no credentials in demo.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Change mode clears incompatible maps with confirmation; open room recalculates date/time; validate team/division, conflict warning, preserve unsaved on validation. Preview review then save; no automatic Discord. Cancel confirmation if dirty. Show edit/version conflict, disabled save, loading dropdown.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Stack sections or stepper with back; review summary collapsible; full width controls, sticky bottom only outside keyboard and safe area.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply the environmental layers, ASCII wireframe, micro-spec table and concept-art corrections above as the composition contract. Page-specific direction: Show 1440 desktop mission setup with demo two paired games and 390 step-based review; draw validation error and no map options.
Required composition: Step or section layout: 1 Opponent & division/team/status, 2 Schedule Open Room+read-only derived Start, 3 Series & map/game rotation, 4 Private contacts/notes, 5 Review. Desktop form 7–8 cols, sticky review 4–5 only if not obscuring. Calm panel, explicit required labels and clear CTA Simpan.
Data and role constraints: PR1ME example Fixed 2 Ascension; table Game1 LX Attack, Game2 LX Defend; game2 map same locked in pair. Odd BO threshold, decider manual; no start override. Map only mode pool, empty pool disabled explanation. BID can omit schedule. Contacts optional management-only; no credentials in demo. Audience: Management/Superadmin.
Mobile variant: Stack sections or stepper with back; review summary collapsible; full width controls, sticky bottom only outside keyboard and safe area.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] +15 correct including midnight, no fake map options, no invisible fields, fixed/BO explanation, explicit save.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
