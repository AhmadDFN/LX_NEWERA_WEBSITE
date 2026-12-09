# REF-13 — System / Control Center
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
System / Control Center. Audience: Authenticated user; privileges for additional actions. Existing/proposed route mapping: /settings redirects profile; /settings/appearance etc existing. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Terminal lounge; tabs Profile, Security, Appearance and Quick Controls. Summary current account, theme choice, privacy and session notices, direct logout. Control Center overlay optional quick theme/reduced effects and return to previous screen; actual settings subpages below.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
No fake settings (inbox, sound, presence, unsupported gamepad), no secret/passkey shown. Show real MFA status or unknown; no toggle without backing.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Open profile/security/theme, logout confirmation if needed; modal Escape/focus return; password re-confirmation handled in security.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Single-column settings list, Control Center bottom sheet, no dense nested menu.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Generate compact System landing and Control Center overlay, real controls only.
Required composition: Terminal lounge; tabs Profile, Security, Appearance and Quick Controls. Summary current account, theme choice, privacy and session notices, direct logout. Control Center overlay optional quick theme/reduced effects and return to previous screen; actual settings subpages below.
Data and role constraints: No fake settings (inbox, sound, presence, unsupported gamepad), no secret/passkey shown. Show real MFA status or unknown; no toggle without backing. Audience: Authenticated user; privileges for additional actions.
Mobile variant: Single-column settings list, Control Center bottom sheet, no dense nested menu.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] All old settings accessible; no exposed sensitive values; role and View As state clear.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
