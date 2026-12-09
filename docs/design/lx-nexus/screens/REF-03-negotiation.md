# REF-03 — Negotiation Board
Status: ready for future mockup generation; not generated or implemented. Batch B. New screen proposal, owner review pending.
## Purpose, audience & scope
Negotiation Board. Audience: Management/Superadmin only. Existing/proposed route mapping: future — no live route promised. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Dark tactical operations workspace; compact title and filter bar; desktop board columns BID, NEGOTIABLE, PENDING, CONFIRMED summary; 12-col 4 lanes, 16px gaps; cards with division stripe, opponent, team, PIC label, last updated, proposed date or Belum dijadwalkan. Secondary list toggle. Right details drawer with history/contacts.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
Synthetic opponents Alpha/Bravo with no real numbers; direction incoming/outgoing, status transition controls; private links and notes only here. Declined/cancelled remain history.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Add bid, filter, open card, propose date, confirm, cancel/decline with explicit reason where required. No mandatory drag; keyboard menu transitions. Version conflict preserves draft. Unscheduled never appears in calendar.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Grouped status list, sticky search optional, filter drawer, full-screen detail; no horizontal kanban requirement.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Show two synthetic cards and one empty lane, one contact drawer with redacted placeholder; no actual contact number or fabricated match.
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
