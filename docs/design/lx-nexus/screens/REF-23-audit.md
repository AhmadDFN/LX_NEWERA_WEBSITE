# REF-23 — Command — Operational Audit
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
Command — Operational Audit. Audience: Management/Superadmin according to scope. Existing/proposed route mapping: /management/logs, /superadmin/logs — admin/Logs.svelte. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Low-decoration log workspace; filters period/action/actor, immutable-style read-only table time WIB, action, target safe summary, detail drawer. Pagination/count. Clearly separate activity log from member Recent Activity.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
No private free text, credentials, room info; sanitized synthetic logs. Existing Laravel protection not database-level immutability (accepted hosting exception).
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Filter/open detail, reset, error retry, no edit/delete controls; export only if separately supported. Role scoped.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Timeline/list cards with timestamp/action, drawer safe detail.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Generate audit table + detail, no secret fields, no delete button.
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
