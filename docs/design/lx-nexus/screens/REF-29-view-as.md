# REF-29 — View As / Effective Role & Access States
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
View As / Effective Role & Access States. Audience: Superadmin permitted simulation; other roles see own access. Existing/proposed route mapping: /view-as POST/DELETE existing — role guard. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Persistent compact banner above workspace 'View As: Management/User' with Exit and real owner identity separate; compare same shell in each role; dedicated denied, expired and unavailable frames. Never a role selector for normal users.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
Use synthetic identity; real server auth remains authoritative. Effective role applies to navigation and actions, not merely appearance.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Enter simulation through existing privileged control, exit restores role safely, deep-link denied, session expiry reauth, no mutation unavailable under simulated role.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Banner wraps with accessible exit, More menu role filtered, denied page back.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Generate three role variants and denied screen, no data leakage.
Required composition: Persistent compact banner above workspace 'View As: Management/User' with Exit and real owner identity separate; compare same shell in each role; dedicated denied, expired and unavailable frames. Never a role selector for normal users.
Data and role constraints: Use synthetic identity; real server auth remains authoritative. Effective role applies to navigation and actions, not merely appearance. Audience: Superadmin permitted simulation; other roles see own access.
Mobile variant: Banner wraps with accessible exit, More menu role filtered, denied page back.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] No hidden unauthorized content, no privilege change, visible exit, no accidental elevated action.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
