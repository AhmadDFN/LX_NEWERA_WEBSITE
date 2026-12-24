# LX NEXUS — Shared Design System
Status: planning only · visual direction approved for REF-01/02; new screen and token specifics proposed pending review. This document normalizes the original master brief and REF analyses; functional rules in Phase 2B contract override visual convenience. No runtime work authorized.

## 1. Visual Theme & Atmosphere
One world: Luxury Elite military command base at blue hour. Lobby looks out onto snowy mountains, hangar, warm banners, operator silhouette left; Scrim Center enters the same base's holographic command room. Other modules are rooms of the same base: records archive, media review suite, roster hangar, system terminal. Cinematic image is scenery, never flattened functional UI. Workspaces use darker controlled backgrounds; design for reading and rapid work, not a game poster. PS5/XMB inspiration is selection hierarchy and contextual navigation, not Sony branding. Preserve original LX brand marks only from approved assets. Dark is primary; light and low-effects variants mandatory.

## 2. Color
| Semantic token | Dark | Light proposal | Application |
|---|---|---|---|
| canvas | #060C14 | #EDF2F6 | main fallback |
| tactical navy | #070E18 | #E5EBF1 | background base |
| slate | #0D1B2A | #FFFFFF | work surface |
| panel | #111F30 | #FFFFFF | cards |
| raised | #192B3C | #F4F7FA | input/dialog |
| border | #34485A | #A5B4C2 | control boundary |
| primary text | #F3F6FA | #142335 | body |
| secondary text | #B7C5D3 | #40566A | secondary |
| muted text | #91A2B5 | #536779 | labels |
| LX gold | #E9BA59 | #76500F | selection, focal edge |
| champagne | #FFF0C4 | #F7E8BE | decorative highlight |
| bronze | #9E7222 | #76500F | gold depth |
| cyan | #44D9F2 | #086B83 | focus / instrumentation |
| warfare | #22C55E | #166534 | division stripe |
| detonation | #EF4444 | #B91C1C | division stripe |
| operation | #3B82F6 | #1D4ED8 | division stripe |
| warning | #F5B942 | #854D0E | conflict / review |
| danger | #F87171 | #B91C1C | error |
| neutral | #94A3B8 | #475569 | unknown/pending |
Reference glass: rgba(13,24,38,.78) with 78–86% overlay in tactical workspace; adjust against actual backdrop. Gold active tile uses #FFE6A3 edge (decorative highlight #FFF3C4), dark gold fill, small glow. Gold is not warning; division color is never outcome/status. Text normal 4.5:1, large 3:1, important UI boundaries/focus 3:1 target; verify actual colors against artwork. Light values are proposals, not validated contrast results.

## 3. Typography
Use licensed or already available geometric/condensed display for hero only, with italic weight 700–800; fallback existing sans, no extra dependency assumed. Body: existing readable sans, 14–16 px desktop and mobile 14–16; headings 28–40 desktop/22–28 mobile; hero 56–68 desktop/28–38 mobile, metadata >=12, form labels >=14, tabular numerals for score/date/time. Title/short nav uppercase; Indonesian body sentence case, fixed English gaming terms in glossary. No stencil or metallic fill on data tables. No invented player level, online indicator, readiness or inbox.

## 4. Spacing & Grid
4 px base; 8/12/16/24/32/40 gaps, 24–40 desktop outer, 16 tablet/mobile. At 1920x1080/1440x900: 12-col fluid grid, global utility 64 px, global tile strip 74 px at 1920, 72 px compact desktop; at 1366x768 compact hero and 24 margin. Context rail 220–240 px on wide workspace; collapse at <=1024 to tabs/drawer. Lobby 45:55 at 1920, 44:56 at 1440 split with right 56:44 cards and full activity below. No fixed viewport height; content scrolls. 375/390 mobile one column, safe-area bottom; touch 44x44 target. Test zoom 200%. Scroll region only for meaningful data table/calendar, not whole viewport.

## 5. Layout & Composition
Global header LX mark + LX NEXUS + utility/profile. Seven conceptual destinations: Lobby, Scrim Center, Roster, Battle Records, Media Vault, Command Center, System; render only authorized/available items. Top tiles parallelogram visual skew -12 degrees with upright text; rectangular accessible hit area, no clipping. Lobby no permanent sidebar. Contextual XMB rail only inside module: active item gold, rest quiet. Main content has one focal hero or task; avoid hero on every admin page. Scrim selector three wide colored division cards + compact Semua Divisi filter default (proposal resolving REF-02 four equal cards). Mobile bottom Lobby/Scrim/Roster/More, Records optional fifth after testing; More hides unauthorized items, no hover reliance.

## 6. Components
- Global tile: 74 px at 1920, 72 px compact desktop, icon 22–26, label 14–16, active gold edge 1–2px + restrained glow. Focus cyan outline 2px offset, selected separate from focus.
- Hero chamfer 8–14px; one dominant gold frame, other cards calm border 1px, radius 6–12 (Lobby secondary decorative small chamfers optional). No decorative bevel on every input.
- Versus banner: approved LX mark, opponent initials if logo not supplied, gold VS, blue vs crimson decoration distinct from division stripe. Metadata room/start/date/map/series independent of artwork. Always include DEMO label on fictional/illustrative values.
- Buttons: solid gold with dark text for one primary action, secondary navy outline, danger explicit text and confirmation; disabled explanation. No hover-only actions.
- Division chip: colored stripe + icon + label. Status chip text + icon and distinct semantic color, neutral pending, amber negotiation/review, green confirmed, neutral cancelled, no color-only status. Win/loss/draw labels independent of division.
- Inputs: label above, helper/error below, 44 px height target; real date/time and select states; long text wraps; preserve unsaved work.
- Calendar: per-event accent, never whole cell painted by one event. Show up to 2–3 entries +N; selected day list sorted by room. Today gold outline separate from selected.
- Tables: sticky local header only if safe; search/filter/count and pagination; responsive cards or bounded scroll. Redact fields at server projection; visual hiding is not authorization.
- Dialog/drawer: visible title, close, focus trap/return, confirmation for destructive/external action, no action behind backdrop. Toast/status accessible.
- All components: normal, focus, hover, pressed, disabled, pending, error, empty, forbidden; no fake enabled actions.

## 7. Motion & Interaction
Hover/focus 100–160 ms, tile 150–220, background crossfade 200–350, drawer 160–240; transform/opacity only where practical, no layout jumps. Click/tap activates directly; hover never navigates. Tab/Shift+Tab natural, arrow within tile/tab group optional, Enter/Space activate, Escape closes; don't trap keyboard outside modal. Deep links and Back preserve filters; clear pending changes prompt. Reduced motion immediate or short opacity, no scale/parallax/continuous glow. No autoplay audio/video, forced fullscreen, custom cursor or gamepad requirement. No animation delays for loading.

## 8. Voice & Brand
Luxury Elite official identity; LX NEXUS working interface name. Indonesian task copy; consistent Lobby, Scrim Center, Jadwal, Hasil, Roster, Battle Records, Media Vault, Command Center, System. Use Open Room, Start Game, Fixed N, BO odd, Attack/Defend, BID/NEGOTIABLE/CONFIRMED as defined. Error text tells next action without exposing secrets. Real counts or honest empty state. Existing understated iRzell credit preserved, never invent a logo or title.

## 9. Anti-patterns
No generic SaaS sidebar on Lobby, purple gradient blobs, giant glow everywhere, bento card spam, text baked into artwork, fake map screenshots, fake stats, fictitious levels/presence, duplicated match data, colored calendar day masking multiple divisions, copied PlayStation/Delta Force logos, inaccessible controls, tiny labels, whole-screen horizontal scrolling, always-on animation, unauthorized contact or media, real webhook send during mockups. No production credentials, private data, or automatic activation in artifacts.

Read [visual-breakdown-standard.md](visual-breakdown-standard.md) for shared micro geometry, reference reconciliation and per-page breakdown method. Read [design-contract.md](design-contract.md), [responsive.md](responsive.md), [data-and-states.md](data-and-states.md) before designing any page. All values beyond approved visual references are reviewable proposals.
