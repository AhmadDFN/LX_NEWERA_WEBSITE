# REF-03 — Negotiation Board
Status: ready for future mockup generation; not generated or implemented. Batch B. New screen proposal, owner review pending.
## Purpose, audience & scope
Negotiation Board. Audience: Management/Superadmin only. Existing/proposed route mapping: future — no live route promised. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Dark tactical operations workspace; compact title and filter bar; desktop board columns BID, NEGOTIABLE, PENDING, CONFIRMED summary; 12-col 4 lanes, 16px gaps; cards with division stripe, opponent, team, PIC label, last updated, proposed date or Belum dijadwalkan. Secondary list toggle. Right details drawer with history/contacts.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary reference frame 1920×1080, extrapolated from REF-01/02 approved visual anchors; not a measured screenshot of this page. Follow [shared recipe](../visual-breakdown-standard.md). All dimensions are starting targets, not fixed clipping boxes.
### Environmental Art Direction — Negotiation operations bay
Interior liaison room adjoining REF-02: frosted observation windows upper right, muted cyan comms console along rear wall, amber light grazing wall ribs. Foreground none across cards; dark slate foreground, local overlay .86–.90 under board. One gold create CTA, no giant matchup art.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ XMB rail 232 | NEGOTIATION BOARD / + Bid / List toggle ]
[              | Search / Division / Team / Status / Reset ]
[              | BID lane | NEGOTIABLE | PENDING | CONFIRMED ]
[              | cards    | cards      | empty   | cards     ]
[              | detail drawer on selection / history / private ]
```
Outer32 gap24; workspace lanes equal min 220px (switch to 2-column or grouped list before squeezed); lane header 44px, lane gap16, drawer 440–520px max 90vw.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Board header | 44–56px, 28–32 title; CTA44 | Gold create, secondary list toggle |
| Filter bar | 44px fields, gap12, search flex | Labels above or accessible, reset visible |
| Lane | 16px pad, header44, count badge neutral | Opaque navy, status text+icon, no division-colored entire lane |
| Bid card | 12–16 pad, 4px stripe, 8px radius, row gap8 | Opponent 16–18, team/date14, 'Belum dijadwalkan' not dummy date |
| Card actions | 44px, overflow menu | Explicit status transition, keyboard alternative to drag |
| Drawer | 440–520px; 44px header; 16–24 pad | Private contact links masked in mock, timeline rows48, save/close, unsaved guard |
### Concept-art and data correction
Do not fabricate contacts, negotiation volume, matches or dates. No board/contacts in member view. Draw fictional Alpha and Bravo only with DEMO label; render 4 lanes as proposal, not claims of persisted states.

## Content and data contract
Synthetic opponents Alpha/Bravo with no real numbers; direction incoming/outgoing, status transition controls; private links and notes only here. Declined/cancelled remain history.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Add bid, filter, open card, propose date, confirm, cancel/decline with explicit reason where required. No mandatory drag; keyboard menu transitions. Version conflict preserves draft. Unscheduled never appears in calendar.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Grouped status list, sticky search optional, filter drawer, full-screen detail; no horizontal kanban requirement.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply the environmental layers, ASCII wireframe, micro-spec table and concept-art corrections above as the composition contract. Page-specific direction: Show two synthetic cards and one empty lane, one contact drawer with redacted placeholder; no actual contact number or fabricated match.
Required composition: Dark tactical operations workspace; compact title and filter bar; desktop board columns BID, NEGOTIABLE, PENDING, CONFIRMED summary; 12-col 4 lanes, 16px gaps; cards with division stripe, opponent, team, PIC label, last updated, proposed date or Belum dijadwalkan. Secondary list toggle. Right details drawer with history/contacts.
Data and role constraints: Synthetic opponents Alpha/Bravo with no real numbers; direction incoming/outgoing, status transition controls; private links and notes only here. Declined/cancelled remain history. Audience: Management/Superadmin only.
Mobile variant: Grouped status list, sticky search optional, filter drawer, full-screen detail; no horizontal kanban requirement.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] No member access, no arbitrary dates, explicit status actions and empty state.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
