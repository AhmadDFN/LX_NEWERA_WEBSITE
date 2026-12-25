# Phase 2B.5 — Builder details: series, sides, private contacts

Status: IMPLEMENTED on `feat/scrim-v2-builder-details` (25–26 Des 2026). Not merged, not deployed.
Base: `origin/main` `0b5b5b4` (2B.4 merged). Discord slice stays BLOCKED per owner ("tunggu sampai saya setujui"); WhatsApp Fonnte remains the interim channel.

## 1. Why this slice

2B.4 shipped the negotiation board and the builder, but three things were still
placeholder-only:

| Gap | Evidence before 2B.5 |
| --- | --- |
| Series settings not persisted | `ScrimBuilder::INPUTS` carried `series_kind`/`series_count`, schema had no column, so a reload showed defaults |
| Game side was display-only | `ScrimBuilder.svelte` derived `LX Attack`/`LX Defend` from list index; nothing sent or stored |
| Private contacts/notes absent | Builder step 4 rendered `data-state="contacts-unavailable"` with "belum tersedia" |

2B.5 closes exactly those three, additively, without touching Calendar projection,
results semantics, media, notifications or Discord.

## 2. Scope

In scope:

- Migration `2026_12_26_000001_add_builder_details_to_scrim_tables.php`:
  - `scrim_matches.series_kind` (default `fixed`), `scrim_matches.series_count` (default `1`), `scrim_matches.negotiation_notes` (nullable, encrypted cast).
  - `scrim_games.side` (nullable, `attack`/`defend`).
  - New table `scrim_contacts` (`scrim_match_id`, `division_id`, `position`, `channel`, `label`, `value`), `unique(scrim_match_id, position)`, cascade-free composite FK to `scrim_matches(id, division_id)` with `restrictOnDelete`.
- `App\Models\ScrimContact` with `encrypted` cast on `value` and `hidden = ['value']`.
- `ScrimBuilder` service: persist series/notes, persist per-game side, replace contacts on rebuild, validate channels/sides/counts, fail closed when new columns are missing.
- `ScrimBuilder.svelte`: real controls for series, per-game side select, contact repeater (max 6), negotiation notes, review summary row.
- Feature tests and updated browser QA.

Out of scope (unchanged, still needs its own approval):

- Match results/scores, media, Start Game override, multi-event calendar list.
- Discord anything (owner block), and any automatic WhatsApp send for scrim.
- Board (read-only) surfaces: contacts and notes must stay off `/management/scrims`.

## 3. Data and privacy rules

- `negotiation_notes` and `scrim_contacts.value` use Laravel `encrypted` casts: ciphertext at rest, plaintext only inside the builder page props for Management/Superadmin.
- Neither value appears in `activity_log.changes`; the audit payload only records `game_count` and `contact_count`.
- The board props and the calendar/member projection never select these fields.
- Contacts are replaced wholesale on each save (delete + insert inside the existing transaction), so positions stay stable `1..n`.

## 4. Validation

| Field | Rule |
| --- | --- |
| `series_kind` | `in:fixed,bo` |
| `series_count` | integer 1..9; even value rejected when `series_kind=bo` |
| `games.*.side` | nullable, `in:attack,defend` |
| `contacts` | nullable array, max 6 |
| `contacts.*.channel` | required, `in:whatsapp,telegram,phone,email,other` |
| `contacts.*.label` | nullable, max 80 |
| `contacts.*.value` | required, max 120 |

## 5. Files touched

- `database/migrations/2026_12_26_000001_add_builder_details_to_scrim_tables.php`
- `app/Models/ScrimContact.php`, `app/Models/ScrimMatch.php`, `app/Models/ScrimGame.php`
- `app/Services/ScrimBuilder.php`
- `resources/js/pages/admin/ScrimBuilder.svelte`
- `tests/Feature/Phase2B/ScrimBuilderTest.php`
- `tests/Browser/scrim_builder_qa.py`
- Docs: this plan, `docs/01-phases/PHASE_2B_ACCEPTANCE_EVIDENCE.md`, `docs/LX_PROJECT_STATE.md`

## 6. Acceptance

- `vendor/bin/pest tests/Feature/Phase2B/ScrimBuilderTest.php` — 13 tests, 107 assertions green (includes 4 new detail tests).
- Full Pest suite, Pint, ESLint, Prettier check, svelte-check and `vite build` green locally.
- Browser QA asserts `contacts-ready` instead of `contacts-unavailable` and still passes in CI.
- Migration is additive; deploy needs `migration_inventory` entry
  `2026_12_26_000001_add_builder_details_to_scrim_tables.php` in `deploy-production.yml`.

## 7. Deploy note

Production still runs `ed50ca8` (2B.1–2B.3). `main` carries 2B.4 (`0b5b5b4`) and
GitHub Actions refuses to start jobs until the billing/spending-limit block is
cleared; owner chose to wait for the 1 Jan 2027 reset. 2B.5 therefore lands in
`main` after 2B.4 is actually deployed, in the same guarded sequence
(`verify-release` → migrations → smoke), with the migration inventory above.
