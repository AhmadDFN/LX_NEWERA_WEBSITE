# REF-26 — System — Security / MFA
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
System — Security / MFA. Audience: Authenticated owner, password confirmation per backend. Existing/proposed route mapping: /settings/security — settings/Security.svelte; auth/ConfirmPassword, TwoFactorChallenge. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Quiet terminal workspace; password section, MFA/passkey/status controls only as currently supported; re-auth dialog with explicit purpose, no exposed codes. Security status honest. High-risk action confirm.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). Dimensions are flexible starting targets.
### Environmental Art Direction — Account security terminal
Muted slate secure-room surface, gold key motif decorative at edge; form background opaque and no simulated QR codes/data in art.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ SYSTEM | SECURITY / password confirmation if required ]
[ Password update / MFA status ]
[ Enroll or recovery only if supported ]
[ Confirm sensitive action / status ]
```
Max880, stacked sections padding24 gap20, fields44–48, dialog480.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Password field | 44–48, label14 | Masked, reveal only explicit, safe validation |
| MFA status | row56 | Actual status or unknown; no simulated enabled |
| Challenge | modal480, 44px fields | Re-auth scope, errors generic |
| Recovery display | dedicated authorized step | No secret in concept frame; placeholder DEMO |
| Save | 44px gold | Existing Fortify flow and restrictions |
### Concept-art and data correction
No actual QR/recovery codes, unsupported passkeys/sessions, or View As bypass. Keep real auth middleware.

## Content and data contract
No actual passwords/recovery codes/QR secrets, use masked placeholder DEMO. Do not imply unsupported sessions management. Preserve Fortify and privilege gates.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Change password, enrollment/recovery flow if supported, re-auth, validation, cancel, session expired. No disable MFA shortcut in View As.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
One-column form, readable MFA steps, no cropped QR placeholder.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Generate password and MFA challenge states separately, not real credentials.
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
