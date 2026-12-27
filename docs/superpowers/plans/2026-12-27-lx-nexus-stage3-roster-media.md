# LX Nexus Tahap 3: Roster dan Media Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Roster dikelola dari Direktori, Susunan Tim, dan satu panel pemain; media semua match tampil di satu galeri dengan daftar peninjauan.

**Architecture:** Aturan simpan pemain (`RosterData`), tim, unggah, dan visibilitas tetap dipakai. Service baru `RosterDirectory` membaca daftar dan susunan tim. `ScrimMediaGallery` membaca media lintas match, dan `ScrimOutcome` menghitung hasil untuk Battle Records dan galeri sekaligus.

**Tech Stack:** Laravel 13, Inertia 3, Svelte 5 Runes, Tailwind 4, GD, Pest, Playwright. Tanpa dependency baru.

**Spec:** `docs/superpowers/specs/2026-12-27-lx-nexus-stage3-roster-media-design.md`

## Global Constraints

- Tampilan mengikuti `docs/design/lx-nexus-stage3-mockup/index.html`. Skill unslop tidak dipakai.
- Tanpa migrasi, dependency baru, data contoh di aplikasi, Discord, pengiriman otomatis, atau perubahan `Roster/Index.svelte`.
- Pakai kelas `.nx-*` dan `components/nexus/*` yang ada. Emas = buat, cyan = satu aksi utama, merah = hapus. Teks minimal 11px. Target sentuh 44px di bawah 768px.
- UID, domisili, class, jalur, kendaraan, Ladies, dan akun tidak pernah ada di props `/roster`.
- Kuota selalu dari `GovernanceRules::quota`. Kuota terlampaui: pemain dipertahankan, penambahan ditolak.
- Media baru selalu PRIVATE. Anggota hanya menerima MEMBER_VISIBLE dengan `approved_at` terisi.
- `Link` Inertia yang `href`-nya berubah dibungkus `{#key href}`.
- Kerja di worktree `D:/LX-carbon-3.17`, branch `feat/lx-nexus-stage3` dari `design/lx-nexus-stage3`. Push, merge, dan deploy menunggu izin owner.

## Review Focus

- Pemain sudah di Operation lalu mengisi slot Warfare: penempatan Operation tetap ada (Task 2).
- Dua pengurus mengisi slot terakhir bersamaan: yang kedua mendapat pesan slot penuh, bukan kelebihan pemain (Task 2).
- Pengurus A membuka panel, pengurus B memindahkan pemain, lalu A hanya mengganti IGN: perpindahan B tidak dibatalkan (Task 3).
- Persetujuan media dicabut sementara galeri anggota terbuka: pratinjau berikutnya ditolak (Task 5).
- IGN 100 karakter dan nama tim 100 karakter di 390px: teks membungkus, halaman tidak bergeser (Task 7).

## File Structure

- `app/Services/RosterDirectory.php` (baru): filter, hitungan, baris kartu, susunan tim, calon pemain.
- `app/Http/Controllers/Admin/RosterController.php`: props baru dan pengisian slot.
- `resources/js/components/nexus/Drawer.svelte` (baru): panel samping yang dipakai Roster dan Media.
- `resources/js/components/roster/{PlayerCard,PlayerPanel,TeamBoard,SlotPicker,CapacityCards}.svelte` (baru).
- `app/Services/ScrimOutcome.php`, `app/Services/ScrimMediaGallery.php`, `app/Http/Controllers/MediaGalleryController.php` (baru).
- `resources/js/pages/BattleRecords/Media.svelte`, `resources/js/components/scrims/{MediaPreview,MediaActions}.svelte` (baru).
- `RosterProfileForm.svelte` tetap untuk Akun dan Pengurus. Cabang yang hanya dipakai Roster (`accounts`, `placementFirst`) dihapus bila tidak ada pemakai lain.

---

### Task 1: Data Direktori dan Susunan Tim

**Files:**
- Create: `app/Services/RosterDirectory.php`
- Modify: `app/Http/Controllers/Admin/RosterController.php`
- Test: `tests/Feature/RosterDirectoryTest.php` (baru), `tests/Feature/UnifiedRosterTest.php`, `tests/Feature/Phase1B/RosterQuotaTest.php`

**Interfaces:**
- Produces: `RosterDirectory::CATEGORIES = ['all','management','warfare','detonation','operation','casual','unplaced']`; `query(array $filters): Builder`; `counts(array $filters): array<string,int>`; `row(PlayerProfile): array`; `lineup(Team): array`; `candidates(Team, ?string $q): array`.
- Produces: `GET /management/roster` dengan query `tab=teams`, `category`, `q` (maks. 100), `pathway`, `status`, `consent=yes|no`, `team`, `page`.
- Produces: props `activeTab: 'players'|'teams'`, `base`, `capacities`, `divisions` (bentuk sekarang), `filters`, `classes`, `vehicles`.
- Produces: props Direktori `profiles` (paginate 24), `counts`.
- Produces: props Susunan Tim `team: { id, name, division: {slug,name} } | null`, `lineup: Row[]`, `unplaced: { total: int, players: Row[] }` (maks. 30).
- Produces: props opsional (`Inertia::optional`) `player` (`?player=ID`, bentuk `Profile` sekarang), `accounts`, dan `candidates` (`?candidate=teks`, maks. 30).
- Produces: `Row = { id, ign, avatarUrl, pathway, status, publish_consent, staff: bool, title, uid, province, city, primary_role, placements: { division_id, division, team_id, team, slot, squad_code }[] }`. Untuk pengurus, `uid`, `province`, `city`, `primary_role`, dan `publish_consent` bernilai null.

- [ ] **Step 1:** Tulis tes:
  - `searches the whole roster, not one page`: 30 anggota, `?q=` nama ke-30 → `profiles.data` berisi 1 baris.
  - `filters by category, pathway, status and consent`: pemain di Warfare dan Operation muncul pada keduanya dan sekali pada `all`.
  - `counts unplaced players like the Lobby`: `counts.unplaced` sama dengan `pendingWork.unplaced` dari `/dashboard`; casual, nonaktif, dan pengurus tidak dihitung.
  - `counts follow the search but not the chosen category`.
  - `lists staff without their private fields`: baris pengurus punya `title`, `staff` = true, dan kelima field di atas null; `?player={id pengurus}` → 404.
  - `loads one player only when asked`: respons biasa tidak memuat `player`, `accounts`, `candidates`, email, atau username.
  - `shows the whole lineup including staff`: jumlah `lineup` sama dengan `starters + substitutes` tim itu.
  - `offers candidates without a team in that division`: urutan belum punya tim, lalu punya tim lain, lalu casual; nonaktif dan pengurus tidak ada.
  - `opens the first team when the team is unknown` dan `works without any team` (`team` = null, 200).
  - `sends the old placement tab to the unplaced category`: kedua alamat lama → `/management/roster?category=unplaced`; anggota tetap 403. Ganti tes `keeps placement pagination…` dengan pemeriksaan ini dan `View As` 403.
- [ ] **Step 2:** Jalankan `php artisan test tests/Feature/RosterDirectoryTest.php tests/Feature/UnifiedRosterTest.php`. Harapan: FAIL.
- [ ] **Step 3:** Implementasikan. Pengurus = profil di luar `rosterMembers()`. `avatarUrl` hanya diisi bila `status` active dan `publish_consent` true. Pencarian memakai `LIKE` dengan `%` dan `_` di-escape. Urut `ign`. Nilai filter tidak dikenal diabaikan.
- [ ] **Step 4:** Jalankan ulang Step 2 dan `php artisan test tests/Feature/Phase1B`. Harapan: PASS.
- [ ] **Step 5:** Commit `feat(roster): read the directory and lineups from the server`. Halaman lama belum cocok dengan props baru sampai Task 3; branch tidak di-push di antaranya.

### Task 2: Mengisi slot tim

**Files:**
- Modify: `app/Http/Controllers/Admin/RosterController.php`, `routes/web.php`
- Test: `tests/Feature/RosterSlotTest.php` (baru)

**Interfaces:**
- Produces: `POST /management/teams/{team}/players` dengan `player_id`, `slot: starter|substitute`, `squad_code?` (maks. 32, hanya Warfare). Redirect kembali; error pada kunci `player_id`, `slot`, atau `squad_code`.

- [ ] **Step 1:** Tulis tes:
  - `keeps other divisions when filling a slot`: pemain dengan penempatan Operation mengisi Warfare → 2 penempatan, baris Operation tidak berubah.
  - `refuses a full slot and an over capacity team`: error `slot`, jumlah penempatan tetap.
  - `refuses a player who already has a team in the division`: error `player_id`, tim lama tetap.
  - `refuses inactive players and staff`: error `player_id` untuk nonaktif, 403 untuk pengurus.
  - `accepts a squad code only for warfare`.
  - `records who filled the slot`: `activity_logs` berisi `module=roster`, `action=placement.create`, dengan before dan after.
  - `denies members and View As`: 403.
- [ ] **Step 2:** Jalankan `php artisan test tests/Feature/RosterSlotTest.php`. Harapan: FAIL.
- [ ] **Step 3:** Implementasikan `fillSlot(Request, Team, RosterData)`. Dalam satu transaksi: kunci profil, `ensureMember`, susun penempatan lama ditambah yang baru, lalu panggil `RosterData::save($profile, ['placements' => …])` supaya kuncian tim dan kuota tetap satu aturan. Petakan error `placements.N.*` ke kunci sederhana.
- [ ] **Step 4:** Jalankan ulang Step 2. Harapan: PASS.
- [ ] **Step 5:** Commit `feat(roster): fill a team slot without touching other divisions`.

### Task 3: Halaman Roster

**Files:**
- Create: `components/nexus/Drawer.svelte`, `components/roster/{CapacityCards,PlayerCard,PlayerPanel,TeamBoard,SlotPicker}.svelte`
- Modify: `resources/js/pages/admin/Roster.svelte`, `components/RosterTabs.svelte`, `components/RosterProfileForm.svelte`, `pages/admin/Import.svelte` (hanya tab), `pages/Dashboard.svelte:148`, `resources/css/app.css`
- Test: `tests/Feature/RosterDirectoryTest.php`, `tests/Browser/roster_media_qa.py` (baru)

**Interfaces:**
- Consumes: props Task 1, `POST /management/teams/{team}/players` dari Task 2.
- Produces: `Drawer { title: string, dirty?: boolean, onclose: () => void, header?: Snippet, footer?: Snippet, children: Snippet }` memakai `<dialog>` dengan `showModal()`. Escape dan klik luar menutup; `dirty` meminta konfirmasi; fokus kembali ke tombol pembuka.
- Produces: `RosterTabs { active: 'players'|'teams'|'import' }` dengan tiga tab, memakai kelas `lx-module-tab`.

- [ ] **Step 1:** Tambah tes Pest `keeps placements when they are not sent`: PATCH dengan `ign`, `pathway`, `status` tanpa `placements` → penempatan tetap. Harapan: PASS, karena aturan ini sudah berlaku dan dipakai panel.
- [ ] **Step 2:** Tulis `roster_media_qa.py` bagian roster dengan pola seed dan login dari `lobby_qa.py`:
  - Cari pemain di halaman kedua, buka panel, ganti IGN, simpan → kartu berubah dan panel tertutup.
  - Tutup panel dengan isian belum tersimpan → konfirmasi muncul.
  - Isi slot kosong dari Susunan Tim → pemain tampil di slot dan angka naik.
  - Kirim UID yang sudah dipakai dari bagian Publikasi → panel berpindah ke Identitas dan pesannya terlihat.
  - Buat, ubah nama, dan hapus tim kosong.
  - Tim melebihi kuota → tulisan "Over Capacity", semua pemain tampil, tidak ada slot kosong yang ditawarkan.
- [ ] **Step 3:** Jalankan skrip itu. Harapan: FAIL.
- [ ] **Step 4:** Bangun halaman sesuai mockup. `PlayerPanel` memuat `player` dan `accounts` dengan `router.reload({ only })`. Keempat bagian tetap ter-render dan disembunyikan dengan `hidden`, supaya isian tidak hilang. `placements` hanya dikirim bila diubah. Bentuk kiriman, unggah avatar, dan pilihan akun mengikuti `RosterProfileForm.submit` sekarang.
- [ ] **Step 5:** Ganti tautan Dashboard ke `/management/roster?category=unplaced`. Cari `tab=placement` di `resources/js`; harapan: tidak ada.
- [ ] **Step 6:** Jalankan ulang Step 3, `php artisan test`, `npm run types:check`, `npm run lint:check`, `npm run build`. Harapan: PASS.
- [ ] **Step 7:** Commit `feat(roster): manage players and lineups in one flow`.

### Task 4: Roster anggota

**Files:**
- Modify: `resources/js/pages/Roster/Workspace.svelte`
- Test: `tests/Feature/RosterPrivacyTest.php`, `tests/Browser/roster_media_qa.py`

**Interfaces:**
- Consumes: `CapacityCards` dari Task 3; props `/roster` yang sekarang, tanpa perubahan server.

- [ ] **Step 1:** Tambah tes `sends members only public roster fields`: kunci tiap anggota tepat `id, ign, avatarUrl`, dan `title` hanya pada `management`. Harapan: PASS (menjaga aturan yang ada).
- [ ] **Step 2:** Tambah skenario QA anggota: kategori, pencarian, penanda "Privacy Guard aktif", tidak ada UID atau tombol kelola. Jalankan. Harapan: FAIL.
- [ ] **Step 3:** Bangun tampilan. Divisi pada kartu disusun dari `membersByCategory`. Admin yang membuka `/roster` mendapat tautan "Kelola roster".
- [ ] **Step 4:** Jalankan ulang tes dan QA, `npm run types:check`, `npm run build`. Harapan: PASS.
- [ ] **Step 5:** Commit `feat(roster): show members the same directory without private fields`.

### Task 5: Data galeri, pratinjau, dan penolakan unggahan

**Files:**
- Create: `app/Services/{ScrimOutcome,ScrimMediaGallery}.php`, `app/Http/Controllers/MediaGalleryController.php`
- Modify: `DashboardController.php`, `Admin/{ScrimMediaController,ScrimMatchController}.php`, `app/Services/ScrimMediaVault.php`, `app/Models/{ScrimMatch,ScrimMedia}.php`, `routes/{web,imp06,scrim_media}.php`
- Test: `tests/Feature/MediaGalleryTest.php` (baru), `tests/Feature/Phase2B/ScrimMediaTest.php`, `tests/Feature/BattleRecordsTest.php`

**Interfaces:**
- Produces: `ScrimOutcome::from(?array $games, string $division, int $count): ?array{result, for, against, points, placements, played}`; null bila belum lengkap. `battleData` memakainya tanpa mengubah angka.
- Produces: `ScrimMatch::scopeMemberVisible(Builder)` dengan syarat yang sama seperti `ScrimMatchMemberProjection::from`; relasi `ScrimMedia::match()` dan `game()`.
- Produces: `GET /battle-records/media` (`battle-records.media`), query `division`, `kind`, `state=review|visible|archived`, `match`, `page`; anggota yang mengirim `state` diabaikan.
- Produces: props `BattleRecords/Media`: `items` (paginate 24), `filters`, `match: { id, opponent } | null`, `reviewCount: int|null` (null untuk anggota), `canManage`, dan opsional `matches` (`?opponent=teks`, maks. 20, tanpa CANCELLED dan DECLINED).
- Produces: `Item = { id, match_id, kind, division, opponent, date, game_number, result, visibility, preview_url, download_url, vod_url }`; `visibility` null untuk anggota.
- Produces: `GET /management/scrims/{match}/media/{media}/preview` (`scrim.media.preview`) dan `GET /scrims/{match}/media/{media}/preview` (`scrim.media.member-preview`).
- Produces: `project()` menambah `game_number` dan `preview_url`. Props match menambah `games: { id, number }[]`. Props `/battle-records` menambah `reviewCount`.

- [ ] **Step 1:** Tulis tes:
  - `shows members exactly what each match lists for them`: buat setiap gabungan status match, visibilitas, dan `approved_at`; id di galeri sama dengan gabungan id dari `/scrims/{match}/media`.
  - `gives managers the review queue`: `state=review` hanya PRIVATE; bawaan tanpa ARCHIVED; `reviewCount` mengikuti `division`.
  - `ignores the state filter for members` dan View As User mendapat data anggota.
  - `filters by division, kind and match, twenty four per page`.
  - `shows the result only once it is final`: sama dengan baris match itu di `/battle-records`.
  - `counts every active media for managers in battle records`: admin menghitung PRIVATE dan MEMBER_VISIBLE, anggota tetap 1.
  - `serves a small preview with the same access as the file`: WebP dengan sisi terpanjang ≤ 960, header `private, no-store` dan `nosniff`, tanpa log `scrim.media.download`; anggota 404 sebelum disetujui, 200 sesudahnya, 404 setelah dicabut; VOD 404; media match lain 404.
  - `makes the preview once`: permintaan kedua tidak menulis berkas baru.
  - `refuses uploads for closed matches`: CANCELLED dan DECLINED → 422 `errors.match`, tanpa berkas dan baris baru; daftar dan visibilitas tetap 200.
- [ ] **Step 2:** Jalankan ketiga berkas tes. Harapan: FAIL.
- [ ] **Step 3:** Implementasikan. Status match diperiksa setelah `lockForUpdate` di `ScrimMediaVault::store`. Pratinjau disimpan di `scrim-media/previews/{nama berkas asli}`; gambar yang sudah ≤ 960px dikirim langsung tanpa salinan. `MediaGalleryController` memakai `missingSecurityStep` yang sama dengan Battle Records; pindahkan fungsi itu ke tempat bersama.
- [ ] **Step 4:** Jalankan ulang Step 2 dan `php artisan test`. Harapan: PASS.
- [ ] **Step 5:** Commit `feat(media): read media across matches with safe previews`.

### Task 6: Halaman galeri dan langkah Media

**Files:**
- Create: `pages/BattleRecords/Media.svelte`, `components/scrims/{MediaPreview,MediaActions}.svelte`
- Modify: `pages/BattleRecords/Index.svelte`, `components/scrims/MediaVault.svelte`, `pages/Scrim/Match.svelte`, `layouts/app/AppNexusLayout.svelte`
- Test: `tests/Browser/roster_media_qa.py`, `tests/Browser/dashboard_qa.py`

**Interfaces:**
- Consumes: props dan rute Task 5, `Drawer` dari Task 3.
- Produces: `MediaVault { matchId: number, games: { id: number, number: number }[], closed?: boolean }`; mode `member` dihapus.
- Produces: `MediaActions { item, busy?: boolean, changed: () => void }` untuk Setujui, Cabut akses, Arsipkan, Pulihkan; dipakai galeri dan `MediaVault`.

- [ ] **Step 1:** Tambah skenario QA:
  - Admin membuka "Perlu ditinjau", menyetujui satu media → kartu hilang dari daftar dan angka tab turun.
  - Anggota melihat media itu di galeri, tanpa status akses atau tombol.
  - "Lihat N media" di tab Hasil → galeri tersaring; menghapus saringan menampilkan semua.
  - "+ Tambah Media" → pilih match → unggah gambar untuk Game 1 → tampil Privat dengan pratinjau.
  - Match dibatalkan → formulir unggah tidak ada.
- [ ] **Step 2:** Jalankan. Harapan: FAIL.
- [ ] **Step 3:** Bangun sesuai mockup. Gambar memakai `loading="lazy"`, `alt` berisi jenis, lawan, dan bagian. Teks konfirmasi persetujuan yang sekarang dipertahankan. "Media lain dari match ini" di panel dibaca dari daftar JSON per match yang sudah ada, sesuai role. Tambah `/battle-records/media` ke `divisionPaths`. Tarik gambar mengisi input berkas yang sama, jadi keyboard dan ketuk tetap berfungsi.
- [ ] **Step 4:** Jalankan ulang Step 2, `npm run types:check`, `npm run lint:check`, `npm run build`, dan `php artisan test`. Harapan: PASS.
- [ ] **Step 5:** Commit `feat(media): review and browse media in one gallery`.

### Task 7: QA, dokumen, dan PR

**Files:**
- Modify: `.github/workflows/calendar-browser.yml` (tambah `roster_media_qa.py`), `docs/00-core/DOMAIN_RULES.md` (pengisian slot, pratinjau tidak dicatat audit), `docs/audit/DECISION_REGISTER.md` (LX-DEC-061: Media di Battle Records; LX-DEC-062: Direktori dan Susunan Tim)

- [ ] **Step 1:** Tambah IGN, nama tim, dan nama lawan 100 karakter ke data QA; periksa `scrollWidth <= clientWidth` di 390, 768, 1024, dan 1440px, gelap dan terang, tiga role.
- [ ] **Step 2:** Periksa keyboard: panel, pemilih slot, dan pemilih match bisa dibuka, dipakai, dan ditutup; fokus kembali ke pembuka. Periksa `prefers-reduced-motion`.
- [ ] **Step 3:** Jalankan bersamaan: Pest penuh, semua skrip `tests/Browser`, tes frontend, types, lint, format, `vendor/bin/pint --test`, dan build. Harapan: semua PASS.
- [ ] **Step 4:** Sandingkan tangkapan layar dengan mockup dan simpan di `.omc/nexus-redesign/hasil-tahap3/`.
- [ ] **Step 5:** Minta satu review terpisah atas seluruh branch. Perbaiki temuan Critical dan Important dengan tes RED lalu GREEN.
- [ ] **Step 6:** Commit `docs(nexus): record the stage 3 decisions`. Laporkan ke owner dan minta izin push.

Perubahan workflow di Task 7 hanya menambah satu skrip QA; owner diberi tahu saat meminta izin push.
