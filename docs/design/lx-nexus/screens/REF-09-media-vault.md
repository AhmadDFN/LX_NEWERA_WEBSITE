# REF-09 — Media Vault / Screenshot & VOD Center
Status: ready for future mockup generation; not generated or implemented. Batch C. New screen proposal, owner review pending.
## Purpose, audience & scope
Media Vault / Screenshot & VOD Center. Audience: Authenticated authorized read; Management/Superadmin manage. Existing/proposed route mapping: future. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
Review-suite backdrop; tabs Screenshots/VOD/All, search by match/game/division, grouped cards with thumbnail placeholder, title, match date and media type. Detail drawer or viewer, VOD external link labelled. Upload/edit only authorized.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
No invented screenshots of actual matches or fake map assets; demo neutral placeholders. Private media, approved VOD HTTPS provider only; no video uploads or remote fetch. No public URL/token.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Open image viewer, escape, next/prev optional, open validated YouTube in new tab, add caption/media with progress, errors, confirm remove where allowed. Missing/forbidden safe response.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
2-column grid only if labels fit; full viewer, one-column VOD cards, upload drawer.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Generate screenshot gallery and empty VOD tab, media detail labelled demo, no actual game evidence.
Required composition: Review-suite backdrop; tabs Screenshots/VOD/All, search by match/game/division, grouped cards with thumbnail placeholder, title, match date and media type. Detail drawer or viewer, VOD external link labelled. Upload/edit only authorized.
Data and role constraints: No invented screenshots of actual matches or fake map assets; demo neutral placeholders. Private media, approved VOD HTTPS provider only; no video uploads or remote fetch. No public URL/token. Audience: Authenticated authorized read; Management/Superadmin manage.
Mobile variant: 2-column grid only if labels fit; full viewer, one-column VOD cards, upload drawer.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] Authorization at server, no secret URLs, media grouped by actual match relation not duplicate storage.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
