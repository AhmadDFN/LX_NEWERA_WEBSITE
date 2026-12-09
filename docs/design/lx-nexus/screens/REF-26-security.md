# REF-26 — System — Security / MFA
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
System — Security / MFA. Audience: Authenticated owner, password confirmation per backend. Existing/proposed route mapping: /settings/security — settings/Security.svelte; auth/ConfirmPassword, TwoFactorChallenge. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Quiet terminal workspace; password section, MFA/passkey/status controls only as currently supported; re-auth dialog with explicit purpose, no exposed codes. Security status honest. High-risk action confirm.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
No actual passwords/recovery codes/QR secrets, use masked placeholder DEMO. Do not imply unsupported sessions management. Preserve Fortify and privilege gates.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Change password, enrollment/recovery flow if supported, re-auth, validation, cancel, session expired. No disable MFA shortcut in View As.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
One-column form, readable MFA steps, no cropped QR placeholder.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Generate password and MFA challenge states separately, not real credentials.
Required composition: Quiet terminal workspace; password section, MFA/passkey/status controls only as currently supported; re-auth dialog with explicit purpose, no exposed codes. Security status honest. High-risk action confirm.
Data and role constraints: No actual passwords/recovery codes/QR secrets, use masked placeholder DEMO. Do not imply unsupported sessions management. Preserve Fortify and privilege gates. Audience: Authenticated owner, password confirmation per backend.
Mobile variant: One-column form, readable MFA steps, no cropped QR placeholder.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] No secret in screenshots, existing authentication path unchanged.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
