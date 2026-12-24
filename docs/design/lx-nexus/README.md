# LX NEXUS — Design Blueprint
9 Dec 2026 · docs-only design planning. Base integration d7776c6, production main fe7f645 unchanged. Start here for future generation; no source/runtime, dependency, migration, build, deployment or image generation in this change.
## Read first
**[Visual Breakdown Standard v2](visual-breakdown-standard.md)** — owner-supplied detailed REF-01 method, applied to every page. [Original updated analysis](sources/REF-01-visual-analysis-v2.md) retained as evidence; functional safeguards remain authoritative.
**[MASTER-PROMPT.md](MASTER-PROMPT.md) — mandatory activation entry point for future dashboard remake or REF generation. HOLD until explicit owner request.**

[DESIGN.md](DESIGN.md) · [design-contract.md](design-contract.md) · [implementation-handoff.md](implementation-handoff.md) · [Open Design skill registry](open-design-skills.md) · [Generation workflow](generation-workflow.md) · [Route coverage](route-coverage.md) · [Data & states](data-and-states.md) · [Reference manifest](references/README.md).
## Page index
| ID | Screen | Batch | Status |
|---|---|---|---|
| REF-01 | [Lobby / Member Command Hub](screens/REF-01-lobby.md) | A | Anchor approved; spec revised |
| REF-02 | [Scrim Center Overview](screens/REF-02-scrim-overview.md) | A | Anchor approved; spec revised |
| REF-03 | [Negotiation Board](screens/REF-03-negotiation.md) | B | Spec ready; mockup pending |
| REF-04 | [Smart Calendar / Jadwal](screens/REF-04-smart-calendar.md) | B | Spec ready; mockup pending |
| REF-05 | [Scrim Builder / Mission Setup](screens/REF-05-scrim-builder.md) | B | Spec ready; mockup pending |
| REF-06 | [Match Detail / Mission Briefing](screens/REF-06-match-detail.md) | B | Spec ready; mockup pending |
| REF-07 | [Match Results / Input Hasil](screens/REF-07-match-results.md) | C | Spec ready; mockup pending |
| REF-08 | [Battle Records / Competitive Intelligence](screens/REF-08-battle-records.md) | C | Spec ready; mockup pending |
| REF-09 | [Media Vault / Screenshot & VOD Center](screens/REF-09-media-vault.md) | C | Spec ready; mockup pending |
| REF-10 | [Map Library / Mode & Map Selector](screens/REF-10-map-library.md) | C | Spec ready; mockup pending |
| REF-11 | [Roster & Squad Hub](screens/REF-11-roster.md) | D | Spec ready; mockup pending |
| REF-12 | [Command Center / Operational Overview](screens/REF-12-command-overview.md) | D | Spec ready; mockup pending |
| REF-13 | [System / Control Center](screens/REF-13-system-control.md) | D | Spec ready; mockup pending |
| REF-14 | [iZuna / Manual Discord Notification](screens/REF-14-izuna-manual.md) | C | Spec ready; mockup pending |
| REF-18 | [Command — Accounts](screens/REF-18-accounts.md) | D | Spec ready; mockup pending |
| REF-19 | [Command — Roster & Teams](screens/REF-19-roster-admin.md) | D | Spec ready; mockup pending |
| REF-20 | [Command — Staff & Governance Profiles](screens/REF-20-staff.md) | D | Spec ready; mockup pending |
| REF-21 | [Command — Excel Roster Import](screens/REF-21-import.md) | D | Spec ready; mockup pending |
| REF-22 | [Command — Public Content & Recruitment](screens/REF-22-content.md) | D | Spec ready; mockup pending |
| REF-23 | [Command — Operational Audit](screens/REF-23-audit.md) | D | Spec ready; mockup pending |
| REF-24 | [Command — System Governance & Discord Diagnostics](screens/REF-24-governance.md) | D | Spec ready; mockup pending |
| REF-25 | [System — Profile & Personal Roster](screens/REF-25-profile.md) | D | Spec ready; mockup pending |
| REF-26 | [System — Security / MFA](screens/REF-26-security.md) | D | Spec ready; mockup pending |
| REF-27 | [System — Appearance](screens/REF-27-appearance.md) | D | Spec ready; mockup pending |
| REF-28 | [Login & Authentication States](screens/REF-28-auth.md) | D | Spec ready; mockup pending |
| REF-29 | [View As / Effective Role & Access States](screens/REF-29-view-as.md) | D | Spec ready; mockup pending |
| REF-15 | [Responsive](responsive.md) | E | Spec ready |
| REF-16/17 | [Themes and motion](themes-motion.md) | F | Spec ready |
| REF-00 | [Global system](DESIGN.md), [component sheet](component-state-sheet.md) | A/F | Spec ready |
REF numbering preserves agreed 01–17 plan; additional 18–29 cover existing admin/settings/auth subpages rather than silently deleting them. REF-16/17 share one cross-cutting doc, not page designs. Source master and original two analyses in [sources](sources/MASTER-BRIEF-v1.md) for traceability. Revised screen MDs and DESIGN.md take precedence for design; Phase 2B contract controls function and security. Original screenshots are not stored in this commit, use previous design package exact originals. No new mockups created.
Owner approvals: REF-01/02 visual anchors approved, all other screen designs remain proposals. Drafts and future generation do not authorize coding or changing production. No automatic deployment, no bot activation. Report unresolved choices rather than inventing facts.
