# REF-14 — iZuna / Manual Discord Notification
Status: ready for future mockup generation; not generated or implemented. Batch C. New screen proposal, owner review pending.
## Purpose, audience & scope
iZuna / Manual Discord Notification. Audience: Management/Superadmin permitted; diagnostics owner-only. Existing/proposed route mapping: future manual V2; existing /management/calendar/{id}/discord and /superadmin/discord separate. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Notification console overlay from match detail: left safe match data, right Discord-like text fallback + compact embed preview, destination/division + verification status, role selection allowlist, Preview, Send, Reminder, Update, View on Discord. One action primary per state.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — design proposal
Primary frame 1920×1080; extrapolated from approved REF-01/02, not measured from a generated image. See [shared recipe](../visual-breakdown-standard.md). All dimensions are flexible starting targets.
### Environmental Art Direction — Communications console
Dark communications room, blurred cyan signal screens and amber status lamp. Preview plain dark reading surface, not simulated external send. No tokens or private content in backdrop.
### Spatial & Grid Architecture
```text
[ 64px utility header / 74px global navigation ]
[ Match detail / iZuna Preview / Destination ]
[ Safe match data 45% | Discord text + embed 55% ]
[ Allowed role selection | preview / status ]
[ Cancel | Send or Reminder / Update / View ]
```
Modal max1080 or dedicated page, 45:55 gap20, preview scroll max65vh, controls44.
### Extreme Component Micro-Spec
| Component | Geometry and alignment | Treatment and behavior |
|---|---|---|
| Destination | row56 label/channel state | Masked label, verify server; no webhook URL |
| Role selection | 44px check rows | Only approved IDs, names unknown role A/B/C DEMO |
| Text preview | pad16 body14–16 | Complete fallback schedule, link internal/authenticated |
| Embed | green/red/blue stripe4, title18 | Compact match info; same data as text |
| Action | 44px, one primary | Explicit confirmation, disabled if integration off |
| Delivery state | status row48 | Uncertain requires review, no blind resend |
### Concept-art and data correction
Never expose contacts/room credentials or actual mentions in mockup; no automatic send. Preserve exact 3 role IDs in functional spec.

## Content and data contract
Three owner-approved role IDs 1370396812267094036, 1374246948185313280, 1379031974773129380; names unverified label Role A/B/C DEMO, no real mention. No @everyone/@here. Link requires auth. No PIC/private notes/room credentials/media/URL secret. Integrations currently off.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Disabled when unavailable; confirmation destination/content/roles; progress then sent/failed/uncertain; uncertain -> manual review, no blind resend; update same message, ordinary edit no ping; reminder deliberate. No automatic posts.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Full-screen preview scroll, actions at bottom, destination visible above confirm.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Apply environmental layers, wireframe, micro-spec and concept-art correction above. Page-specific direction: Generate manual preview and uncertain/disabled states; text + embed no external send, no live URLs or secret.
Required composition: Notification console overlay from match detail: left safe match data, right Discord-like text fallback + compact embed preview, destination/division + verification status, role selection allowlist, Preview, Send, Reminder, Update, View on Discord. One action primary per state.
Data and role constraints: Three owner-approved role IDs 1370396812267094036, 1374246948185313280, 1379031974773129380; names unverified label Role A/B/C DEMO, no real mention. No @everyone/@here. Link requires auth. No PIC/private notes/room credentials/media/URL secret. Integrations currently off. Audience: Management/Superadmin permitted; diagnostics owner-only.
Mobile variant: Full-screen preview scroll, actions at bottom, destination visible above confirm.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] No automatic activation, correct roles scope, no fake sent state unless DEMO, explicit action.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
