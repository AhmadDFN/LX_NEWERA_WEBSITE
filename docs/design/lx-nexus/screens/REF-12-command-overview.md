# REF-12 — Command Center / Operational Overview
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
Command Center / Operational Overview. Audience: Management/Superadmin effective role. Existing/proposed route mapping: /management (CommandOverviewController), /superadmin (admin/Overview.svelte). No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Operational bridge; same global tile bar Command selected, contextual rail grouped Operations, People, Public Content, Governance (only relevant). Main task queue, current schedule, account/roster summary real counts, quick links to existing routes. Dense accessible table and calm background; avoid 7 repeated giant cards.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). All dimensions are flexible starting targets.
### Environmental Art Direction — Operations bridge
Restrained overhead amber strips and distant cyan instrument wall. No legible fake metrics in art; .90 workspace opacity. Gold selection, not all cards.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ COMMAND active / role banner ]
[ XMB groups 232 | Command overview / Quick actions ]
[                | Task queue 65% | scoped summary 35% ]
[                | Existing operational links / schedule ]
```
Rail232 gap24, header56, task rows56, 65:35 only where content fits; collapse at 1024.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Rail | 232px rows44 | Operations/People/Content/Governance scoped |
| Quick action | 44px icon22 | Direct authorized route |
| Task queue | rows56, title44 | Real actionable items, honest empty |
| Summary | pad20 value28 | Real counts only |
| View As | banner min44 | Effective role + Exit; no escalation |
### Concept-art and data correction
No fake KPI or workload; management and superadmin separate permissions. Preserve every legacy route.

## Content and data contract
No fabricated workload/KPI; admin sees own permitted scope, owner-only flags separate. View As banner persistent. Preserve portal, rekrutmen, logs, import, accounts, staff, content.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Direct navigation to subpages; no extra hero step; filter task list only if backed. Disabled modules explained. Superadmin governance has separate title and MFA gate.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Rail becomes drawer, priority links and summary stacked, data table cards.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Generate management and superadmin variants with clearly distinct authorized navigation; same shell.
Required composition: Operational bridge; same global tile bar Command selected, contextual rail grouped Operations, People, Public Content, Governance (only relevant). Main task queue, current schedule, account/roster summary real counts, quick links to existing routes. Dense accessible table and calm background; avoid 7 repeated giant cards.
Data and role constraints: No fabricated workload/KPI; admin sees own permitted scope, owner-only flags separate. View As banner persistent. Preserve portal, rekrutmen, logs, import, accounts, staff, content. Audience: Management/Superadmin effective role.
Mobile variant: Rail becomes drawer, priority links and summary stacked, data table cards.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] All existing tasks discoverable, owner controls absent for management, no data leak.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
