# REF-21 — Command — Excel Roster Import
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
Command — Excel Roster Import. Audience: Management authorized. Existing/proposed route mapping: /management/roster/import — admin/Import.svelte. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Step workspace Download template → Choose file → Preview validation → Confirm import → Summary. Large drop zone with accessible file chooser; table of rows and errors, success/failed count only from backend. No generic upload illustration replacing controls.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
Demo 3 valid/1 invalid fictional row; no real Excel content. Preview/commit semantics must follow existing backend; if preview capability missing label proposal, not existing feature.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Download template, select/replace file, review errors, explicit submit, progress/error and safe retry policy; no duplicate accidental upload. Confirm partial import behavior only per actual backend.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Stepper vertical, errors grouped with row numbers, review table bounded scroll.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Generate preview and invalid-row state, separate mobile; no actual file upload.
Required composition: Step workspace Download template → Choose file → Preview validation → Confirm import → Summary. Large drop zone with accessible file chooser; table of rows and errors, success/failed count only from backend. No generic upload illustration replacing controls.
Data and role constraints: Demo 3 valid/1 invalid fictional row; no real Excel content. Preview/commit semantics must follow existing backend; if preview capability missing label proposal, not existing feature. Audience: Management authorized.
Mobile variant: Stepper vertical, errors grouped with row numbers, review table bounded scroll.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] No silent import; clear format/error and real operation result; existing template access preserved.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
