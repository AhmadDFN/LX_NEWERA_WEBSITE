# REF-11 — Roster & Squad Hub
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
Roster & Squad Hub. Audience: Member published/authorized read; management edit via Command. Existing/proposed route mapping: /roster public existing consent-filtered; internal hub proposed. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Hangar/team bay art in header only; division tabs and team cards with name, counts from real data, member list/avatar and role. Search/filter, detail drawer. Preserve all existing LX divisions; competitive 3 selector not substitute for actual roster taxonomy.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). All dimensions are flexible starting targets.
### Environmental Art Direction — Personnel hangar
Distant hangar doors, blue-gray midground and warm gold banner light upper right; faint operator silhouettes only in art. Dark overlay .86 beneath member content. Keep real profile images independent.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ ROSTER / Division tabs / Search ]
[ Squad card | Squad card | Squad card ]
[ Selected team / member list | Profile drawer ]
```
Three cards min260px gap16, header56, roster rows grow; drawer440.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Division tabs | 44px, 3px stripe, icon22 | Name + accent, real taxonomy |
| Squad card | pad20, min160, title18–20 | Actual team/count; honest empty |
| Member row | 56–64px avatar40 gap12 | Authorized avatar/initials, role, name |
| Detail drawer | 440px, header56 | Permitted profile only |
| Search & actions | 44px | Clear filters; edit only authorized |
### Concept-art and data correction
No invented faces, team counts, online status or readiness. Preserve roster taxonomy and public consent.

## Content and data contract
Consent-aware avatars/profile; no private contacts or fabricated counts/presence. Demo names generic. Public roster remains unchanged; internal scope verified.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Open team/member, filter, reset; edit link only when authorized. Avatar fallback initials, empty team, load error, long names.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
One-column team cards, member list with readable labels, drawer detail.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Create roster bay with squad selector and member cards, not fake game-level stats; separate member/management affordance.
Required composition: Hangar/team bay art in header only; division tabs and team cards with name, counts from real data, member list/avatar and role. Search/filter, detail drawer. Preserve all existing LX divisions; competitive 3 selector not substitute for actual roster taxonomy.
Data and role constraints: Consent-aware avatars/profile; no private contacts or fabricated counts/presence. Demo names generic. Public roster remains unchanged; internal scope verified. Audience: Member published/authorized read; management edit via Command.
Mobile variant: One-column team cards, member list with readable labels, drawer detail.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] Preserve existing team/division names, consent visibility, no admin edit for member.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
