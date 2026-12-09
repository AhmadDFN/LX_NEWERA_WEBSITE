# REF-18 — Command — Accounts
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
Command — Accounts. Audience: Management/Superadmin according to existing policy. Existing/proposed route mapping: /management/accounts, /superadmin/accounts — admin/Accounts.svelte. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Compact tactical table: search, role/status filters, name/username, role, active state and permitted actions; header CTA tambah akun only if allowed. Drawer form with field labels, error and confirmation; never show passwords in list.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
Synthetic accounts, no actual emails, role changes respect protected owner and effective role. Existing account CRUD retained; no bulk destructive behavior proposed.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Search/filter/paginate, open create/edit, deactivate/delete only supported and confirmed, show denied/validation/stale states; password handling masked.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Cards with username/role/status, actions menu, full-screen form.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Generate accounts table + edit drawer at desktop, mobile card list, protected account disabled.
Required composition: Compact tactical table: search, role/status filters, name/username, role, active state and permitted actions; header CTA tambah akun only if allowed. Drawer form with field labels, error and confirmation; never show passwords in list.
Data and role constraints: Synthetic accounts, no actual emails, role changes respect protected owner and effective role. Existing account CRUD retained; no bulk destructive behavior proposed. Audience: Management/Superadmin according to existing policy.
Mobile variant: Cards with username/role/status, actions menu, full-screen form.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] No escalation through View As; no plaintext secret; all supported actions retained.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
