# REF-29 — View As / Effective Role & Access States
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
View As / Effective Role & Access States. Audience: Superadmin permitted simulation; other roles see own access. Existing/proposed route mapping: /view-as POST/DELETE existing — role guard. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Persistent compact banner above workspace 'View As: Management/User' with Exit and real owner identity separate; compare same shell in each role; dedicated denied, expired and unavailable frames. Never a role selector for normal users.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). Dimensions are flexible starting targets.
### Environmental Art Direction — Role simulation control surface
Same environment as current module; no new atmospheric room for simulation. Persistent role banner contrasts with art; access denied uses solid slate fallback and quiet LX mark.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ effective role banner / Exit View As ]
[ same global shell filtered to allowed role ]
[ permitted content / no unauthorized private fields ]
[ separate access-denied / session-expired frame ]
```
Banner min44 grows, 16px padding, exit44; denied panel max520, actions44; no overlay on nav.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Role banner | min44 label14–16 | Real owner identity distinct from effective role |
| Exit action | 44px clear label | Existing exit flow, focus restore |
| Role picker | only authorized owner control | No member role chooser |
| Navigation | same shell, filtered | Hide unavailable actions AND enforce server authorization |
| Denied state | max520, title28 | Return to permitted route, no secret data |
| Expired | reauth CTA44 | Existing session policy |
### Concept-art and data correction
No simulated privilege elevation or mutation bypass. Distinct member/management/superadmin frames; no data leak.

## Content and data contract
Use synthetic identity; real server auth remains authoritative. Effective role applies to navigation and actions, not merely appearance.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Enter simulation through existing privileged control, exit restores role safely, deep-link denied, session expiry reauth, no mutation unavailable under simulated role.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Banner wraps with accessible exit, More menu role filtered, denied page back.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Generate three role variants and denied screen, no data leakage.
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
