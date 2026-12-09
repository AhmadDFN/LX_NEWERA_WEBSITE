# REF-22 — Command — Public Content & Recruitment
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
Command — Public Content & Recruitment. Audience: Management/Superadmin authorized. Existing/proposed route mapping: /management/content, /superadmin/content, /management/settings — existing Content/Settings. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Content operations tabs for actual public sections, recruitment settings, sponsors, preview cards; form editor with status/visibility label and explicit save. Do not redesign public site itself; preview small beside editor.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
Actual supported sections verify later; no invented sponsorship claim, contact, recruitment status. Existing sponsor image consent/security unchanged.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Choose section, edit, preview, save, cancel, upload image only if existing support. Explain publication impact; error/unsaved changes.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Section chips/drawer, form then preview, no side-by-side tiny text.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Generate content editor with draft placeholder, recruitment toggle only if supported, public preview panel.
Required composition: Content operations tabs for actual public sections, recruitment settings, sponsors, preview cards; form editor with status/visibility label and explicit save. Do not redesign public site itself; preview small beside editor.
Data and role constraints: Actual supported sections verify later; no invented sponsorship claim, contact, recruitment status. Existing sponsor image consent/security unchanged. Audience: Management/Superadmin authorized.
Mobile variant: Section chips/drawer, form then preview, no side-by-side tiny text.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] Existing content/recruitment paths mapped; no unsupported publish action or secret.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
