# LX Nexus Tahap 2: Desain Ulang, Scrim Center, dan Battle Records Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Kerangka, Lobby, Scrim Center, halaman match, dan Battle Records terlihat seperti mockup yang disetujui, dengan satu halaman kerja per match.

**Architecture:** Endpoint jadwal, RSVP, hasil, dan media tetap dipakai. Satu service `ScrimQueues` menentukan match masuk daftar mana, dipakai Scrim Center dan Lobby supaya angkanya selalu sama. Empat halaman admin lama menjadi pengalihan ke `/scrims` dan `/management/scrims/{match}`.

**Tech Stack:** Laravel 13, Inertia 3, Svelte 5 Runes, Tailwind 4, Pest, Playwright. Tanpa dependency baru.

**Spec:** `docs/superpowers/specs/2026-12-26-lx-nexus-stage2-redesign-scrim-design.md`

## Global Constraints

- Tampilan mengikuti mockup `.omc/nexus-redesign/index.html`. Skill unslop tidak dipakai.
- Tanpa migrasi, dependency baru, data contoh, Discord, pengiriman otomatis, atau perubahan website publik.
- Token gelap: kanvas `#020612`, panel `#090b10`, terangkat `#111625`, garis `rgb(148 163 184 / 14%)`, cyan `#22d3ee`, emas `#d4af37`. Terang: kanvas `#f1f5f9`, panel `#ffffff`, terangkat `#f8fafc`, teks cyan `#086b83`, teks emas `#76500f`. Kartu 10px, tombol 8px.
- Semua gaya baru dibatasi ke `.lx-nexus-shell`. Teks minimal 11px. Target sentuh 44px di bawah 768px, 36px pada desktop.
- Operation tidak menampilkan WR. Kuota selalu dari `GovernanceRules::quota`. WR kosong tampil "—".
- Kontak PIC dan catatan negosiasi hanya ada di props halaman match admin.
- `Link` Inertia yang `href`-nya berubah dibungkus `{#key href}`.
- `ScrimRsvpController`, `ScrimResults`, dan `ScrimMediaController` tidak diubah.
- Kerja di worktree `D:/LX-carbon-3.17`, branch baru `feat/lx-nexus-stage2` dari `origin/main`. Merge dan deploy menunggu izin owner.

## Review Focus

- Dua pengurus membuka match yang sama lalu satu menutupnya: yang kedua mendapat pesan "Muat ulang", bukan perubahan diam-diam (Task 2).
- Match terjadwal PENDING yang waktunya sudah lewat: tetap muncul di Perlu Hasil, tidak hilang dari semua daftar kerja (Task 4).
- Anggota mengetik `/scrims?tab=plan` atau membuka alamat halaman match: tidak menerima data negosiasi (Task 3 dan 4).
- Divisi dipilih di Lobby: angka tugas sama dengan isi daftar yang dibuka (Task 5).
- Nama lawan 120 karakter di 390px: teks membungkus, halaman tidak bergeser (Task 7).

## File Structure

- `resources/css/app.css`: token dan kelas `.nx-*` di dalam `.lx-nexus-shell`.
- `resources/js/components/nexus/{PageHead,StatusChip,DivisionChip,Meter}.svelte` (baru): bagian yang dipakai berulang.
- `resources/js/lib/workspaceNavigation.ts`, `resources/js/layouts/app/AppNexusLayout.svelte`: nomor, grup, header, rail, bilah divisi.
- `app/Services/ScrimQueues.php` (baru): isi dan jumlah tiap daftar.
- `app/Http/Controllers/Admin/ScrimMatchController.php` (baru): halaman match, tutup negosiasi, konfirmasi.
- `resources/js/pages/Scrim/Match.svelte` (baru) dan `components/scrims/AgreementForm.svelte` (baru, isi formulir dari `ScrimBuilder.svelte`).
- Dihapus: `pages/admin/{ScrimNegotiationBoard,ScrimRecords,ScrimBuilder}.svelte`, `components/scrims/{ScrimAdminTabs.svelte,navigation.ts}`, `Admin/ScrimNegotiationController.php`.

---

### Task 1: Gaya bersama dan kerangka

**Files:**
- Modify: `resources/css/app.css`, `resources/js/lib/workspaceNavigation.ts`, `resources/js/layouts/app/AppNexusLayout.svelte`, `resources/js/components/dashboard/{PageHeader,Workspace,ModuleTabs}.svelte`, `app/Http/Middleware/HandleInertiaRequests.php`
- Create: `resources/js/components/nexus/{PageHead,StatusChip,DivisionChip,Meter}.svelte`
- Test: `tests/Frontend/imp07-navigation.test.mjs`, `tests/Feature/UnifiedLobbyTest.php`

**Interfaces:**
- Produces: setiap modul `{ id, code, title, href, icon, tabs }`; `code` "01"–"08". `ids`, `href`, `active`, `tabs`, `activeTab`, `primary` tidak berubah.
- Produces: prop bersama `divisionQuotas: { slug: string, name: string, starter: number, substitute: number }[]`, hanya untuk pengguna yang masuk.
- Produces: `PageHead { code, eyebrow, title, tone?: 'cyan'|'gold'|'emerald', actions?: Snippet }`; `StatusChip { status: string }`; `DivisionChip { slug: string, suffix?: string }`; `Meter { value: number, max: number, tone?: 'gold'|'emerald' }`.
- Produces: kelas `.nx-card` (panel dan sudut HUD), `.nx-raised`, `.nx-hero`, `.nx-label`, `.nx-btn`, `.nx-btn-gold`, `.nx-btn-cyan`, `.nx-btn-line`, `.nx-btn-danger`, `.nx-pill`.

- [ ] **Step 1:** Tambah tes frontend:

```js
test('modules are numbered and grouped like the approved mockup', () => {
    const groups = workspaceNavigation('superadmin', '/dashboard').groups;
    assert.deepEqual(groups.map((g) => g.label),
        ['Core Hub', 'Operations', 'People & Roster', 'Public & Governance']);
    assert.deepEqual(groups.flatMap((g) => g.items).map((m) => `${m.code} ${m.title}`), [
        '01 Lobby & Command Hub', '02 Scrim Center & RSVP', '03 Jadwal LX (WIB)',
        '04 Battle Records & WR', '05 Roster & Tim', '06 Akun & Pengurus',
        '07 Konten Publik', '08 Sistem']);
    assert.deepEqual(modules('user').map((m) => m.code), ['01', '02', '03', '04', '05']);
});
```

- [ ] **Step 2:** Tambah tes Pest `shares division quotas from the governance rules`: `/dashboard` memuat `divisionQuotas` tiga baris dan `divisionQuotas.0` = `['slug' => 'warfare', 'name' => 'Warfare', 'starter' => 20, 'substitute' => 5]`; `/` sebagai tamu tidak memuatnya.
- [ ] **Step 3:** Jalankan `node --test tests/Frontend/imp07-navigation.test.mjs` dan `php artisan test tests/Feature/UnifiedLobbyTest.php`. Harapan: kedua tes baru FAIL.
- [ ] **Step 4:** Implementasikan peta dan prop. Bagikan prop sebagai closure supaya kueri hanya berjalan bila diminta.
- [ ] **Step 5:** Tulis token dan kelas dari mockup. Ganti nilai `--nexus-*` di dalam `.lx-nexus-shell`; halaman yang belum didesain ulang ikut memakai token yang sama.
- [ ] **Step 6:** Bangun ulang header, rail, bilah divisi, dan navigasi HP. Tautan cepat header tampil mulai 1024px. Bilah divisi tampil di `/dashboard`, `/scrims`, `/battle-records`; mengganti divisi menghapus `page` dan mempertahankan parameter lain. Label navigasi HP: Lobby, Scrim, Jadwal, Roster, Menu.
- [ ] **Step 7:** Jalankan ulang Step 3, `npm run types:check`, `npm run build`. Harapan: PASS.
- [ ] **Step 8:** Commit `feat(nexus): restyle the shell to the approved reference`.

### Task 2: Tutup negosiasi dan konfirmasi match

**Files:**
- Create: `app/Http/Controllers/Admin/ScrimMatchController.php`
- Modify: `app/Services/CalendarProjectionEngine.php`, `routes/web.php`
- Test: `tests/Feature/Phase2B/ScrimMatchActionsTest.php` (baru), `tests/Feature/Phase2B/ScrimAuthorizationTest.php`

**Interfaces:**
- Produces: `POST /management/scrims/{match}/decline` (`management.scrims.decline`), body `version`, `reason`.
- Produces: `POST /management/scrims/{match}/confirm` (`management.scrims.confirm`), body `version`.
- Produces: `CalendarProjectionEngine::decline(Request, int): ScrimMatch` dan `confirm(Request, int): ScrimMatch`, dengan pola transaksi, kunci, dan versi yang sama seperti `cancel`.

- [ ] **Step 1:** Tulis tes:
  - `declines an unscheduled match with a recorded reason`: untuk BID, NEGOTIABLE, PENDING, CONFIRMED; status `DECLINED`, versi naik satu, `ActivityLog` `scrim.decline` memuat `before.status` dan `after.reason`.
  - `refuses to decline without a reason, with an old version, or once scheduled`: kesalahan pada `reason`, `version`, `status`; baris tidak berubah.
  - `confirms a scheduled pending match and its calendar event`: match `CONFIRMED`, agenda `confirmed`, kedua versi naik satu, log `scrim.confirm`; setelah itu anggota melihatnya di `/scrims`.
  - `refuses to confirm an unscheduled, confirmed, or cancelled match`: kesalahan pada `status`.
  - `denies members, View As and unverified admins`: 403 untuk kedua alamat.
- [ ] **Step 2:** Tambahkan kedua alamat ke daftar `$expected` di `ScrimAuthorizationTest`. Jalankan kedua berkas. Harapan: FAIL karena rute belum ada.
- [ ] **Step 3:** Implementasikan. `reason` wajib, string, maksimal 200, di-trim. Pesan: "Hanya scrim yang belum dijadwalkan yang dapat ditutup." dan "Hanya scrim pending yang sudah dijadwalkan yang dapat dikonfirmasi." Throttle `30,1`.
- [ ] **Step 4:** Jalankan ulang. Harapan: PASS.
- [ ] **Step 5:** Commit `feat(scrim): close negotiations and confirm scheduled matches`.

### Task 3: Satu halaman per match

**Files:**
- Modify: `app/Http/Controllers/Admin/{ScrimMatchController,ScrimBuilderController}.php`, `app/Services/ScrimBuilder.php`, `routes/web.php`, `resources/js/components/scrims/{Schedule,Results,MediaVault}.svelte`
- Create: `resources/js/pages/Scrim/Match.svelte`, `resources/js/components/scrims/AgreementForm.svelte`
- Delete: `resources/js/pages/admin/ScrimBuilder.svelte`
- Test: `tests/Feature/Phase2B/ScrimMatchPageTest.php` (baru); sesuaikan `ScrimBuilderTest`, `UnifiedScrimTest`

**Interfaces:**
- Consumes: rute `decline` dan `confirm` dari Task 2.
- Produces: `GET /management/scrims/{match}?step=agreement|schedule|result|media` (`management.scrims.show`) merender `Scrim/Match`.
- Produces: props `builder` (bentuk `ScrimBuilder::props` sekarang), `step`, dan `match: { id, version, status, opponent, team, division: {slug,name}, series, scheduled, date_wib, open_room_at, ends_at, start_game_wib, finalized, past, can: { edit, schedule, confirm, decline, cancel, result } } | null`. `null` untuk match baru.

- [ ] **Step 1:** Tulis tes:
  - `opens the step that needs work`: BID → `agreement`; PENDING dan CONFIRMED belum terjadwal → `schedule`; terjadwal di masa depan → `schedule`; CONFIRMED yang selesai waktunya dan LIVE → `result`; COMPLETED belum final → `result`; COMPLETED final → `media`; CANCELLED dan DECLINED → `agreement` dengan semua `can` bernilai false.
  - `keeps an explicit valid step and ignores an unknown one`.
  - `denies members, View As and guests`: 403, 403, dan `/login`; isi respons tidak memuat catatan atau kontak.
  - `sends the builder address to the agreement step`: `/management/scrims/{id}/builder` → `?step=agreement`.
  - `returns to the match after saving`: BID → `?step=agreement`; PENDING → `?step=schedule`.
- [ ] **Step 2:** Jalankan berkas itu. Harapan: FAIL.
- [ ] **Step 3:** Implementasikan server. `can` dihitung dari status dan `calendar_event_id`, dengan syarat yang sama seperti service terkait. `past` = `scheduled_ends_at` sudah lewat.
- [ ] **Step 4:** Pindahkan formulir dari `ScrimBuilder.svelte` ke `AgreementForm.svelte` tanpa mengubah nama field. Match baru dibuka sebagai halaman, bukan dialog. `Match.svelte` menampilkan empat langkah sesuai mockup tanpa "Ubah Lineup"; tiap langkah berupa tautan. Batalkan dan Tutup Negosiasi meminta konfirmasi di dalam halaman.
- [ ] **Step 5:** Terapkan kelas baru pada `Schedule`, `Results`, dan `MediaVault` tanpa mengubah permintaan ke server. `MediaVault` untuk anggota tetap memakai mode `member`.
- [ ] **Step 6:** Jalankan `php artisan test tests/Feature/Phase2B tests/Feature/UnifiedScrimTest.php`, `npm run types:check`, `npm run build`. Harapan: PASS.
- [ ] **Step 7:** Commit `feat(scrim): work on each match from one page`.

### Task 4: Scrim Center

**Files:**
- Create: `app/Services/ScrimQueues.php`
- Modify: `app/Http/Controllers/ScrimOverviewController.php`, `resources/js/pages/Scrim/Overview.svelte`, `routes/web.php`, `resources/js/components/scrims/LiveRsvp.svelte`
- Delete: `Admin/ScrimNegotiationController.php`, `pages/admin/{ScrimNegotiationBoard,ScrimRecords}.svelte`, `components/scrims/{ScrimAdminTabs.svelte,navigation.ts}`
- Test: `tests/Feature/ScrimQueuesTest.php` (baru); ganti `ScrimNegotiationBoardTest`, sesuaikan `UnifiedScrimTest`, `ScrimBuilderTest`, `ScrimRsvpTest`

**Interfaces:**
- Produces: `ScrimQueues::query(string $queue, ?string $division, bool $manage): Builder` untuk `next`, `plan`, `result`, `all`; `ScrimQueues::counts(?string $division): array{next: int, plan: int, result: int}`.
- Produces: props `Scrim/Overview`: `tab`, `counts` (null untuk anggota), `matches` (paginate 20), `filters: { q, status }`, `canManage`.
- Produces: tiap baris `id, version, status, opponent, team, division: {slug,name}, series, scheduled, date_wib, start_game_wib, created_wib, calendar_date, calendar_event_id, rsvp, rsvp_deadline_wib, quota, reason`. `created_wib` dan `reason` hanya untuk admin.

- [ ] **Step 1:** Tulis tes:
  - `puts every unfinished match in exactly one work queue`: buat satu match untuk setiap status dengan kombinasi belum terjadwal, terjadwal mendatang, dan terjadwal lewat. Setiap yang bukan CANCELLED, DECLINED, atau COMPLETED final muncul tepat sekali di `next`, `plan`, atau `result`; ketiga pengecualian itu tidak muncul.
  - `explains why a result is needed`: "Belum dikonfirmasi", "Skor belum lengkap", "Belum final".
  - `treats a corrected but unfinalized result as unfinished`.
  - `shows members only confirmed and live matches`: `tab=plan` sebagai anggota menghasilkan `tab` = `next`, `counts` = null, tanpa match PENDING, tanpa `created_wib` dan `reason`.
  - `filters by division, opponent and status, twenty per page`.
  - `sends the old addresses to their new place`: setiap baris tabel "Alamat lama" di spec, dengan `division` dan `q` terbawa; anggota tetap 403.
  - `stays open without the Scrim tables`: 200 dengan daftar kosong.
- [ ] **Step 2:** Jalankan `php artisan test tests/Feature/ScrimQueuesTest.php`. Harapan: FAIL.
- [ ] **Step 3:** Implementasikan. "Final" memakai revisi terbaru dengan `version <= scrim_matches.version` dan `finalized_at` terisi, sama seperti kueri di `records()` sekarang. `next` urut waktu mulai; `result` dari yang terlama; lainnya `id` terbaru.
- [ ] **Step 4:** Bangun halaman sesuai mockup: empat tab dengan jumlah, kartu dengan bar kesiapan, tombol RSVP, Tutup Negosiasi dengan alasan di dalam kartu, dan keadaan kosong per tab. PENDING menampilkan "Menunggu konfirmasi" di tempat RSVP. `LiveRsvp` menerima `primary?: boolean` untuk IN berwarna cyan.
- [ ] **Step 5:** Ganti tautan ke alamat lama di `resources/js`; cari `management/scrims/records`, `/builder`, dan `scrimLink`. Harapan: hanya `/management/scrims/builder` untuk match baru yang tersisa.
- [ ] **Step 6:** Jalankan `php artisan test`, `npm run types:check`, `npm run build`. Harapan: PASS.
- [ ] **Step 7:** Commit `feat(scrim): group matches by the work they need`.

### Task 5: Lobby

**Files:**
- Modify: `app/Http/Controllers/DashboardController.php`, `resources/js/pages/Dashboard.svelte`, `resources/js/components/lobby/{NextMatchPanel,DivisionCard,AgendaPanel}.svelte`
- Test: `tests/Feature/UnifiedLobbyTest.php`, `tests/Feature/LobbyMatchTest.php`

**Interfaces:**
- Consumes: `ScrimQueues::counts` dari Task 4, `PageHead`, `Meter`, `StatusChip` dari Task 1.
- Produces: `/dashboard?division=`; `pendingWork: { plan: int, result: int, unplaced: int } | null`; `nextMatch.quota: int`.

- [ ] **Step 1:** Tulis tes:
  - `counts lobby tasks with the same rules as Scrim Center`: `pendingWork.plan` dan `.result` sama dengan `counts` dari `/scrims`, dengan dan tanpa `division=detonation`; `unplaced` tidak berubah oleh divisi.
  - `scopes the lobby to one division`: `nextMatch`, `recentResults`, dan agenda berdivisi hanya dari divisi itu; agenda tanpa divisi tetap tampil.
  - `ignores an unknown division`.
  - Ubah harapan lama `['negotiations' => 2, 'unplaced' => 1]` menjadi `['plan' => 2, 'result' => 0, 'unplaced' => 1]`.
- [ ] **Step 2:** Jalankan kedua berkas. Harapan: FAIL.
- [ ] **Step 3:** Implementasikan server. Props tetap closure supaya polling `nextMatch` 15 detik tidak membaca ulang riwayat.
- [ ] **Step 4:** Bangun ulang tampilan sesuai mockup. Kartu divisi, tugas, dan "Lihat Semua" membawa divisi terpilih. Admin mendapat "Kelola Match", anggota "Lihat Jadwal". Keadaan kosong panel match tetap ada.
- [ ] **Step 5:** Jalankan ulang Step 2, `npm run types:check`, `npm run build`. Harapan: PASS.
- [ ] **Step 6:** Commit `feat(lobby): match the approved reference`.

### Task 6: Battle Records dan petunjuk 2FA

**Files:**
- Modify: `app/Http/Controllers/DashboardController.php`, `resources/js/pages/BattleRecords/Index.svelte`
- Create: `resources/js/pages/SecurityRequired.svelte`
- Test: `tests/Feature/BattleRecordsTest.php`, `tests/Feature/Imp09SecurityTest.php`

**Interfaces:**
- Produces: setiap baris `records` mendapat `team: string | null` dan `media_count: int`; halaman mendapat `canManage: bool`.
- Produces: halaman `SecurityRequired` dengan prop `step: 'email' | 'two-factor' | 'sign-in'`.

- [ ] **Step 1:** Tulis tes:
  - `shows the team and only the media members may open`: tiga media, satu `MEMBER_VISIBLE` dengan `approved_at`; `media_count` = 1.
  - `guides an admin without two-factor instead of a bare 403`: status 403, komponen `SecurityRequired`, `step` = `two-factor`, tanpa `records` dan `divisionsStats`. Varian email belum terverifikasi dan sesi tanpa bukti menghasilkan `email` dan `sign-in`.
  - `keeps inactive users forbidden`.
- [ ] **Step 2:** Jalankan kedua berkas. Harapan: FAIL.
- [ ] **Step 3:** Implementasikan. `media_count` dihitung satu kali untuk 20 baris yang tampil. Tabel media yang belum ada menghasilkan 0. Middleware `EnsurePrivilegedAuthentication` tidak diubah; petunjuk hanya untuk `/battle-records`.
- [ ] **Step 4:** Bangun ulang halaman sesuai mockup: empat kartu, filter hasil, pencarian, tabel mulai 768px, kartu di bawahnya. Media dibuka di dalam halaman seperti sekarang. Paginasi dan keadaan kosong tetap ada.
- [ ] **Step 5:** Jalankan ulang Step 2, `npm run types:check`, `npm run build`. Harapan: PASS.
- [ ] **Step 6:** Commit `feat(records): match the approved reference`.

### Task 7: QA, dokumen, dan PR

**Files:**
- Modify: `tests/Browser/{lobby_qa,scrim_builder_qa,dashboard_qa,calendar_qa}.py`, `docs/design/LX_DESIGN_DECISIONS.md`
- Create: `tests/Browser/scrim_center_qa.py`, `docs/design/lx-nexus-stage2-mockup/{index.html,logo-lx.png}`

- [ ] **Step 1:** Sesuaikan skrip lama dengan label dan alamat baru; jangan melonggarkan pemeriksaan.
- [ ] **Step 2:** `scrim_center_qa.py` menjalankan satu match dari awal sampai akhir: buat, jadwalkan sebagai PENDING, konfirmasi, jawab RSVP sebagai anggota, isi hasil, finalisasi, lalu temukan di Battle Records. Skrip juga menutup satu negosiasi dengan alasan.
- [ ] **Step 3:** Skrip yang sama memeriksa superadmin, management, dan user pada 390, 768, 1024, 1440px, gelap dan terang: tanpa geser horizontal, nama lawan 120 karakter membungkus, target sentuh, fokus keyboard, tepat satu modul aktif, dan tanpa kesalahan konsol.
- [ ] **Step 4:** Tangkap layar Lobby, empat tab Scrim Center, halaman match, dan Battle Records; sandingkan dengan mockup. Perbaiki perbedaan yang bukan bagian dari "Penyesuaian setelah memeriksa kode".
- [ ] **Step 5:** Jalankan `php artisan test`, `node --test tests/Frontend/*.test.mjs`, `npm run types:check`, `npm run lint:check`, `npm run format:check`, `npm run build`, `vendor/bin/pint --dirty --format agent`, dan semua skrip browser. Harapan: semuanya lulus.
- [ ] **Step 6:** Catat keputusan baru di register desain: referensi menggantikan arah unslop, kisi dan sudut HUD di semua kartu, nomor modul, status DECLINED, dan konfirmasi match.
- [ ] **Step 7:** Commit, lalu tinjauan terpisah atas seluruh branch. Perbaiki temuan penting dengan tes yang gagal lebih dulu.
- [ ] **Step 8:** Perlihatkan tangkapan layar kepada owner. Push dan PR menunggu izin owner; sesudahnya segarkan `public/lx-build` dari artefak CI dalam commit terpisah.
