# REF-01 — Lobby / Member Command Hub
Status: ready for future mockup generation; not generated or implemented. Batch A. Visual direction owner-approved; this is corrected specification.
## Purpose, audience & scope
Lobby / Member Command Hub. Audience: Member; Management/Superadmin see permitted extra controls. Existing/proposed route mapping: /dashboard — existing Dashboard.svelte. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
REF-01 external base; operator silhouette left, snowy hangar right, amber LX banner. 64 header + 72 tile bar; hero WELCOME TO / LUXURY ELITE at 56–68px with subtitle. Under hero 44% Next Match vs 56% right summary; right top Daily Briefing 56:44 Roster Status, bottom Recent Activity full-width. Chamfered gold Next Match, navy glass secondary. Metadata date/room/start/mode; include match details CTA.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Content and data contract
Use demo PR1ME fixture; no LV67, invented readiness %, fake presence or inbox. Briefing only real approved notices; unknown roster counts dash; recent activity safe member-visible only. Member cannot see Command or negotiation; management can see allowed contextual items. Portal LX link preserved.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Select tile directly, open Next Match detail or calendar; click roster summary opens Roster; announcement detail only if available; no phantom icons. No match: 'Belum ada scrim terjadwal' + Jadwal LX. Show initial empty and filtered/connection error.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Mobile crop base right with title on dark overlay, next match full width, then briefing, roster, activity. Tablet 2 columns where fit. Short laptop hero 1–2 lines.
Desktop 1440x900 baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Create REF-01 faithful full-screen command base composition, not generic admin cards. Show honest demo date and +15; official logo placeholder if unavailable. One focus gold Lobby. No left sidebar.
Required composition: REF-01 external base; operator silhouette left, snowy hangar right, amber LX banner. 64 header + 72 tile bar; hero WELCOME TO / LUXURY ELITE at 56–68px with subtitle. Under hero 44% Next Match vs 56% right summary; right top Daily Briefing 56:44 Roster Status, bottom Recent Activity full-width. Chamfered gold Next Match, navy glass secondary. Metadata date/room/start/mode; include match details CTA.
Data and role constraints: Use demo PR1ME fixture; no LV67, invented readiness %, fake presence or inbox. Briefing only real approved notices; unknown roster counts dash; recent activity safe member-visible only. Member cannot see Command or negotiation; management can see allowed contextual items. Portal LX link preserved. Audience: Member; Management/Superadmin see permitted extra controls.
Mobile variant: Mobile crop base right with title on dark overlay, next match full width, then briefing, roster, activity. Tablet 2 columns where fit. Short laptop hero 1–2 lines.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] Preserve reference 44:56 on wide desktop; no fake counts, two main tasks visible, no Command tile for member.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
