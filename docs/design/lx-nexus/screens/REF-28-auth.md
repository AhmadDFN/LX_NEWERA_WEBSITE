# REF-28 — Login & Authentication States
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
Login & Authentication States. Audience: Guest/auth challenge as appropriate. Existing/proposed route mapping: auth/Login, ForgotPassword, ResetPassword, VerifyEmail, ConfirmPassword, TwoFactorChallenge. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
LX base exterior muted full-bleed background, centered readable form panel or desktop side composition; logo official, no global private nav before auth. Separate frames for existing auth routes (only enabled ones), clear field labels, errors and return path.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). Dimensions are flexible starting targets.
### Environmental Art Direction — Base entrance checkpoint
Exterior command base at blue hour, hangar on right, muted snow/sky. Dark localized overlay behind form; official LX brand. No authenticated navigation or private content.
### Spatial & Grid Architecture
```text
[ Public LX brand only; no authenticated shell ]
[ LX brand / public return ]
[ cinematic base exterior | LOGIN form panel ]
[ username/email as supported / password / submit ]
[ recovery only if enabled / error or challenge ]
```
Desktop form max420–480, padding32, fields48; center or 55:45 composition; mobile single column.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Brand | 42px mark, title28–32 | Official LX, no copied game logos |
| Form | pad24–32, gap16 | Actual auth fields, accessible labels |
| Input | 48px, error below | Masked placeholder, no actual password |
| CTA | 48px gold | Loading and disabled, no fake SSO |
| Challenge | separate 420px panel | MFA/confirm/recovery enabled paths only |
| Errors | inline readable14 | Generic safe error and retry |
### Concept-art and data correction
No private shell before auth, no unsupported signup/recovery, no actual credentials or QR. Existing auth route behavior preserved.

## Content and data contract
No real credentials. Username/email labels follow actual auth backend; no fabricated SSO or sign-up if disabled. No change to public home or auth policy.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Login, recovery only if enabled, verification/challenge, password confirmation; loading/error/rate limit messages, safe generic failure; session timeout leads login.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
One column, keyboard-safe, full labels, no art crowding.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Generate separate Login and MFA challenge, plus supported recovery/verification states, mark placeholders DEMO.
Required composition: LX base exterior muted full-bleed background, centered readable form panel or desktop side composition; logo official, no global private nav before auth. Separate frames for existing auth routes (only enabled ones), clear field labels, errors and return path.
Data and role constraints: No real credentials. Username/email labels follow actual auth backend; no fabricated SSO or sign-up if disabled. No change to public home or auth policy. Audience: Guest/auth challenge as appropriate.
Mobile variant: One column, keyboard-safe, full labels, no art crowding.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] No sensitive inputs visible; no false available routes; accessible focus and errors.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
