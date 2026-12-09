# REF-20 — Command — Staff & Governance Profiles
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
Command — Staff & Governance Profiles. Audience: Management staff profiles; Superadmin protected staff/account functions. Existing/proposed route mapping: /management/staff, /superadmin/staff, /superadmin/official-staff — existing staff screens. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Two clearly scoped views: public staff profile presentation editor and owner account role governance. List role/title/photo/status, drawer with preview and save. Owner-only controls in separate section with lock icon and explanation.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). All dimensions are flexible starting targets.
### Environmental Art Direction — Governance profiles office
Dim command office with gold rim light and blurred cyan wall panels. Calm flat table, role-governance separately framed.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ XMB | STAFF PROFILES / scope banner ]
[     | Public profile list | selected editor ]
[     | title / visibility / avatar / save ]
[     | Owner governance separate view ]
```
List 60%, editor40% or drawer440; rows60; separate owner screen, not mixed controls.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Staff list | avatar40 rows60 | Title, public visibility, name |
| Profile editor | fields44 pad20 | Actual public fields, preview |
| Permission role | 44px separate section | Superadmin only; title not permission |
| Protected action | confirm and reauth | Existing policy only |
| Preview | aspect1:1/4:3 as supplied | Consent-aware fallback |
### Concept-art and data correction
No actual contact data or invented staff identity. Management cannot edit protected owner/roles.

## Content and data contract
No real identities/contact info. Do not equate staff title to permission role; protect reserved owner. Public visibility/consent and image permission separate.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Edit existing profile fields, avatar preview, save/cancel, role changes only authorized owner, password/MFA challenge if required. Validation and denied state.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Cards with staff display name and title; drawer full-screen.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Create Management profile editor and Superadmin staff governance comparison, no secret data.
Required composition: Two clearly scoped views: public staff profile presentation editor and owner account role governance. List role/title/photo/status, drawer with preview and save. Owner-only controls in separate section with lock icon and explanation.
Data and role constraints: No real identities/contact info. Do not equate staff title to permission role; protect reserved owner. Public visibility/consent and image permission separate. Audience: Management staff profiles; Superadmin protected staff/account functions.
Mobile variant: Cards with staff display name and title; drawer full-screen.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] Management cannot edit protected owner/roles, preserve actual routes and public consent.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
