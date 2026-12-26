# LX Nexus Tahap 1: Kerangka, Peta Modul, dan Lobby Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Satu beranda dan delapan modul tanpa alur berulang, dengan kerangka dan Lobby bergaya referensi.

**Architecture:** `workspaceNavigation.ts` menjadi satu sumber modul, tab, dan status aktif. Lobby menerima data dari `DashboardController`; kelayakan RSVP dipakai bersama lewat satu service. Tampilan memakai token yang dibatasi ke `.lx-nexus-shell`.

**Tech Stack:** Laravel 13, Inertia 3, Svelte 5 Runes, Tailwind 4, Pest, Playwright. Tanpa dependency baru.

**Spec:** `docs/superpowers/specs/2026-12-26-lx-nexus-stage1-shell-lobby-design.md`

## Global Constraints

- Tanpa migrasi, dependency baru, data contoh, Discord, atau perubahan website publik.
- Emas `#d4af37` hanya tombol utama; cyan `#22d3ee` hanya posisi aktif, fokus, tautan, hitung mundur.
- Kanvas `#020612`, panel `#090b10`, permukaan `#111625`, garis kartu `rgb(148 163 184 / 14%)`; kartu 12px, tombol 8px, jarak kelipatan 4.
- Tanpa glow, kisi latar, gradasi, label kapital renggang, atau bobot huruf di atas 600 pada kerangka dan Lobby.
- Operation tidak menampilkan WR. Kuota selalu dari `capacity`. WR kosong tampil "—".
- Target sentuh minimal 44px; `prefers-reduced-motion` mematikan animasi.
- `ScrimRsvpController` tidak diubah.
- Kerja di worktree `D:/LX-carbon-3.17`, branch `feat/lx-nexus-stage1` dari `origin/main`. Jangan sentuh worktree lain. Merge dan deploy menunggu izin owner.

## Review Focus

- Pengurus belum memenuhi 2FA membuka Lobby: halaman tetap terbuka, `pendingWork` dan `pathways` bernilai null (Task 2).
- Superadmin membuka alamat lama seperti `/management/logs`: modul Sistem tetap aktif, bukan tanpa modul aktif (Task 1).
- Batas RSVP lewat saat Lobby terbuka: pembaruan berikutnya menghilangkan tombol dan polling berhenti (Task 3).
- Nama tim atau lawan sangat panjang di 390px: teks membungkus, hitung mundur tetap terlihat, halaman tidak bergeser (Task 5).
- View As User dari halaman modul admin: diarahkan ke Lobby tanpa menu atau tugas admin (Task 2 dan 6).

## File Structure

- `resources/js/lib/workspaceNavigation.ts`: peta modul, tab, status aktif.
- `resources/js/components/dashboard/ModuleTabs.svelte` (baru): tab modul Akun, Konten, Sistem.
- `resources/js/layouts/app/AppNexusLayout.svelte`: header, rail, tab, filter divisi, navigasi HP.
- `app/Services/ScrimRsvpSummary.php` (baru): kelayakan dan hitungan RSVP.
- `resources/js/components/lobby/{NextMatchPanel,DivisionCard,AgendaPanel}.svelte` dan `resources/js/components/dashboard/PageHeader.svelte` (baru); `Dashboard.svelte` hanya menyusunnya.
- Dihapus bila tidak lagi dirujuk: `pages/admin/Overview.svelte`, `components/dashboard/{CommandOverview,KpiCard,WorkspaceAction}.svelte`, `CommandOverviewController.php`.

---

### Task 1: Peta modul

**Files:**
- Modify: `resources/js/lib/workspaceNavigation.ts`, `resources/js/components/RosterTabs.svelte`, `resources/js/pages/Roster/Workspace.svelte`
- Test: `tests/Frontend/imp07-navigation.test.mjs`

**Interfaces:**
- Produces: `workspaceNavigation(role, url)` mengembalikan `{ groups, primary, active, path, tabs, activeTab }`. Modul: `{ id, title, href, icon }`. `tabs: { id, title, href }[]` milik modul aktif, `[]` untuk modul tanpa tab bersama. `activeTab: string | undefined`.
- Produces: id modul `lobby`, `scrim`, `calendar`, `records`, `roster`, `accounts`, `public`, `system`.

- [ ] **Step 1: Ganti kedua tes dengan peta baru**

```js
const modules = (role) =>
    workspaceNavigation(role, '/dashboard').groups.flatMap((g) => g.items);

test('every role gets one destination per job', () => {
    assert.deepEqual(modules('user').map((m) => m.id),
        ['lobby', 'scrim', 'calendar', 'records', 'roster']);
    for (const role of ['management', 'superadmin']) {
        assert.deepEqual(modules(role).map((m) => m.id),
            ['lobby', 'scrim', 'calendar', 'records', 'roster', 'accounts', 'public', 'system']);
        assert.equal(new Set(modules(role).map((m) => m.href)).size, 8);
    }
    const href = (role, id) => modules(role).find((m) => m.id === id).href;
    assert.equal(href('user', 'roster'), '/roster');
    assert.equal(href('management', 'roster'), '/management/roster');
    assert.equal(href('management', 'accounts'), '/management/accounts');
    assert.equal(href('superadmin', 'accounts'), '/superadmin/accounts');
    assert.equal(href('management', 'system'), '/management/logs');
    assert.equal(href('superadmin', 'system'), '/superadmin/system');
    assert.ok(!modules('management').some((m) => m.href.startsWith('/superadmin')));
    assert.ok(!modules('superadmin').some((m) => m.href.includes('discord')));
});

test('old addresses keep exactly one active module and tab', () => {
    for (const [url, module, tab] of [
        ['/management/scrims/records?tab=matches', 'scrim', undefined],
        ['/management/scrims/12/builder', 'scrim', undefined],
        ['/management/calendar', 'calendar', undefined],
        ['/roster', 'roster', undefined],
        ['/management/players', 'roster', undefined],
        ['/management/roster/import/?page=1', 'roster', undefined],
        ['/management/accounts', 'accounts', 'accounts'],
        ['/superadmin/accounts?page=2', 'accounts', 'accounts'],
        ['/management/staff', 'accounts', 'staff'],
        ['/superadmin/content', 'public', 'content'],
        ['/management/settings', 'public', 'recruitment'],
        ['/management/alliance/campaigns', 'public', 'alliance'],
        ['/management/logs?entry=2', 'system', 'audit'],
        ['/superadmin/logs', 'system', 'audit'],
        ['/superadmin/system', 'system', 'settings'],
        ['/settings/security', undefined, undefined],
    ]) {
        const result = workspaceNavigation('superadmin', url);
        assert.equal(result.active, module, url);
        assert.equal(result.activeTab, tab, url);
    }
    assert.deepEqual(workspaceNavigation('management', '/management/logs').tabs.map((t) => t.id), ['audit']);
    assert.deepEqual(workspaceNavigation('superadmin', '/superadmin/logs').tabs.map((t) => t.id), ['settings', 'audit']);
});
```

- [ ] **Step 2:** Jalankan `node --test tests/Frontend/imp07-navigation.test.mjs`. Harapan: FAIL pada daftar modul.
- [ ] **Step 3:** Implementasikan peta. Grup `Operations`, `People`, `Public Content`, `Governance`; grup Personal dihapus. `primary` = lobby, scrim, calendar, roster. Pencocokan memakai awalan alamat per modul, awalan terpanjang menang. Judul tab: Akun, Pengurus; Konten, Rekrutmen, LX Alliance; Pengaturan, Audit.
- [ ] **Step 4:** Tambah tab `Profil publik` menuju `/roster` (key `public`) di `RosterTabs`. Pasang `RosterTabs active="public"` di `Roster/Workspace.svelte` bagi admin sebagai pengganti tombol "Kelola roster".
- [ ] **Step 5:** Jalankan ulang tes Step 2. Harapan: PASS.
- [ ] **Step 6:** Commit `feat(nexus): map workspace into eight modules`.

### Task 2: Satu beranda dan data admin

**Files:**
- Modify: `app/Enums/UserRole.php`, `routes/web.php`, `app/Http/Controllers/DashboardController.php`
- Delete: `app/Http/Controllers/Admin/CommandOverviewController.php` dan empat komponen beranda lama
- Test: `tests/Feature/UnifiedLobbyTest.php`; sesuaikan `FoundationTest`, `StabilizationTest`, `ViewAsReadOnlyTest`, `PublicContentDelegationTest`, `tests/Frontend/imp01.test.mjs`

**Interfaces:**
- Produces: prop `pendingWork: { negotiations: int, unplaced: int } | null` dan `pathways: { competitive: int, casual: int, trial: int } | null`.

- [ ] **Step 1: Tulis tes**

```php
it('moves pending work and pathways to the lobby for admins only', function () {
    foreach (['BID', 'NEGOTIABLE', 'DECLINED'] as $status) {
        ScrimMatch::create(['division_id' => Division::firstOrFail()->id, 'version' => 1, 'status' => $status]);
    }
    PlayerProfile::create(['ign' => 'Unplaced', 'pathway' => 'trial', 'status' => 'active']);
    $manager = User::factory()->create(['role' => 'management']);
    $this->actingAs($manager)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('pendingWork', ['negotiations' => 2, 'unplaced' => 1])
        ->where('pathways', ['competitive' => 0, 'casual' => 0, 'trial' => 1]));
    $this->withSession(['view_as' => 'user'])->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('pendingWork', null)->where('pathways', null));
});

it('keeps the lobby open but hides admin work without privileged authentication', function () {
    config(['lx.enforce_privileged_authentication' => true]);
    $this->actingAs(User::factory()->create(['role' => 'management']))->get('/dashboard')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('pendingWork', null)->where('pathways', null));
});

it('sends the old homes to the lobby after the role check', function () {
    $this->actingAs(User::factory()->create())->get('/management')->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'management']))->get('/management')->assertRedirect('/dashboard');
    $this->get('/superadmin')->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'superadmin']))->get('/superadmin')->assertRedirect('/dashboard');
});
```

- [ ] **Step 2:** Jalankan `php artisan test tests/Feature/UnifiedLobbyTest.php`. Harapan: tiga tes baru FAIL.
- [ ] **Step 3:** Implementasikan. Syarat admin: `Gate::allows('create', ScrimMatch::class)`, yang sudah memeriksa role efektif dan 2FA. Kedua beranda lama menjadi redirect di dalam grup middleware yang sama, nama route tetap. `destination()` mengembalikan `/dashboard` untuk semua role. Prop Lobby menjadi closure; statistik dan hasil berbagi satu pemanggilan `battleData`.
- [ ] **Step 4:** Ubah harapan tes lama hanya dari beranda lama ke `/dashboard` atau `assertRedirect('/dashboard')`; semua `assertForbidden` tetap. Pindahkan tes hitungan negosiasi lama ke tes baru.
- [ ] **Step 5:** Hapus halaman dan komponen beranda lama, lalu cari rujukannya dengan `grep -rn "admin/Overview\|CommandOverview\|KpiCard\|WorkspaceAction" resources/js app tests routes`. Harapan: hanya file hasil generate Wayfinder yang dibuat ulang oleh build.
- [ ] **Step 6:** Jalankan `php artisan test tests/Feature/UnifiedLobbyTest.php tests/Feature/ViewAsReadOnlyTest.php tests/Feature/Phase1B` dan `node --test tests/Frontend/*.test.mjs`. Harapan: PASS.
- [ ] **Step 7:** Commit `feat(nexus): make Lobby the single home`.

### Task 3: RSVP dan hasil terbaru

**Files:**
- Create: `app/Services/ScrimRsvpSummary.php`
- Modify: `app/Http/Controllers/ScrimOverviewController.php`, `app/Http/Controllers/DashboardController.php`
- Test: `tests/Feature/LobbyMatchTest.php`

**Interfaces:**
- Produces: `ScrimRsvpSummary::for(Request $request, Collection $matches, CarbonImmutable $now): array<int, array{mine: ?string, counts: array{IN:int,TENTATIVE:int,OUT:int}}>`; hanya pertandingan yang layak muncul sebagai key.
- Produces: `nextMatch.rsvp` (bentuk di atas atau null), `nextMatch.rsvp_deadline_wib` (string atau null), `recentResults` (maksimal tiga, bentuk `records` di Battle Records).

- [ ] **Step 1:** Tulis tes dengan nama dan pernyataan berikut, memakai cara membuat data di `tests/Feature/BattleRecordsTest.php` dan tes RSVP yang ada:
  - `shows lobby rsvp for a confirmed match before the deadline`: `nextMatch.rsvp.mine` null dan `counts` nol; setelah POST `IN` ke `/scrims/{id}/rsvp`, `mine` = `IN` dan `counts.IN` = 1.
  - `hides lobby rsvp when it cannot be answered`: dataset `LIVE`, batas RSVP lewat, agenda belum confirmed, dan sesi `view_as=user`; setiap kasus `nextMatch.rsvp` null dan halaman 200.
  - `matches scrim center rsvp`: `nextMatch.rsvp` sama dengan `upcoming.0.rsvp` pada `/scrims`.
  - `shows at most three finalized results, newest first`: empat hasil final dan satu belum final menghasilkan tiga id terbaru; hasil belum final tidak ada.
  - `shows operation results as points`: `result` = `points`, `score_for` null, `points` terisi.
- [ ] **Step 2:** Jalankan `php artisan test tests/Feature/LobbyMatchTest.php`. Harapan: FAIL karena prop belum ada.
- [ ] **Step 3:** Pindahkan kondisi layak dan metode `responses` dari `ScrimOverviewController` ke service tanpa mengubah aturannya, lalu pakai di kedua controller. Ambil `recentResults` dari tiga `records` pertama halaman satu.
- [ ] **Step 4:** Jalankan tes Step 2 ditambah `tests/Feature/BattleRecordsTest.php tests/Feature/Phase2B`. Harapan: PASS.
- [ ] **Step 5:** Jalankan `vendor/bin/pint --dirty --format agent`, lalu commit `feat(lobby): add RSVP and recent results`.

### Task 4: Kerangka

**Files:**
- Modify: `resources/js/layouts/app/AppNexusLayout.svelte`, `resources/css/app.css`, `resources/js/components/dashboard/Workspace.svelte`, `resources/js/components/UserMenuContent.svelte`, halaman admin yang memakai `backHref` ke beranda lama
- Create: `resources/js/components/dashboard/ModuleTabs.svelte`

**Interfaces:**
- Consumes: `tabs` dan `activeTab` dari Task 1.
- Produces: `ModuleTabs` dengan props `{ tabs: { id: string; title: string; href: string }[]; active?: string }`, tampil hanya bila `tabs.length > 1`.

- [ ] **Step 1:** Terapkan token pada `.dark .lx-nexus-shell`; hapus kisi, cahaya radial, gradasi panel, gradasi menu aktif, dan sudut pada `.lx-nexus-rail` serta `.nx-command-overview`. Pastikan menu dropdown dan dialog yang dirender di luar shell tetap terbaca di kedua tema.
- [ ] **Step 2:** Ubah header, rail, `ModuleTabs`, dan filter divisi sesuai spec bagian Kerangka. Filter hanya untuk `/management/scrims` dan `/management/scrims/records`; tombol memakai `aria-pressed`. `destination()` tetap membawa divisi di keempat halaman.
- [ ] **Step 3:** Laci HP hanya berisi modul di luar `primary`, View As, dan Tutup. Menu akun berisi Pengaturan Akun, Kunjungi Website, dan Log out.
- [ ] **Step 4:** Hapus `backHref` pada halaman utama modul: Accounts, AllianceCampaigns, Content, Import, Logs, Roster, Settings, StaffProfiles, System, dan `Roster/Workspace`. Pertahankan pada ScrimBuilder, AllianceCampaignPreview, dan detail ScrimRecords.
- [ ] **Step 5:** Jalankan `npm run types:check`, `npm run lint:check`, `npm run format:check`, dan `npm run build` secara paralel jika tidak saling menulis. Harapan: semua keluar 0.
- [ ] **Step 6:** Commit `feat(nexus): rebuild the workspace shell`.

### Task 5: Lobby

**Files:**
- Create: `resources/js/components/dashboard/PageHeader.svelte`, `resources/js/components/lobby/NextMatchPanel.svelte`, `DivisionCard.svelte`, `AgendaPanel.svelte`
- Modify: `resources/js/pages/Dashboard.svelte`, `resources/css/app.css`

**Interfaces:**
- Consumes: props dari Task 2 dan 3, `LiveRsvp`, `winRate`.
- Produces: `PageHeader` dengan props `{ title: string; meta?: string; actions?: Snippet }`.

- [ ] **Step 1:** Susun Lobby sesuai urutan dan sketsa di spec. Judul `Lobby`, meta tanggal WIB. Tombol `Request Scrim` menuju `/management/scrims/builder` hanya bila `pendingWork` tidak null.
- [ ] **Step 2:** Polling: `router.poll(15000, { only: ['nextMatch'] })` hanya selama `nextMatch.rsvp` ada; hentikan saat null atau komponen dilepas. Periksa di dokumentasi Inertia terpasang bahwa tab tersembunyi memperlambat atau menghentikan poll; bila tidak, hentikan lewat `visibilitychange`.
- [ ] **Step 3:** Tab Agenda memakai `role="tablist"`, panah kiri/kanan, dan dua daftar yang ada. Kartu divisi adalah satu tautan ke `/battle-records?division={slug}`.
- [ ] **Step 4:** Lengkapi teks kosong persis seperti spec: "Belum ada scrim terjadwal", "Tidak ada tugas menunggu", "Belum ada hasil final", "Belum ada agenda mendatang".
- [ ] **Step 5:** Jalankan empat pemeriksaan Task 4 Step 5. Harapan: semua keluar 0.
- [ ] **Step 6:** Commit `feat(lobby): rebuild around the next match`.

### Task 6: QA, dokumen, dan PR

**Files:**
- Modify: `tests/Browser/{dashboard_qa,imp07_qa,calendar_qa}.py`, `docs/audit/DECISION_REGISTER.md`, `docs/design/lx-nexus-preview.html`
- Create: `tests/Browser/lobby_qa.py`; salinan spec dan rencana ini

- [ ] **Step 1:** Perbarui QA lama: beranda admin menjadi `/dashboard`; tautan HP "Management" diganti "Akun & Pengurus" dengan tujuan sesuai role. Jangan melonggarkan pemeriksaan lain.
- [ ] **Step 2:** `lobby_qa.py` memeriksa tiga role, dua tema, dan lebar 390, 768, 1024, 1440: tanpa geser horizontal; tepat satu `aria-current="page"` di menu utama; jumlah modul 5 atau 8; rail tidak perlu digulir pada 1366×768; nama lawan 80 karakter membungkus dan hitung mundur terlihat; RSVP dapat dijawab lewat keyboard; View As User dari `/superadmin/system` membuka Lobby tanpa Request Scrim. Data hanya di SQLite sekali pakai.
- [ ] **Step 3:** Jalankan Pest penuh, tes frontend, dan setiap skrip browser secara terpisah dan bersamaan dengan port serta database masing-masing. Harapan: semua lulus; laporkan yang gagal apa adanya.
- [ ] **Step 4:** Tinjau hasil render terhadap checklist unslop dan referensi, maksimal tiga putaran. Simpan perbandingan Lobby kosong dan berisi, desktop dan HP, gelap dan terang.
- [ ] **Step 5:** Tambah keputusan register: delapan modul, Personal di menu akun, satu beranda, dan ganti referensi dengan versi 3.058 baris. Commit.
- [ ] **Step 6:** Tunjukkan tangkapan layar kepada owner. Setelah owner setuju: push, buka PR, segarkan `public/lx-build` dari artefak CI dengan commit terpisah. Berhenti sebelum merge.
