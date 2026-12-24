# REF-25 — System — Profile & Personal Roster
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
System — Profile & Personal Roster. Audience: Authenticated account owner. Existing/proposed route mapping: /settings/profile — settings/Profile.svelte. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Personal profile panel, avatar editor and roster self-service fields permitted by backend; clear separation account identity vs public roster info; preview consent and privacy labels. Gold save, secondary cancel.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). Dimensions are flexible starting targets.
### Environmental Art Direction — Personal quarters terminal
Quiet base lounge with defocused cool walls and warm gold accent; avatar/editor on solid surface, no fictitious operator photo.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ SYSTEM | PROFILE / account identity ]
[ Avatar + crop | permitted account fields ]
[ Personal roster / public consent / preview ]
[ Cancel / Save / separate danger zone ]
```
Max1040, avatar panel 30%, form70%, gap24; fields44; crop modal max560.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Avatar | 96px preview, change44 | Authorized asset or initials |
| Identity form | 44px fields label14 | Actual editable fields, validation |
| Roster section | pad20, rows44 | Explicit consent vs account profile |
| Crop | square preview, accessible controls44 | Upload progress, error, cancel |
| Danger zone | separate panel, confirm44 | Delete only if existing policy permits |
### Concept-art and data correction
No real credentials/contact data in demo; no invented level/presence or public consent. Preserve self-service authorization.

## Content and data contract
Synthetic identity, no actual email/phone. Consent explicitly chosen; private avatar via authorized endpoint, existing self-service restrictions. No invented rank.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Edit/save, avatar crop/upload, validation, unsaved warning, delete account only where backend permits with destructive confirmation and re-auth.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Stacked form, large avatar control, full-screen crop.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Generate profile editor + crop and consent state, mobile.
Required composition: Personal profile panel, avatar editor and roster self-service fields permitted by backend; clear separation account identity vs public roster info; preview consent and privacy labels. Gold save, secondary cancel.
Data and role constraints: Synthetic identity, no actual email/phone. Consent explicitly chosen; private avatar via authorized endpoint, existing self-service restrictions. No invented rank. Audience: Authenticated account owner.
Mobile variant: Stacked form, large avatar control, full-screen crop.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] No accidental public exposure, preserve current allowed fields, no role escalation.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
