# REF-24 — Command — System Governance & Discord Diagnostics
Status: ready for future mockup generation; not generated or implemented. Batch D. New screen proposal, owner review pending.
## Purpose, audience & scope
Command — System Governance & Discord Diagnostics. Audience: Superadmin effective role only. Existing/proposed route mapping: /superadmin/system, /superadmin/discord — admin/System.svelte and DiscordCenter.svelte. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Separate governance and diagnostics tabs/pages; feature flag list current state/description, risk label and confirmation; Discord division status read-only masked destination, last verification if available, no secret. Persistent View As and owner authorization notices.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). Dimensions are flexible starting targets.
### Environmental Art Direction — Owner governance control station
Low-light terminal room with thin amber edge lights and dark cyan rear panels; no readable fake system diagnostics. Solid setting list. Dangerous actions visibly separate.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ COMMAND / SUPERADMIN / role banner ]
[ XMB | System flags | Discord diagnostics ]
[     | status / description / verified action ]
[     | confirmation or MFA challenge ]
```
Header56, list rows64–80, pad20, modal max480; separate diagnostics tab44.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Flag row | 64–80px label14–16 | OFF/ON from actual state, explanation |
| Diagnostics | rows56 | Masked destination, unknown if unverified |
| Action | 44px confirm | Owner-only, explicit risk, MFA |
| Status banner | padding16 | No fake live healthy state |
| Dialog | max480 width | Confirm/cancel, progress and error |
### Concept-art and data correction
No tokens, URL secrets, or automatic activation. Both integration flags currently off; no management access.

## Content and data contract
Current integrations off; do not imply live bot healthy or enable by design. Runtime flag mutations only existing supported actions and explicit consent; no secret input/output in preview.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Read diagnostics, explicit permitted flag action with confirm, privilege challenge, status/error; no auto enable, no live notification. Links to manual preview separate.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Single-column settings and status cards, confirmation full width.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Generate owner governance and Discord diagnostics as separate frames with OFF/unknown states.
Required composition: Separate governance and diagnostics tabs/pages; feature flag list current state/description, risk label and confirmation; Discord division status read-only masked destination, last verification if available, no secret. Persistent View As and owner authorization notices.
Data and role constraints: Current integrations off; do not imply live bot healthy or enable by design. Runtime flag mutations only existing supported actions and explicit consent; no secret input/output in preview. Audience: Superadmin effective role only.
Mobile variant: Single-column settings and status cards, confirmation full width.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] No management access, no exposed token/webhook URL, no automatic writes.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
