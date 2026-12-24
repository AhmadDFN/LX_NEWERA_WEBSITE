# REF-01 — Lobby / Member Command Hub
Status: ready for future mockup generation; not generated or implemented. Batch A. Visual direction owner-approved; this is corrected specification.
## Purpose, audience & scope
Lobby / Member Command Hub. Audience: Member; Management/Superadmin see permitted extra controls. Existing/proposed route mapping: /dashboard — existing Dashboard.svelte. No new routes created in this task; feature presence must be verified before implementation.
## Spatial composition and art direction
REF-01 external base; operator silhouette left, snowy hangar right, amber LX banner. 64 header + 74 tile bar at 1920 (72 compact); hero WELCOME TO / LUXURY ELITE at 56–68px with subtitle. Under hero 45% Next Match vs 55% right summary at 1920 (44:56 compact); right top Daily Briefing 56:44 Roster Status, bottom Recent Activity full-width. Chamfered gold Next Match, navy glass secondary. Metadata date/room/start/mode; include match details CTA.
Use shared header/tile/submenu geometry, 12-col grid, spacing, text sizes and panel tokens from [DESIGN.md](../DESIGN.md). One focal point only; decorative art behind contrast-controlled surfaces.
## Extreme Visual Breakdown v2 — observed reference analysis + corrected proposal
Source: [owner-supplied REF-01 v2](../sources/REF-01-visual-analysis-v2.md). Primary 1920×1080. Descriptive geometry, not measured pixel coordinates. [Shared recipe](../visual-breakdown-standard.md) is authoritative.
### Environmental Art Direction
Full-bleed night-blue snowy valley. Background: distant craggy peaks and desaturated cloud cover, one helicopter high middle as static visual motif. Midground right-center: massive concrete hangar with tall black/gold LX banner lit from below, satellite dish upper right, small red aviation lights, flags along perimeter. Lower-right control building: LUXURY ELITE / COMMAND BASE /// signage if official approved asset, panoramic cyan windows with operator silhouettes. Foreground left medium close-up operator facing right, headset, helmet, gold LX patch; lower-right defocused crate. Preserve clear negative space behind welcome headline; do not let operator cover cards or text. Palette #0A1522–#1B3148, amber #E9BA59, cyan #44D9F2. Static background layers, no mandatory 3D. Local scrim rgba(4,9,16,.94) over upper 0–140px fading below, local darkening behind hero; panels opaque enough for contrast.
### Spatial & Grid Architecture
```text
1920×1080 reference (scroll if content grows)
[ LX emblem / wordmarks                         utility / avatar ]
[ LOBBY* ][ SCRIM ][ ROSTER ][ RECORDS ][ MEDIA ][ COMMAND* ][ SYSTEM ]
[ operator | WELCOME TO ///           mountains + command hangar ]
[          LUXURY ELITE / subtitle                               ]
[ NEXT MATCH 45%              | DAILY BRIEFING 56% | ROSTER 44% ]
[ LX blue / VS / PR1ME red    | 3–4 approved lines | real count ]
[ date / room / start / mode | RECENT ACTIVITY (full right)    ]
[ DETAIL MATCH / JADWAL      | timestamped safe activity       ]
[ LX NEXUS / existing developer credit                         ]
```
Command only for authorized roles. At 1920 use 32px outer padding, 24px column gap, 45:55 main split and 56:44 inner summary. 1440 use 44:56. Hero top after tile strip 32–48px, title 58–68px, subtitle 14–16px, gap to grid 24px. No permanent sidebar.
### Extreme Component Micro-Spec
| Component | Geometry / alignment | Appearance / copy |
|---|---|---|
| Header branding | 64px; emblem 42px, 32px vertical divider, gap 12–16 | official LX, uppercase wordmark 14–16, small decorative subline only if readable |
| Profile capsule | avatar 40×40, border 1.5px gold, radius 4, identity 14–16, role 12–14, chevron | real identity; no online/level bar; bell only when feature exists |
| Global tiles | 74px, gap10, -12° visual skew, icon22–26, upright 14px label | active gradient gold .28/.18/.45, 1.5px #FFE6A3, bottom 3px gold, idle navy glass |
| Welcome hero | WELCOME TO 24–28 bold italic; LX 58–68 heavy italic; subtitle 14–16 | #FFF3C4→#E9BA59→#B58124 decorative gradient, restrained shadow; gold /// motif |
| Next Match | title strip 44px, chamfer 12px, banner approx 180–220px, metadata 4 columns min64px high, CTA 44px | 1.5px gold frame, two facing silhouettes blue/crimson, gold VS, official LX and PR1ME text monogram; separate date/room/start/mode; no game scores |
| Briefing | title 44px, padding16–20, rows min32px | rgba(10,19,31,.82), dim holographic map right, hollow gold diamond marker, authorized notices only |
| Roster | title44, pad16, value36px, label14px | cyan 78px ring / 6px track only if verified fraction available and named; otherwise neutral count/list CTA, no READY |
| Activity | title44, rows48–56, divider .08, timestamp right | darkened hangar crop; icon + safe message + date; 12px+ timestamps; no private audit |
| Footer | in document flow; 12px+ | LX NEXUS identity + existing iRzell credit; no invented app version |
### Concept-art correction matrix
| Source illustration | Required correction |
|---|---|
| Jan 25 2025, room 19:30/start20:00 | DEMO Rab 09 Des 2026, 20:00/20:15; actual dates dynamic |
| LV67, progress bar, green online dot | remove; display real account role only |
| bell unread dot and mail | show only verified supported notifications; hide inbox if absent |
| 24/26 and 92% READY | actual authorized count; no readiness ratio without defined metric |
| patch v1.8.4, briefing slots, named activity | approved real records or honest empty; generic DEMO if mockup only |
| wing/crown, P logo | approved LX original, opponent text monogram; no invented brand |
| 9–11px type, all-card clipping | decorative only; functional floors, rectangular hit area, focus visible |

## Content and data contract
Use demo PR1ME fixture; no LV67, invented readiness %, fake presence or inbox. Briefing only real approved notices; unknown roster counts dash; recent activity safe member-visible only. Member cannot see Command or negotiation; management can see allowed contextual items. Portal LX link preserved.
See [data-and-states.md](../data-and-states.md). No secrets; no invented real status. All mock fixture content DEMO.
## Interaction flow and state variations
Select tile directly, open Next Match detail or calendar; click roster summary opens Roster; announcement detail only if available; no phantom icons. No match: 'Belum ada scrim terjadwal' + Jadwal LX. Show initial empty and filtered/connection error.
Generate normal populated or honest empty, loading skeleton, filtered empty where relevant, error, denied/unavailable, keyboard focus; for writes also validation, saving, success and version conflict. Controls labelled and visible, no hover-only actions; role checks server-side in future.
## Responsive and accessibility
Mobile crop base right with title on dark overlay, next match full width, then briefing, roster, activity. Tablet 2 columns where fit. Short laptop hero 1–2 lines.
Primary reference 1920x1080; desktop 1440x900 operational baseline, check 1366x768, tablet 1024x768 and mobile 390x844/375x812. Use 44px touch targets and readable 14–16px text. Light and low-effects reuse structure. See [responsive.md](../responsive.md).
## Copy-ready generation prompt
Read ../visual-breakdown-standard.md, ../DESIGN.md, ../data-and-states.md, ../responsive.md, ../themes-motion.md and ../design-contract.md. Use REF-01 and REF-02 as visual anchors when supplied; do not claim to have seen missing images. Output a static high-fidelity UI frame, not a website implementation. Maintain identical LX shell and semantic tokens. Separate each requested viewport/state into its own frame; use ID/theme/role/viewport/DEMO label in metadata outside canvas where possible. No live data, code, external sends or production edits.
Page-specific direction: Create REF-01 faithful full-screen command base composition, not generic admin cards. Show honest demo date and +15; official logo placeholder if unavailable. One focus gold Lobby. No left sidebar.
Required composition: REF-01 external base; operator silhouette left, snowy hangar right, amber LX banner. 64 header + 72 tile bar; hero WELCOME TO / LUXURY ELITE at 56–68px with subtitle. Under hero 44% Next Match vs 56% right summary; right top Daily Briefing 56:44 Roster Status, bottom Recent Activity full-width. Chamfered gold Next Match, navy glass secondary. Metadata date/room/start/mode; include match details CTA.
Data and role constraints: Use demo PR1ME fixture; no LV67, invented readiness %, fake presence or inbox. Briefing only real approved notices; unknown roster counts dash; recent activity safe member-visible only. Member cannot see Command or negotiation; management can see allowed contextual items. Portal LX link preserved. Audience: Member; Management/Superadmin see permitted extra controls.
Mobile variant: Mobile crop base right with title on dark overlay, next match full width, then briefing, roster, activity. Tablet 2 columns where fit. Short laptop hero 1–2 lines.
Negative prompt: generic SaaS sidebar on Lobby, all-neon glow, unauthorized branding, random filler stats, unverified images, clipped text, decorative tiny labels, hidden required controls, extra unrelated modules, flattened screenshot-as-interface. No automatic Discord or backend work.
## Page acceptance
- [ ] Preserve reference 45:55 at 1920 and 44:56 at 1440; no fake counts, two main tasks visible, no Command tile for member.
- [ ] Shared shell, spacing, typography and identity consistent with approved anchor.
- [ ] Every state and role accurately labelled; no unverified real data.
- [ ] Mobile and short laptop usable; focus and contrast reviewed after rendering.
- [ ] Art/functional UI separated; no code or production change.
