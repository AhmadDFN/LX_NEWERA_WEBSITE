# REF-05 — Scrim Builder / Mission Setup
Status: ready for future mockup generation; not generated or implemented. Batch B. New screen proposal, owner review pending.
## Purpose, audience & scope
Scrim Builder / Mission Setup. Audience: Management/Superadmin. Existing/proposed route mapping: future Scrim V2 create/edit; V1 modal unchanged until approved. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Step or section layout: 1 Opponent & division/team/status, 2 Schedule Open Room+read-only derived Start, 3 Series & map/game rotation, 4 Private contacts/notes, 5 Review. Desktop form 7–8 cols, sticky review 4–5 only if not obscuring. Calm panel, explicit required labels and clear CTA Simpan.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
PR1ME example Fixed 2 Ascension; table Game1 LX Attack, Game2 LX Defend; game2 map same locked in pair. Odd BO threshold, decider manual; no start override. Map only mode pool, empty pool disabled explanation. BID can omit schedule. Contacts optional management-only; no credentials in demo.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Change mode clears incompatible maps with confirmation; open room recalculates date/time; validate team/division, conflict warning, preserve unsaved on validation. Preview review then save; no automatic Discord. Cancel confirmation if dirty. Show edit/version conflict, disabled save, loading dropdown.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Stack sections or stepper with back; review summary collapsible; full width controls, sticky bottom only outside keyboard and safe area.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Show 1440 desktop mission setup with demo two paired games and 390 step-based review; draw validation error and no map options.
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
