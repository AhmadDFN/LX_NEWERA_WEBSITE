# REF-13 — System / Control Center
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
System / Control Center. Audience: Authenticated user; privileges for additional actions. Existing/proposed route mapping: /settings redirects profile; /settings/appearance etc existing. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Terminal lounge; tabs Profile, Security, Appearance and Quick Controls. Summary current account, theme choice, privacy and session notices, direct logout. Control Center overlay optional quick theme/reduced effects and return to previous screen; actual settings subpages below.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). All dimensions are flexible starting targets.
### Environmental Art Direction — Terminal lounge
Quiet terminal bay with dim blue-gray wall and thin cyan strip upper right, small amber light at desk. Background only at margins; opaque settings panels.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ SYSTEM active / account role ]
[ Profile | Security | Appearance | Quick controls ]
[ Account summary | setting links | Logout ]
[ Control Center overlay when invoked ]
```
Content max1040, 2-column 60:40; header56; menu rows56; control sheet width420–520.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Tabs | 44px underline3 | Selected gold, direct navigation |
| Account summary | pad20 avatar48 | Real role/status only |
| Settings row | min56 icon24 | Label + explanation + chevron |
| Quick controls | drawer 460, 44px controls | Theme supported; low effects proposed |
| Logout | 44px secondary | Explicit action, reauth if existing policy |
### Concept-art and data correction
No fake sound, inbox, gamepad, session tools or MFA status. Only supported settings enabled.

## Content and data contract
No fake settings (inbox, sound, presence, unsupported gamepad), no secret/passkey shown. Show real MFA status or unknown; no toggle without backing.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Open profile/security/theme, logout confirmation if needed; modal Escape/focus return; password re-confirmation handled in security.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Single-column settings list, Control Center bottom sheet, no dense nested menu.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Generate compact System landing and Control Center overlay, real controls only.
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
