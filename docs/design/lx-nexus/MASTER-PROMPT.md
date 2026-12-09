# LX NEXUS — Master Prompt and Activation Contract

Status: HOLD — planning ready. No generation, coding, installation, migration or deployment is authorized by this file alone.

## Activation
When the owner requests a dashboard remake, LX NEXUS realization, or generation of a named REF screen, read this document first. Routine maintenance, unrelated backend work, status checks and documentation work do not activate the remake. Distinguish PLAN (documents only), MOCKUP (explicitly requested static frames only), IMPLEMENT (explicitly approved sub-phase and plan only). Mockup approval does not authorize coding; implementation approval does not authorize deployment.

## Mandatory reading
Read [README](README.md), [Visual Breakdown Standard v2](visual-breakdown-standard.md), [DESIGN](DESIGN.md), [design contract](design-contract.md), [data and states](data-and-states.md), [responsive](responsive.md), [themes and motion](themes-motion.md), [component states](component-state-sheet.md), [route coverage](route-coverage.md), [Open Design registry](open-design-skills.md), [generation workflow](generation-workflow.md), [reference manifest](references/README.md), and the selected REF screen. For implementation also read [handoff](implementation-handoff.md), root [AGENTS.md](../../../AGENTS.md), core and active phase docs, actual routes/components/tests. Record exact spec SHA. If absent in the working branch, read integration/lx-scrim-center-v2; do not overwrite agent work or invent the design. Attach exact approved REF-01/02 images when generating; missing assets must be disclosed, not silently substituted. Use the latest owner-approved version of specs; an unreviewed new attachment does not supersede approved documents.

## Canonical mockup prompt
Generate LX NEXUS REF-[ID] — [SCREEN NAME].

Repository: AhmadDFN/LX_NEWERA_WEBSITE
Branch: integration/lx-scrim-center-v2
Design directory: docs/design/lx-nexus/

Read MASTER-PROMPT.md and the mandatory documents above. Use approved REF-01 and REF-02 mockups as visual anchors.
Viewport: [e.g. 1920×1080]
Theme: [e.g. Dark Cinematic]
Role: [e.g. Management]
State: [normal/empty/error]
Quality: High-fidelity gaming UI/UX mockup.

Preserve the LX NEXUS design system and all selected page acceptance criteria. Read the page's environmental layers, ASCII wireframe, micro-component matrix and concept-art audit; use 1920×1080 as primary reference and responsive variants rather than scaling a screenshot. Treat numbers as proposed targets and correct source artifacts before drawing. Read the relevant pinned Open Design skill and references; if unavailable, report that limitation and use local specifications. Produce one flat frame per requested screen/state, not an unrelated collage. Mark demo data explicitly. No application code, production change, invented actual statistics, unrelated pages or external sends. Record deviations and review according to generation-workflow.md.

Example: REF-04 Smart Calendar, 1920×1080, Dark Cinematic, Management. Show multiple division events in one date using individual labeled accents, never paint the entire day one division color.

## Canonical implementation prompt (future, explicit approval only)
Implement the approved LX NEXUS dashboard sub-phase [REF IDs] using this document as the entry point. Before editing, inspect current main, integration, target branch, active PRs, Laravel/Inertia/Svelte code, routes, effective-role guards and tests. Identify approved images/spec revision, backend contract and unresolved choices; produce a bounded plan and obtain owner approval before coding.

Preserve the PS5/XMB-inspired cinematic LX command-base identity, horizontal game tiles, contextual navigation, official branding, navy/gold/cyan and the three division accents. Keep public portal separate. Use shared tokens, real accessible controls, responsive layouts and reduced motion; no screenshot as interface, invented levels/presence/results, or unlicensed logos. Preserve all existing functionality, auth/MFA, consent, data privacy and effective role. Use only isolated labelled QA fixtures when authorized. Follow Phase 2B scheduling, series, calendar and privacy contracts. No automatic Discord activation.

After approval, implement only the agreed slice in a separate branch/worktree. Shell first, then approved Lobby/Scrim, workflow pages, records/media, admin/system, mobile/light and acceptance. Keep ChatGPT as design integration/merge lead, Hermes domain/security, Copilot lightweight bounded tasks if needed. No new dependencies without approval. Review exact diff, relevant tests, type/lint/build, role/viewport/theme/keyboard/privacy browser tests; report actual outcomes and blockers. Follow official build artifact and release process; PR to designated integration branch. No main merge or production changes from this prompt alone.

## Handoff
Report mode, exact spec SHA, REF IDs, approved reference evidence, documents read, deviations, changed files/generated frames, actual checks, blockers and next action. Preserve prior approved specs until new direction is reviewed and accepted. 
