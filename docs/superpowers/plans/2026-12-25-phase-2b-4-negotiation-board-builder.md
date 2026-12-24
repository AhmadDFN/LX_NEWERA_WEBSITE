# Phase 2B.4 — Negotiation Board & Scrim Builder Implementation Plan (PROPOSAL)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Status:** rencana sub-fase, menunggu persetujuan owner. **Jangan menulis kode sebelum disetujui.** Sesuai `Follow-on work` pada `docs/superpowers/plans/2026-12-14-phase-2b-2-calendar-projection-engine.md` dan kontrak `docs/01-phases/PHASE_2B_SCRIM_CENTER_V2_CONTRACT.md` baris 27–29.

**Goal:** Management/Superadmin dapat membaca papan negosiasi (BID/NEGOTIABLE yang belum terjadwal) dan membuat/mengubah scrim lewat Scrim Builder, tanpa mengubah Calendar Projection Engine, UI kalender tertaut, Fonnte, Discord manual, atau produksi.

**Architecture:** Satu halaman Inertia baru untuk papan negosiasi + satu halaman/form builder, keduanya memakai shell NEXUS existing. Backend menambah endpoint read-only untuk board dan endpoint create/update untuk builder yang memanggil service domain yang sudah ada. Calendar tetap proyeksi: negosiasi yang belum dijadwalkan **tidak** membuat CalendarEvent; penjadwalan tetap lewat `PUT /management/scrims/{match}/schedule` yang ada.

**Tech Stack:** Laravel 13, PHP 8.3+, Pest, Inertia.js, Svelte 5 runes, TypeScript, Tailwind CSS v4, Playwright browser QA. Tanpa dependency runtime baru.

**Spec:** `docs/01-phases/PHASE_2B_SCRIM_CENTER_V2_CONTRACT.md`, `docs/01-phases/SCRIM_CENTER_V2_OWNER_REQUIREMENTS.md`, `docs/design/lx-nexus/screens/REF-02-scrim-overview.md`, `docs/design/lx-nexus/screens/REF-05-scrim-builder.md`, `docs/01-phases/PHASE_2B_3_SCRIM_CALENDAR_UI_DESIGN.md`.

## Global Constraints

- Base `integration/lx-scrim-center-v2` @ `ba76140c50c913ce5b48f8cff49d26326a9f212d` (atau turunan `main` terbaru setelah #96, diputuskan owner saat GO). Worktree terpisah; semua PR menarget integration lane.
- Tidak ada perubahan skema/migrasi baru, tidak ada dependency baru, tidak ada deploy produksi, tidak ada pengiriman Discord/WhatsApp nyata, tidak ada auto-send.
- Status domain mengikuti kontrak: BID, NEGOTIABLE, PENDING, CONFIRMED, LIVE, COMPLETED, CANCELLED, DECLINED. Status match terpisah dari status notifikasi.
- Input/render `Asia/Jakarta`, persist UTC. Open Room terpisah dari Start Game; Start Game = Open Room +15 menit termasuk lewat tengah malam. **Override Start Game tidak diekspos** sampai owner mengonfirmasi (kontrak baris 10).
- Best-of ganjil berhenti di mayoritas; Fixed N memainkan semua game. Warfare BO2 = dua game fixed pada map sama dengan Attack/Defend tertukar; decider ganjil dipilih manual.
- Kontak PIC/notes/room bersifat management-private; tidak boleh masuk payload member, Discord, atau halaman publik. Audit payload tidak memuat kontak/notes/room/image.
- Hanya Management/Superadmin yang boleh melihat board dan memakai builder; effective-role checks, MFA middleware, dan View As tidak boleh menaikkan hak.
- Optimistic `version` + transaksi + lock untuk perubahan konkuren; gagal versi tidak auto-retry dan tidak menimpa draft.
- Aset frontend ter-track hanya dari artefak CI resmi dengan source exact; jangan sunting bundle hasil build.
- Fixture UI ditandai sintetis/DEMO sampai kontrak backend diterima; jangan mengarang hasil LX vs PR1ME.

## Review Focus

1. Board hanya menampilkan BID/NEGOTIABLE yang belum terjadwal; record terjadwal tidak muncul sebagai "unscheduled" dan tidak membuat CalendarEvent baru.
2. Props management-only (kontak, notes, room, version) tidak bocor ke member/View As Member; pin dengan feature test + penolakan rute langsung.
3. Perhitungan +15 menit dan rollover `23:50` → `00:05` benar; Start Game read-only di builder.
4. Fixed/BO, map berpasangan, dan games yang tidak dimainkan (bukan kalah) diverifikasi di test; tanpa skor rekaan.
5. Stale version, validasi gagal, klik berulang: satu request, draft tetap, tidak ada CalendarEvent ganda.
6. Status terminal, tabel Scrim belum ada (safe missing-table), role ditolak, dan interaksi mobile/keyboard gagal dengan aman dan aksesibel.

---

### Task 1: Kontrak backend papan negosiasi (read-only)

**Files:**
- Modify: `routes/web.php` (tambah `GET /management/scrims` dalam grup management yang ada)
- Create: `app/Http/Controllers/Admin/ScrimNegotiationController.php`
- Create: `tests/Feature/Phase2B/ScrimNegotiationBoardTest.php`

**Interfaces:**
- Consumes: `App\Models\ScrimMatch`, `App\Policies\ScrimMatchPolicy`, `calendar_event_id` nullable, effective-role services existing.
- Produces: Inertia props `negotiations` (id, version, status, division, team, opponent, created_at; **tanpa** kontak/room/notes), terfilter `BID`/`NEGOTIABLE` dan `calendar_event_id === null`, plus `statuses` dan flag `canBuild`.

- [ ] **Step 1:** Tulis failing feature test: filter status, tidak ada event kalender, redaksi field privat, View As Member denial, missing-table safety, urutan deterministik.
- [ ] **Step 2:** Jalankan `php artisan test tests/Feature/Phase2B/ScrimNegotiationBoardTest.php`; konfirmasi gagal sebelum implementasi.
- [ ] **Step 3:** Implement controller + route dengan policy check dan proyeksi eksplisit (whitelist field, bukan `toArray()`).
- [ ] **Step 4:** Jalankan test file; semua kasus hijau.
- [ ] **Step 5:** `vendor/bin/pint --dirty --format agent`, tanpa diff tersisa.

### Task 2: UI papan negosiasi

**Files:**
- Create: `resources/js/pages/admin/ScrimNegotiationBoard.svelte` (nama final mengikuti konvensi `resources/js/pages/admin/`; sesuaikan saat implementasi)
- Modify: `resources/js/types/` atau modul tipe existing untuk `NegotiationBoardProps`
- Modify: `tests/Browser/calendar_qa.py` (atau file QA baru) untuk assertion board

**Interfaces:**
- Consumes: Task 1 props; shell NEXUS, komponen tabel/kartu existing, warna divisi (#22C55E/#EF4444/#3B82F6).
- Produces: board dengan status chip, divisi/team/opponent, empty/loading/error state, CTA "Buat Scrim" menuju builder; warna bukan satu-satunya penanda.

- [ ] **Step 1:** Tambah browser assertion untuk board (status, tanpa field privat, empty state, keyboard focus, 375px).
- [ ] **Step 2:** Implement halaman Svelte 5 runes dengan tipe props dan state aman; tanpa data live rekaan.
- [ ] **Step 3:** `npm run build` dan `npm run format:check`; nol error, tanpa suppress warning.

### Task 3: Endpoint Scrim Builder (create/update)

**Files:**
- Modify: `app/Http/Controllers/Admin/ScrimScheduleController.php` atau controller baru `ScrimBuilderController.php`
- Modify: `routes/web.php` (`POST /management/scrims`, `PUT /management/scrims/{match}`)
- Create: `tests/Feature/Phase2B/ScrimBuilderTest.php`

**Interfaces:**
- Consumes: request tervalidasi (division, team, opponent, status, series kind/count, games/map/side, opsional open_room_at WIB, kontak/notes privat), `ScrimMatch::version`, transaksi + `lockForUpdate`.
- Produces: satu ScrimMatch dengan status sah; **tidak** membuat CalendarEvent; mengembalikan versi baru dan error validasi/konflik yang terstruktur.

- [ ] **Step 1:** Tulis failing test: BID tanpa jadwal, validasi divisi/team, fixed/BO, paired-map Warfare, +15/rollover, kontak privat tidak masuk audit, stale-version conflict, idempotensi klik ganda, missing-table safety.
- [ ] **Step 2:** Konfirmasi test gagal, lalu implement FormRequest + service transaksional + endpoint.
- [ ] **Step 3:** Jalankan seluruh `tests/Feature/Phase2B/`; hijau.
- [ ] **Step 4:** Pint + `composer ci:check` lokal.

### Task 4: UI Scrim Builder

**Files:**
- Create: `resources/js/pages/admin/ScrimBuilder.svelte`
- Create: komponen form pendukung bila perlu di `resources/js/components/`
- Modify: `tests/Browser/calendar_qa.py`

**Interfaces:**
- Consumes: Task 3 contract, `docs/design/lx-nexus/screens/REF-05-scrim-builder.md` (5 langkah: lawan/divisi/team/status, jadwal + Start read-only, series/map/game, kontak privat, review).
- Produces: form 5 langkah, review panel, validasi aksesibel, satu request eksplisit saat Simpan, konfirmasi batal saat dirty, tanpa auto-send Discord.

- [ ] **Step 1:** Browser assertion: +15/rollover, Fixed 2 Ascension dengan side tertukar, empty map pool disabled + penjelasan, validasi error menjaga draft, version conflict, 390px step-based, keyboard.
- [ ] **Step 2:** Implement form Svelte 5 runes dengan tipe ketat dan state DEMO/sintetis.
- [ ] **Step 3:** `npm run build`, `npm run format:check`, `svelte-check`; nol error.

### Task 5: CI, aset resmi, dan gate rilis

**Files:**
- PR ke `integration/lx-scrim-center-v2`; refresh `public/lx-build` dari artefak `lx-hostinger-frontend` resmi bila source berubah.

- [ ] **Step 1:** Buka PR bertarget integration lane; pastikan 9 check hijau (ci 8.3/8.4/8.5, mysql, quality, audit, browser, hostinger-assets, logic-tests).
- [ ] **Step 2:** Jika `hostinger-assets`/`browser` gagal karena sourceChecksum, unduh artefak resmi dari run `tests` PR, verifikasi SHA256SUMS, refresh `public/lx-build`, commit, push, tunggu check hijau.
- [ ] **Step 3:** Review independen atas Review Focus 1–6; catat run ID dan SHA.
- [ ] **Step 4:** Update `docs/01-phases/PHASE_2B_ACCEPTANCE_EVIDENCE.md` dan register; **berhenti** pada gate owner untuk merge ke main / production GO.

## Yang sengaja tidak termasuk

Results/media/screenshot, Discord manual (Send/Reminder/Update, View on Discord), override Start Game, multi-event calendar presentation, aktivasi bot, dan Phase 3. Masing-masing butuh rencana sub-fase dan persetujuan owner terpisah.
