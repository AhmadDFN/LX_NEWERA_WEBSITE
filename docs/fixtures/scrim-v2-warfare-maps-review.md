# Scrim V2 Warfare map fixture — reviewed seed contract

Source: owner-confirmed 14-map list in [Phase 2B contract](../01-phases/PHASE_2B_SCRIM_CENTER_V2_CONTRACT.md), 9 Dec 2026. This is an owner-configured catalog, not independently verified map availability, licensed artwork, an active match or an instruction to seed production. Preserve owner order in the fixture.

| Order | Stable slug | Display label |
|---:|---|---|
| 1 | `ascension` | Ascension |
| 2 | `cracked` | Cracked |
| 3 | `threshold` | Threshold |
| 4 | `trench-lines` | Trench Lines |
| 5 | `trainwreck` | Trainwreck |
| 6 | `cyclone` | Cyclone |
| 7 | `fault` | Fault |
| 8 | `aftershock` | Aftershock |
| 9 | `zenith-port` | Zenith Port |
| 10 | `the-mog` | The Mog |
| 11 | `coliseum` | Coliseum |
| 12 | `monument` | Monument |
| 13 | `knife-edge` | Knife Edge |
| 14 | `shafted` | Shafted |

Validation: 14/14 entries, 14 distinct slugs, lower-case ASCII kebab-case, exact labels, all warfare, active true, provenance owner-confirmed and confirmation date present. No Detonation/Operation guesses, thumbnails, external URLs or fake result data.

Backend handoff: use scoped unique (division, slug), preserve stable map IDs and existing historical game references. Missing approved maps may be inserted by reviewed forward-only migration; do not overwrite renamed labels, reactivate disabled rows or delete existing maps silently. Validate game selection against active map and match division at create/edit; historic results may retain inactive maps. Paired Warfare games reuse map and swap sides. The fixture is documentation-only until Hermes/backend implementation is reviewed. No production writes, changes to dependencies or compiled assets. Copilot original branch is untouched; reuse this fixture rather than duplicate work.
