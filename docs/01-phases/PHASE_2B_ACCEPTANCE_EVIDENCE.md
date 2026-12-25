# Phase 2B — Acceptance evidence (2B.1–2B.4)

Status: 2B.1–2B.3 terverifikasi 24–25 Desember 2026 (WIB). 2B.4 negotiation board + Scrim builder terverifikasi 25 Desember 2026 dan **dirilis ke produksi 25 Des** (deploy 51717780810, `0b5b5b4`). 2B.5 (builder details) terverifikasi di branch `feat/scrim-v2-builder-details`, belum dirilis. Dokumen ini mengunci bukti acceptance untuk fondasi domain, Calendar Projection Engine, UI kalender tertaut, dan papan negosiasi/builder. Bukan authorization untuk subfase baru atau perubahan Discord.

## Kandidat dan rilis

| Item | Bukti |
| --- | --- |
| Integration lane HEAD | `integration/lx-scrim-center-v2` @ `ba76140c50c913ce5b48f8cff49d26326a9f212d` |
| 2B.1 fondasi | PR #49 merged `9a118cda9bd675efc997d97849dbebf20b821b9a` (head `b3818ab8dbf8a4287e8544aaeb5bf9f88f8326a2`) |
| 2B.2 Calendar Projection Engine | PR #59 merged `ee782f28e67c3f7ac040e8c39280172fe4ea172b` (head `993eb748d760df1c435eaa1ceca57cd33b6ca069`); owner menyetujui plan `docs/superpowers/plans/2026-12-14-phase-2b-2-calendar-projection-engine.md` 19 Des |
| 2B.3 UI kalender tertaut | PR #60 merged `ba76140c50c913ce5b48f8cff49d26326a9f212d` (head `76ea2baaf5739bb250c2f4d986be1e13df79a2f9`) |
| SCRIM-05 regression QA | PR #62 merged `b335e51873d511be48abc7c5b28ab867001af654`; 201 passed / 3 skipped / 2158 assertions, quality hijau |
| Integrasi ke main | PR #96 merged `ed50ca84e94752f0ea46365efb8ad3b2b0ea5305`; 9 check hijau |
| Rilis produksi | `ed50ca84e94752f0ea46365efb8ad3b2b0ea5305` — deploy [51637071484](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51637071484) PASS, dry-run [51636837683](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51636837683) PASS |

## CI pada tree identik 76ea2ba

| Check | Run | Hasil |
| --- | --- | --- |
| ci (8.3) / (8.4) / (8.5), mysql, hostinger-assets | [50500416724](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/50500416724) | success |
| quality | [50500416684](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/50500416684) | success |
| browser QA (Playwright) | [50500416718](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/50500416718) | success |

Check tambahan pada kandidat terintegrasi #96: tests [51635745584](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51635745584), browser [51635745649](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51635745649), quality [51635745595](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51635745595), audit [51635745590](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51635745590), logic-tests [51635745616](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51635745616).

## Release gate kontrak — status per butir

| Butir kontrak (baris 29) | Bukti |
| --- | --- |
| Role/privacy tests | `tests/Feature/Phase2B/ScrimCalendarProjectionTest.php` (management-only props, member redaction, View As denial); suite hijau di 50500416724 |
| Transaction/conflict tests | `tests/Feature/Phase2B/CalendarProjectionEngineTest.php`; stale-version dan satu-request browser case di `tests/Browser/calendar_qa.py` |
| WIB/UTC rollover | `23:50` → `00:05` Start Game; Open Room terpisah dari Start Game; suite + browser QA hijau |
| Fixed/BO rules | Aturan domain 2B.1 diuji di suite fondasi; tidak ada hasil yang direkayasa untuk contoh LX vs PR1ME |
| Screenshot validation / authorization | Belum ada fitur media pada subfase ini; gate media masuk slice lanjutan (lihat rencana 2B.4) |
| No notification leakage | Proyeksi management-only, tidak ada kontak/notes/room di payload member; manual Discord action tetap pada guard existing |
| Browser QA | 50500416718; SCRIM-05 mencatat local browser re-run terhalang harness, bukan kegagalan aplikasi |
| CI artifact integrity | `lx-hostinger-frontend` dari run CI resmi; SHA256SUMS cocok, source-checksum cocok, marker revision ancestor dari release |
| Isolated staging acceptance | Terverifikasi lewat dry-run 51636837683 + backup/snapshot job pada 51637071484 sebelum aktivasi |
| Owner approval | Blanket GO owner 24 Des 2026; rekonsiliasi otoritas tercatat di `docs/LX_PROJECT_STATE.md` |

## Verifikasi produksi (24 Des)

- Marker publik `https://luxuryelite.web.id/lx-build/release.json` = `ed50ca84e94752f0ea46365efb8ad3b2b0ea5305`; `/`, `/roster`, `/login`, marker = 200.
- `migrate:status`: `2026_12_11_000001_create_scrim_domain_tables` dan `2026_12_19_125609_add_scrim_schedule_times_to_scrim_matches` Ran di batch 8; `scrim_matches`, `scrim_games`, `scrim_maps` ada; `route:list --path=scrims` mengembalikan 2 rute.
- Bundle `Calendar/Index` memuat rute `/management/scrims/` dan `open_room_at`; bundle `System` memuat UI Fonnte. Halaman `/management/calendar` dan `/superadmin/system` render normal pada sesi terautentikasi.
- Tiga target divisi Fonnte tetap tersimpan, valid di katalog, `enabled=yes`.

## Verifikasi read-only Discord closeout (25 Des)

Skrip GET-only `~/.lx-secrets/closeout-verify.ps1` dan probe read-only terpisah, token tidak pernah dicetak:

- Bot `iRzell Hermes LX` (`1577942346597793913`), role `iRzell Hermes LX MANAGER` permissions `1152`; `writes-disabled.flag` ada.
- Tiga entri `scrim-webhooks.dpapi` terdekripsi dan `GET /webhooks/{id}/{token}` sukses: detonation → `1579943013080109197`, warfare → `1579943019225030666`, operation → `1579943030960693308`. Binding **valid**, bukan URL rusak.
- `GET /guilds/1370346992018133082/channels` mengembalikan 19 channel; kategori `1579943003118772234 LX SCRIM CENTER` ada, tetapi ketiga channel target **tidak tampil** dan kategori tidak memiliki child yang terlihat.
- `GET /channels/{id}` memberi 403 bahkan untuk kategori yang diketahui ada → bot tidak punya akses baca channel individu. Jadi ketiadaan dalam daftar **bukan bukti pasti channel terhapus**.
- `closeout-verify.ps1` melaporkan 6 kegagalan, namun 5 di antaranya bersifat harness: `apply-spec.json` tidak memiliki field `id` untuk kategori/channel sehingga `$spec.category.id`/`$p.Value.id` bernilai null. Kegagalan ke-6 (`effective permissions != 1152`) adalah item SA1 yang memang masih menunggu owner.

**Kesimpulan:** status Discord closeout tidak dapat diputuskan read-only dengan izin bot saat ini. Butuh keputusan owner: (a) verifikasi manual di Discord bahwa ketiga channel masih ada lalu beri bot akses baca, atau (b) buat ulang tiga channel di kategori LX SCRIM CENTER dengan ID baru dan perbarui binding, atau (c) hapus ketiga binding webhook. Jangan mutasi otomatis.

## Sub-fase 2B.4 — negotiation board + Scrim builder (25 Des)

| Item | Bukti |
| --- | --- |
| Integration lane | PR [#100](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/pull/100) head `c90bb01`, base `d1d067c` |
| CI | tests [51651814505](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51651814505) (ci 8.3/8.4/8.5, mysql, hostinger-assets), quality [51651814525](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51651814525), browser QA [51651814342](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51651814342) — semua success |
| Board read-only | `tests/Feature/Phase2B/ScrimNegotiationBoardTest.php` (filter BID/NEGOTIABLE tanpa event, allowlist field, tanpa kontak/room/notes, View As denial, 503 safe missing-table) |
| Builder create/update | `tests/Feature/Phase2B/ScrimBuilderTest.php` (tanpa CalendarEvent, validasi divisi/tim/series/map, Fixed paired Warfare, +15 menit rollover `23:50` → `00:05`, stale version, klik berulang satu request, linked match ditolak, payload audit aman, 503) |
| Browser QA | `tests/Browser/scrim_builder_qa.py` (member 403 pada board+builder, board kosong, builder 5 langkah, Start Game read-only +15, satu POST, edit dengan version, 390px + keyboard) |
| Suite | Pest 231 tests: 228 passed / 3 skipped; pint, eslint, prettier, svelte-check 0 error 0 warning |
| Aset | `public/lx-build` di-refresh dari artefak CI resmi run 51647003669 (revision `0787e61387dc8ba425ac9b86806446677eed253d`), SHA256SUMS + sourceChecksum cocok |
| Batasan yang dinyatakan | Kontak/notes privat dan label sisi (Attack/Defend) belum dipersist — menunggu subfase berikut; override Start Game tidak diekspos |


## Item terbuka (proposal, bukan eksekusi)

- Results/media, Discord manual, override Start Game +15 menit: butuh persetujuan subfase tersendiri.
- Header security remediation masih PROPOSAL; restore rehearsal produksi terenkripsi penuh, MFA/enforcement, acceptance manajemen terautentikasi, dan parity aset privat/publik masih terbuka.

## Sub-fase 2B.5 — builder details: series, sisi, kontak privat (26 Des)

| Item | Bukti |
| --- | --- |
| Branch | `feat/scrim-v2-builder-details`, worktree `D:/LX-scrim-2b5`, base `origin/main` `0b5b5b4`; belum di-merge, belum dirilis |
| Migrasi additive | `2026_12_26_000001_add_builder_details_to_scrim_tables.php`: `scrim_matches.series_kind`/`series_count`/`negotiation_notes`, `scrim_games.side`, tabel `scrim_contacts` (unik `scrim_match_id+position`, FK komposit ke `scrim_matches(id, division_id)`) |
| Privasi | `ScrimContact.value` dan `negotiation_notes` cast `encrypted` + `hidden`; nilai tidak masuk payload audit (hanya `game_count`/`contact_count`), tidak tampil di board/kalender/Discord |
| Layanan | `ScrimBuilder`: simpan series/notes, sisi per game, ganti kontak per rebuild dalam transaksi yang sama, gagal tertutup 503 bila kolom/tabel belum ada |
| UI | `ScrimBuilder.svelte`: pilih sisi per game, repeater kontak (maks 6, kanal whatsapp/telegram/phone/email/other), catatan negosiasi, baris ringkasan kontak |
| Test | `ScrimBuilderTest.php` 13 test/107 assertion; `ScrimDomainSchemaTest.php` diperbarui; full Pest 235 test (232 lulus, 3 dilewati), Pint clean |
| Frontend | eslint clean, prettier clean, svelte-check 0 error, `vite build` sukses (`LX_RELEASE_BUILD=1` untuk `public/lx-build`) |
| Browser QA lokal | `tests/Browser/scrim_builder_qa.py` lulus terhadap server lokal + DB QA terisolasi (3 screenshot sintetis); aset resmi `public/lx-build` tetap versi committed, refresh CI tertunda billing |
| Belum | CI GitHub Actions untuk branch ini (blokir billing sampai 1 Jan 2027); deploy produksi 2B.4 lalu 2B.5; aset resmi 2B.5 |

Catatan: run browser QA lokal sempat memakai aset `public/lx-build` committed (versi 2B.4) dan gagal pada `contacts-ready`; setelah rebuild lokal dengan `LX_RELEASE_BUILD=1` QA lulus. Itu membuktikan aset committed harus di-refresh oleh CI sebelum rilis - jangan rilis dengan aset 2B.4.

