# REF-27 — System — Appearance
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
System — Appearance. Audience: Authenticated user. Existing/proposed route mapping: /settings/appearance — settings/Appearance.svelte. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Theme selector preview cards Dark/Light/System per actual support; proposed low-effects separate, showing same layout mini preview. Explanatory copy and clear selected state. No hero distraction.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). Dimensions are flexible starting targets.
### Environmental Art Direction — Interface customization bay
Dark terminal wall with 3 small theme-preview surfaces; cinematic imagery only inside preview cards. Theme colors follow DESIGN, not arbitrary palettes.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ SYSTEM | APPEARANCE ]
[ Dark preview | Light preview | System preview ]
[ Low effects (planned) / explanatory text ]
[ selection state / save only if supported ]
```
Max1120, 3 equal cards min240, gap16; previews aspect16:9; control rows56.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Theme card | pad16, preview16:9, target44 | Selected gold border+check, not color alone |
| Preview | same layout, actual palette | No new theme identity |
| Low effects | row56 | Proposal label until backed; not fake toggle |
| Control | 44px | Current theme persistence behavior |
| Feedback | status text14 | No false saved state |
### Concept-art and data correction
Preserve existing theme choices, no force dark or fake runtime low-effects option.

## Content and data contract
Existing theme preference retained; low-effects proposed until implementation. No pretend saved setting when not backed.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Select theme preview/commit according to current preference mechanism, keyboard, system follow, reset only if supported.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Stack choices, large touch targets.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Generate dark/light/system choice screen and low-effects labelled planned, maintain exact palette.
Required composition: Theme selector preview cards Dark/Light/System per actual support; proposed low-effects separate, showing same layout mini preview. Explanatory copy and clear selected state. No hero distraction.
Data and role constraints: Existing theme preference retained; low-effects proposed until implementation. No pretend saved setting when not backed. Audience: Authenticated user.
Mobile variant: Stack choices, large touch targets.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] No loss of preference, no forced dark, focus and labels visible.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
