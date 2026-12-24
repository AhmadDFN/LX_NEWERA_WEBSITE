# LX NEXUS — Extreme Visual Breakdown Standard (v2)

Status: PLAN only. Adopt the owner's updated REF-01 analytical method, not every literal screenshot artifact. This standard enhances all 26 page specs; it does not approve previously unseen designs, code or generation. The source is [REF-01 visual analysis v2](sources/REF-01-visual-analysis-v2.md), 1920×1080. Source pixel values are descriptive estimates, not independently measured pixel coordinates. REF-02 retains its existing approved visual anchor. Other pages are authored proposals in the same world.

## Required structure for every page
1. Evidence and role: reference observed/provided versus design proposal, route/scope and frame dimensions.
2. Environmental art direction: background, midground, foreground, focal object, light sources, depth, overlay and safe text zones. Separate background asset from UI; art must not encode content or private data.
3. Spatial & grid architecture: ASCII wireframe; component order, relative width, alignment, vertical rhythm and overflow. Desktop primary 1920×1080; 1440×900 operational baseline; 1366×768 compact; 1024/768 tablet; 390/375 mobile.
4. Extreme component breakdown: per-region size, padding, typography, border, radius/chamfer, colors, icon, visual state, interaction and data source. Use shared tokens. Page dimensions are proposed starting targets, not fixed clipping boxes.
5. Data and concept-art audit: real/DEMO/unknown, role gates, no fictional claims, missing asset fallback.
6. State & responsive flow: current functional contract, keyboard, touch, contrast, error/loading/empty, write/review states where applicable.
7. Generation prompt and acceptance: request one explicit screen/role/theme/state, reference original images, specify dominant composition and exact component constraints; reject generic SaaS reskin, fake data, overlapping/chopped labels, unauthorized branding or production side effects.

## Shared pixel recipe (applies to all pages)
| Component | Desktop target / treatment | Adaptation |
|---|---|---|
| Utility header | 64px high, 32px inline padding, brand 42px, avatar 40px, 1px × 32px dividers | 24px padding compact; mobile 56–64px, hide decorative subtitle before functional labels |
| Global strip | 74px visual height at 1920, 72px compact desktop, gap 10px, decorative skew -12° with upright content | rectangular hit area; authorized items only; mobile bottom nav + More |
| Tile active | #FFE6A3 edge 1.5px, 3px gold bottom accent, gradient gold .28/.18/.45; outer glow 0 0 18px rgba(233,186,89,.45) maximum | only selected tile; focus cyan 2px with offset, no clipped outline; low-effects flat |
| Tile idle | rgba(11,21,34,.72), glass border rgba(148,163,184,.28), optional blur up to 10px | solid fallback #111F30; no blur per table row |
| Panel | rgba(10,19,31,.80–.86), 1px glass edge, 16–24px padding, title row 44px | chamfer 8–14px on featured frame; secondary corners restrained, no clipping input/focus |
| Focal frame | 1.5px #E9BA59, modest localized glow, one gold visual focus | no multiple gold competing frames |
| Text | primary #F3F6FA; body 14–16px; nav 14px+; metadata 12px+; heading 28–40px, Lobby hero 58–68px | decorative wordmarks may be smaller only when not essential; no functional 9–11px text |
| Controls | 44px min target, 12–16px inline padding; icon 22–26px, label present | keyboard and touch; wrap/scroll locally |
| Data rows | 48–56px nominal, grow with content; subtle divider rgba(255,255,255,.08) | mobile labelled cards; no hidden overflow |
| Footer | 12px+ readable existing attribution, quiet navy surface | not pinned over content |

## Geometry reconciliation
Latest REF-01 describes 74px nav, -12° skew, ~45% main card and all-card chamfer. Earlier docs had 72px, -14°, 44:56 and restrained secondary corners. Working proposal: 74px/-12°/45:55 at 1920, 72px/44:56 at 1440; secondary cards may use a small decorative chamfer on Lobby only if legibility/focus survive. No fixed 1920 canvas in runtime. Gold highlight #FFF3C4 and #FFE6A3 from new source are decorative variants, not replacements for semantic palette. Exact weights, crops and final contrast require rendered owner review.

## Source conflict policy
Security, data correctness, effective role and accessible interaction override art. Unverified data in source diagrams is evidence of appearance only: old Jan 2025 date, 19:30/20:00, LV67, progress, inbox, online dot, 24/26/92% READY, patch/version, invented activities, unlicensed logo. No such values as real claims. DEMO match uses owner-provided 9 Dec 2026 20:00/20:15, Warfare, Ascension, Fixed 2; no actual result. Use official logo or neutral approved mark; no claimed readiness metric without a defined backend. Do not copy illustrative 9–11px functional text. Do not impose live 3D engine, moving aircraft, autoplay or new dependencies. Plan static responsive art + native components.
