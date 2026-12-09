# REF-23 — Command — Operational Audit
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
Command — Operational Audit. Audience: Management/Superadmin according to scope. Existing/proposed route mapping: /management/logs, /superadmin/logs — admin/Logs.svelte. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Low-decoration log workspace; filters period/action/actor, immutable-style read-only table time WIB, action, target safe summary, detail drawer. Pagination/count. Clearly separate activity log from member Recent Activity.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). Dimensions are flexible starting targets.
### Environmental Art Direction — Read-only archive terminal
Dark archive cabinets and subdued cyan instrumentation upper right; opaque log table and quiet dividers. No legible simulated internal activity in backdrop.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ XMB | ACTIVITY LOGS / period / action / actor ]
[     | time WIB / action / target summary / detail ]
[     | count / pagination | read-only drawer ]
```
Table rows52–60, header44, detail drawer480; filter bar44 gap12.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Filters | 44px fields | Reset, clear scope |
| Log row | 52–60px tabular time | Safe actor/action and target, no free-text secrets |
| Detail drawer | 480px header56 | Sanitized fields only, read-only |
| Pagination | 44px links | Real counts, filter preserved |
| Error | inline notice + retry44 | No misleading tamper-proof claim |
### Concept-art and data correction
No delete/edit/export unless actually supported; do not claim DB immutability. Scope management vs superadmin.

## Content and data contract
No private free text, credentials, room info; sanitized synthetic logs. Existing Laravel protection not database-level immutability (accepted hosting exception).
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Filter/open detail, reset, error retry, no edit/delete controls; export only if separately supported. Role scoped.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Timeline/list cards with timestamp/action, drawer safe detail.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Generate audit table + detail, no secret fields, no delete button.
Required composition: Low-decoration log workspace; filters period/action/actor, immutable-style read-only table time WIB, action, target safe summary, detail drawer. Pagination/count. Clearly separate activity log from member Recent Activity.
Data and role constraints: No private free text, credentials, room info; sanitized synthetic logs. Existing Laravel protection not database-level immutability (accepted hosting exception). Audience: Management/Superadmin according to scope.
Mobile variant: Timeline/list cards with timestamp/action, drawer safe detail.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] Read-only design, role scope, no claims of tamper-proof DB.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
