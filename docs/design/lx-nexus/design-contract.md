# Reference design contract
Goal: design static high-fidelity desktop/tablet/mobile mockups for an internal LX member and competitive-management web app. Audience: members, management and superadmin; not a public marketing landing page. Scope today: Markdown planning only.

| Evidence | Confidence | Keep | Change | Do not copy |
|---|---|---|---|---|
| Owner-approved REF-01 Lobby image + [analysis](sources/REF-01-original.md) | provided/observed in conversation | external snowy command base, operator framing, asymmetric 44:56 grid, gold focus, global tiles | date and numbers to DEMO, official logo, role-specific nav | fake LV67, 92% ready, inbox/presence, unlicensed PR1ME logo |
| Owner-approved REF-02 Scrim image + [analysis](sources/REF-02-original.md) | provided/observed | command-room interior, XMB rail, division cards, versus strip, 3 summary panels | compact all-divisions filter, explicit date and Fixed 2, no fixed team sizes outside confirmed Warfare example | generated scores, fake logs, invented map visuals, role names |
| [Master brief v1](sources/MASTER-BRIEF-v1.md) | provided | full feature map, responsiveness, state/asset rules | normalize overlapping screen IDs and contradictions | literal old date in generated images |
| PS5 Home/XMB/Delta Force | provided inspiration | direct selection, contextual submenus, lobby atmosphere | LX-owned visual system | third-party brand, exact UI, proprietary artwork |
| Existing main routes at fe7f645 | observed | preserve functionality, authentication, consent and View As | presentation only unless future approved feature | change permissions to match art |
| Phase 2B contract at d7776c6 | observed | UTC persistence/WIB, calendar projection, fixed/BO rules, privacy | clarify open decisions, no override until approved | automatic Discord, assumed map pool or results |

One stance: cinematic gold/navy command base with restrained tactical cyan and three mode accents; immersive navigation at lobby, fast operational workspace inside. Inferred/proposed: desktop dimensions, light colors, mobile nav, contrast targets, stats formulas, grouping of screens. Owner has approved visual direction of REF-01/02 only; approval of unseen frames still pending. Original source files preserved unchanged except normalized trailing newline. Original images are conversation attachments named in reference manifest; not yet copied into this docs-only commit, attach at later generation time. Never present generated screenshot as working software.

Risks: text legibility on image; excessive GPU effects; privacy; incomplete route coverage; stale division dropdown production bug; mismatched backend contract; missing official logo/map permissions; fake result stats. Resolve these with static fallback, explicit roles/data, route coverage and no invented claims. Do not fix production bug in this planning PR.

P0 review: [x] nine-section DESIGN.md; [x] evidence keep/change/do not copy; [x] inferred choices labelled; [x] one stance; [x] handoff; [x] concrete anti-patterns; [ ] owner approval of future frames; [ ] visual contrast and interaction verification after generation.

## Revision v2 — detailed reference method
The owner supplied [REF-01 visual analysis v2](sources/REF-01-visual-analysis-v2.md). Adopt its environmental art direction, ASCII composition, component micro-specifications and extracted visual tokens. Do not interpret the descriptive estimates as measured exact pixels or treat illustrative data as approved. [Visual Breakdown Standard](visual-breakdown-standard.md) resolves geometry; all other pages use the method as design proposals, not observations of nonexistent images. Existing role, privacy, responsive and functional rules take precedence.
