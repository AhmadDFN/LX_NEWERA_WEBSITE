# HERMES Dashboard Operations — Audit dan Rencana Implementasi (DRAF)

Status: **draft untuk persetujuan**. Belum ada kode aplikasi yang diubah.
Owner: Hermes — paket kerja **MANAGEMENT usability audit + implementation plan**.
Baseline: `integration/izuna-calendar` @ `5341f115d200cddda63330a7f8dde48e99147127` (semua CI hijau menurut handoff owner).
Cabang kerja: `review/hermes-dashboard-operations` (worktree terpisah `D:\Luxury Elite\LX-hermes-dashboard-review`).
Target PR: **draft**, base `integration/izuna-calendar`. **Jangan merge.**

## 1. Batas kerja

Termasuk: audit statis dan rencana perbaikan operasional MANAGEMENT (halaman, aksi, state, aksesibilitas, destruktif, KPI, peran/pratinjau).

Tidak termasuk, dan tidak disentuh: kode aplikasi, `Dashboard.svelte`, `Overview.svelte` (halaman superadmin), `Superadmin System`, sidebar/theme bersama, iZuna, dependency, generated asset, produksi, fase yang sudah dikunci. Desain navigasi dashboard/member/superadmin dan iZuna control center menjadi milik ChatGPT. Tidak ada data member rekaan di dokumen ini.

## 2. Metode bukti

Pemeriksaan statis pada worktree baseline: `AGENTS.md`, `docs/00-core/*`, `DASHBOARD_REDESIGN_PLAN.md`, `PHASE_1B_3_RELEASE.md`, `PHASE_2A_LX_CALENDAR.md`, skill lokal `model-router`, `lx-design` (rute model terverifikasi; tidak ada fallback berbayar/premium; tidak ada dispatch child terverifikasi), `routes/web.php`, komponen `resources/js/components/dashboard/*`, `AppSidebar.svelte`, `ViewAsBanner.svelte`, controller `Admin/*`, dan seluruh halaman `resources/js/pages/admin/*` serta `resources/js/pages/Calendar/Index.svelte`.

**Tidak ada test yang dijalankan dan tidak ada screenshot yang diambil** dalam paket ini. Temuan berasal dari pembacaan kode, bukan dari observasi runtime. Setiap klaim visual (terutama light mode dan lebar layar) harus diverifikasi pada fase implementasi dengan checklist §6.

## 3. TemuanPrioritas

### 3.1 Duplikasi menu dan aksi (P1)

- Sidebar sudah memuat delapan entri MANAGEMENT: Command Overview, Kelola jadwal, Pengurus LX, Roster dan tim, Akun member, Impor Excel, Rekrutmen, Konten publik, Audit operasional (`AppSidebar.svelte:72-113`). `CommandOverview.svelte:55-64` mengulang delapan tautan yang sama sebagai “Quick actions”, termasuk Impor Excel dan Rekrutmen yang bukan tujuan harian utama.
- `Roster.svelte:45-50` menambahkan tiga tautan lokal (Ringkasan, Impor Excel, Akun member) yang juga sudah ada di sidebar dan di Command Overview. Tiga lapis navigasi untuk tujuan yang sama.
- `admin/Overview.svelte:69-95` (superadmin, milik ChatGPT) juga memiliki `WorkspaceAction` ganda dengan sidebar; disebut hanya sebagai konteks, tidak diubah di sini.
- Dampak: pengguna harus memilih antara tiga pintu masuk, dan “Quick actions” tidak punya hierarki — semua tautan tampil sama.

Usulan: Command Overview cukup 3–4 aksi kontekstual (lanjutkan jadwal hari ini, tinjau perubahan terbaru, buka roster, buka pengaturan rekrutmen bila tertutup). Hapus duplikat dari daftar aksi; tautan lengkap tetap di sidebar. Halaman roster cukup satu breadcrumb “Kembali ke ringkasan” via `Workspace`, bukan tiga tautan lokal.

### 3.2 Hierarki aksi dan kepadatan (P1)

- `Accounts.svelte:76-161` menaruh form “Buat akun” (8 field) **sebelum** daftar akun. Operator yang hanya ingin mengubah satu akun harus melewati form panjang.
- `Accounts.svelte:221-366`: setiap akun adalah `<details>` yang berisi form edit identitas, form reset password, opsional profil owner, opsional tautan profil, dan tombol “Hapus akun” — semuanya terbuka dalam satu panel tanpa urutan visual yang jelas. Tombol destruktif berada tepat setelah form profil.
- `Content.svelte:166-186`: per section, satu `<details>` “Tambah” plus satu `<details>` per entri; tiga section berarti enam sampai puluhan panel collapsible bertumpuk. Tidak ada ringkasan perubahan yang menonjol.
- `Roster.svelte:92-124`: edit profil dan tombol “Hapus member” bersebelahan di dalam satu `<details>`.
- `Logs.svelte:59-85`: tab filter (All/Superadmin/per-aktor) dan form filter (modul/aksi) terpisah; tab aktor bisa bertambah banyak dan tidak ada batas lebar.

Usulan:ubah urutan menjadi **lihat → cari → ubah → aksi lanjutan → hapus**. Form create dipindah ke `<details>` atau dialog terpisah di bagian bawah/header kanan. Reset password, tautan profil, dan hapus akun dipisah menjadi sub-bagian dengan label dan confirmation yang jelas. Konten publik dikelompokkan per section dengan editor aktif tunggal, bukan semua panel terbuka sekaligus.

### 3.3 Mobile, overflow, dan state (P1)

- Kalender: `Calendar/Index.svelte:231-294` memakai grid 7 kolom tetap dengan `min-h-16` di mobile. Di 375 px tiap sel ≈ 45 px lebar; nama event disembunyikan (`sm:hidden`,只剩下 hitungan “N jadwal”). Ini pilihan yang disengaja, tetapi tidak ada affordance yang jelas bahwa mengetuk angka tanggal akan membuka daftar hari di bawah — daftar berada di bawah grid, bukan di dekat sel yang diketuk.
- Filter kalender `Calendar/Index.svelte:172-212` memakai `sm:grid-cols-3`; di 375 px ketiga select bertumpuk dan konsumsi vertikal besar sebelum grid muncul.
- `Import.svelte:97-113`: tabel pratinjau dibungkus `max-h-72 overflow-auto` tanpa petunjuk scroll; di mobile kolom IGN/pathway/status mudah terpotong.
- `Logs.svelte:124-139`: blok `<pre>` before/after dalam grid `sm:grid-cols-2`; di mobile dua blok JSON penuh bertumpuk sebelum bisa ditutup.
- Loading state: `Import.svelte:32-44` punya `busy`; `Accounts.svelte:295,338,359-363` dan `Roster.svelte:117-122` punya `disabled={processing}`. Tetapi tidak ada indikator global untuk navigasi Inertia antarhalaman dan tidak ada skeleton untuk daftar. Empty state sudah ada dan bagus di beberapa tempat (`Accounts.svelte:367`, `Roster.svelte:125-127`, `Calendar/Index.svelte:222-228,309-315`, `Logs.svelte:142`), namun `Content.svelte` dan `Settings.svelte` tidak punya empty/error state khusus.
- Error state: `Import.svelte:38-40,118-120` mengumpulkan error ke dalam `<ul>`; `Accounts.svelte:149-154,288-293` memakai `role="alert"`. `Content.svelte:130-132` memakai `role="alert"`. `Settings.svelte:58-63` memakai `role="alert"`. Konsistensi warna belum seragam: `Accounts.svelte:151` memakai `text-red-500`, sementara form lain memakai `text-destructive`.

Usulan: standarisasi komponen state (empty/error/loading) yang dipakai ulang; linearisasi filter kalender menjadi satu toolbar ringkas dengan chip aktif; beri petunjuk “ketuk tanggal untuk melihat jadwal” di mobile; beri sticky action bar pada form panjang; samakan `text-destructive` untuk semua error.

### 3.4 Aksesibilitas (P2)

- `Workspace.svelte:78-83` memakai `id="lx-workspace-title"` tetap untuk setiap halaman. Karena satu halaman hanya satu `Workspace`, ini tidak bertabrakan saat ini, tetapi rapuh jika satu halaman nanti memuat dua workspace.
- `<summary>` di `Accounts.svelte:213-220`, `Roster.svelte:97-101`, `StaffProfiles.svelte:69-79`, `Content.svelte:169-180`, `Logs.svelte:111-115`, `Import.svelte` tidak punya `aria-expanded` eksplisit; browser menangani secara native, tetapi tidak ada ringkasan状态 (terbuka/tertutup) untuk pembaca layar.
- `Calendar/Index.svelte:250-267` sudah memakai `aria-label` + `aria-pressed` pada tombol tanggal — ini contoh yang baik dan harus dipertahankan. Tombol “+{n} lainnya” di `Calendar/Index.svelte:282-287` tidak punya `aria-label` yang menyebut tanggal.
- `CommandOverview.svelte:249-293` menyembunyikan SVG donut dengan `aria-hidden="true"`; angka total tetap tersedia di KPI dan legenda, jadi aman. Namun warna segmen (`#d4af37`, `#22d3ee`, `#a78bfa`) hanya dibedakan oleh warna; legenda memakai dot warna yang sama. Untuk buta warna, teks jumlah sudah ada di `CommandOverview.svelte:295-309`, jadi tidak ada informasi yang hilang.
- Fokus: tidak ada `skip link` ke konten utama di halaman MANAGEMENT; sidebar lebih dulu dibaca. `Workspace.svelte:52-56` sudah punya `aria-labelledby`, tapi target navigasi cepat belum ada.

Usulan: tambahkan `aria-label` deskriptif pada tombol “+n lainnya”, `aria-expanded` eksplisit pada `<summary>` yang berisi form, dan skip link ke `main`/`section` workspace. Uji keyboard penuh (Tab/Shift+Tab/Enter/Esc) pada dialog editor kalender.

### 3.5 Aksi destruktif (P1)

- `Roster.svelte:109-123`: “Hapus member” memakai `confirm()` dengan teks “Hapus profil, penempatan, dan akun login yang terhubung?”. Ini efek yang luas dan tidak bisa dibatalkan, tetapi konfirmasi hanya berupa dialog native satu kalimat tanpa daftar dampak.
- `Accounts.svelte:353-365`: “Hapus akun” memakai `confirm()` sederhana. Tidak ada penjelasan bahwa profil terhubung bisa ikut terpengaruh; controller `AccountController.php` melakukan transaksi dan validasi status profil (lihat baris 50, 75, 78), jadi risiko data sudah dijaga di server, tetapi operator tidak melihatnya.
- `Import.svelte:114-116`: “Simpan semua baris” melakukan commit atomik tanpa ringkasan jumlah baris yang akan berubah selain judul “Pratinjau N baris”. Tidak ada konfirmasi kedua.
- `Roster.svelte:161+`: tombol hapus tim juga perlu dicek apakah sudah memakai konfirmasi; pola yang sama sebaiknya diseragamkan.

Usulan: ganti `confirm()` native dengan dialog konfirmasi yang menyebut objek, jumlah entitas terkait, dan konsekuensi. Untuk impor, tampilkan ringkasan “N baris baru / M diperbarui” sebelum commit bila controller menyediakan data tersebut; jangan mengarang angka.

### 3.6 KPI nyata vs KPI semu (P1)

- `CommandOverview.svelte:176-200`: KPI “Roster aktif”, Competitive, Casual, Trial berasal dari `PlayerProfile::where('status','active')` (`CommandOverviewController.php:18`). Ini data nyata. Namun `total` dihitung dari `pathways` yang hanya berisi jalur `competitive/casual/trial` (`CommandOverview.svelte:23-40`); jika ada profil aktif dengan pathway di luar tiga nilai itu, KPI “Roster aktif” **lebih kecil** dari jumlah profil aktif sebenarnya. Perlu diverifikasi di implementasi dengan query agregat, bukan asumsi.
- `Accounts.svelte:60-75`: label “Akun pada halaman ini” dan “Akun aktif pada halaman ini” sudah jujur (hanya `accounts.data`, bukan total global). Ini contoh KPI yang benar dan harus dipertahankan.
- `Roster.svelte:51-68`: “Profil pada halaman ini” jujur; “Tim terdaftar di semua divisi” dihitung dari seluruh `divisions`, jadi campuran cakupan halaman vs global. Perfu jelas labelnya.
- `StaffProfiles.svelte:30-44`: “Profil dalam lingkup pengelolaan” dan “Izin publikasi tercatat” jujur.
- `Logs.svelte:52-57`: “{n} entri pada halaman ini” jujur.
- `Content.svelte:151-164`: jumlah entri dan jumlah “ditandai publik” dihitung dari koleksi yang dilewatkan controller — nyata, tetapi `is_verified` untuk legacy/achievements dan `is_active` untuk sponsor tidak sama artinya dengan “publik”. Perlu dicek di `SiteContentController`; label sebaiknya memakai istilah field yang sebenarnya (“terverifikasi” vs “aktif”) agar tidak menyesatkan.
- `System.svelte:27-38` (superadmin, konteks saja) sudah memakai diagnostik aktual.

Usulan: semua KPI wajib mencantumkan cakupan (“halaman ini” / “semua”), sumber, dan Reply waktu. Tidak boleh ada angka statis atau placeholder. Jika `pathways` bisa memiliki nilai di luar tiga jalur, tambahkan kategori “Lainnya” atau hitung total dari query terpisah.

**Status slice 1 (feat/hermes-management-ux):** KPI "Roster aktif" tetap memakai `total` (3 jalur). Jika ada `pathways` di luar `competitive/casual/trial`, kartu kini diberi label cakupan yang jujur dan jumlah sisanya ditampilkan, tanpa mengubah query atau mengarang kategori. Backend tetap sumber kebenaran; keputusan menambah kategori "Lainnya" atau query agregat diserahkan ke slice berikutnya setelah owner mengonfirmasi data.

### 3.7 Peran dan pratinjau (P1)

- `routes/web.php:54-55`: area `/management` dibuka untuk `management,superadmin`, `/superadmin` hanya `superadmin`, keduanya melalui `EnsurePrivilegedAuthentication`. `AccountController.php:25-27` membatasi daftar role berdasarkan `RolePreview::effective($request)`: saat superadmin sedang **view-as management/user**, daftar peran menyusut. Itu benar.
- `CommandOverview.svelte:22,116-120` menampilkan badge role dari `page.props.auth.effectiveRole`. Namun seluruh aksi di `CommandOverview.svelte:55-64` dan tautan rekrutmen di baris 169 tetap mengarah ke `/management/...` tanpa mempertimbangkan `viewAs`. Jika pratinjau `user` masih bisa membuka halaman management lewat URL, ini perlu diverifikasi terhadap middleware, bukan diasumsikan aman hanya karena sidebar menyembunyikan menu.
- `ViewAsBanner.svelte:8-10` hanya menampilkan kontrol di `dashboard`; di halaman MANAGEMENT, banner versi kedua (baris 56-74) muncul tetapi tanpa kontrol — pengguna harus kembali ke dashboard untuk keluar pratinjau. Tombol “Keluar” memakai `method="delete"` ke `/view-as`.
- `ViewAsBanner.svelte:16` dan `:59` memakai `bg-slate-950` tetap; tidak mengikuti tema terang. Ini milik komponen bersama (milik ChatGPT), dicatat sebagai input, bukan diubah di sini.

Usulan: audit silang `EnsureRole` + `RolePreview` untuk setiap endpoint MANAGEMENT di `routes/web.php:57-74` dengan sesi view-as; pastikan aksi dan badge memakai `effectiveRole`, bukan peran asli. Tambahkan tombol “Keluar pratinjau” yang dapat diakses dari halaman MANAGEMENT tanpa harus ke dashboard (koordinasi dengan pemilik sidebar/banner).

### 3.8 Tema terang/gelap (P1, perlu verifikasi runtime)

`CommandOverview.svelte` dan `KpiCard.svelte` memakai kelas teks hardcoded untuk tema gelap:

- `CommandOverview.svelte:97` `text-slate-100`, `:112/:134/:207/:234/:245/:346/:353` `text-slate-300`.
- `CommandOverview.svelte:223` `bg-white/10`, `:337` `divide-white/10`.
- `CommandOverview.svelte:259` `stroke="#334155"`, `:282` `fill="#f1f5f9"`, `:290` `fill="#cbd5e1"`.
- `KpiCard.svelte:16,25` `text-slate-300`, `:21` `text-slate-100`.

Jika `lx-command-panel` tidak memaksa latar gelap pada tema terang, teks ini akan berwarna terang di atas latar terang. `AppSidebar.svelte` dan `ViewAsBanner.svelte` juga memakai `bg-slate-950`, tetapi keduanya di luar paket ini. **Belum diverifikasi dengan screenshot** — lihat §6.

Usulan: ganti token hardcoded dengan `text-foreground`/`text-muted-foreground`/`border-border`/`bg-muted` dan warna SVG yang mengikuti CSS variable, kecuali panel memang didesain gelap permanen (maka nyatakan eksplisit dan uji kontras).

**Status slice 1 (feat/hermes-management-ux):** terverifikasi terhadap CSS aktual. `.lx-command-canvas` (app.css:364-369) dan `.lx-command-panel` (app.css:371-382) **selalu** gelap pada kedua tema (tidak ada varian `.dark`), jadi tidak ada light-on-light. Token hardcoded di atas adalah desain gelap permanen dan **dipertahankan**; menggantinya dengan `text-foreground` justru membuat teks terang di atas kanvas gelap saat tema terang. Kontras diverifikasi lewat build/type check, bukan screenshot.

## 4. Usulan per halaman dan kepemilikan file

File di bawah **tidak diubah sekarang**. Ini peta kepemilikan untuk fase implementasi setelah rencana disetujui.

| Halaman / area | Perbaikan yang diusulkan | File yang akan disentuh | Pemilik |
|---|---|---|---|
| Command Overview (`/management`) | Kurangi quick actions jadi 3–4 aksi kontekstual; perbaiki KPI “Roster aktif”; token warna tema; aria untuk grafik | `resources/js/components/dashboard/CommandOverview.svelte`, `resources/js/components/dashboard/KpiCard.svelte`, `app/Http/Controllers/Admin/CommandOverviewController.php` | Hermes (setelah approval) |
| Sidebar + pratinjau | Kurangi duplikasi menu; kontrol keluar pratinjau di halaman MANAGEMENT | `resources/js/components/AppSidebar.svelte`, `resources/js/components/ViewAsBanner.svelte` | **ChatGPT** (koordinasi, bukan milik Hermes) |
| Dashboard member / System Governance | Tidak disentuh paket ini | `resources/js/pages/Dashboard.svelte`, `resources/js/pages/admin/Overview.svelte` | **ChatGPT** |
| Roster dan tim | Pindah tombol hapus ke area terpisah + dialog konfirmasi; perjelas cakupan KPI tim; hapus tautan lokal duplikat; beri label “+n lainnya” di kalender terkait | `resources/js/pages/admin/Roster.svelte`, `app/Http/Controllers/Admin/RosterController.php` | Hermes |
| Impor Excel | Ringkasan pratinjau sebelum commit; petunjuk scroll tabel; error state seragam | `resources/js/pages/admin/Import.svelte`, `app/Http/Controllers/Admin/RosterImportController.php` | Hermes |
| Akun dan hak akses | Form create ke `<details>`/dialog; pisah reset password & hapus akun; konfirmasi destruktif; samakan warna error | `resources/js/pages/admin/Accounts.svelte` | Hermes |
| Pengurus LX | `aria-expanded` pada `<summary>`; kosongkan state lebih jelas | `resources/js/pages/admin/StaffProfiles.svelte` | Hermes |
| Rekrutmen | Tambah empty/error state; validasi URL terlihat jelas | `resources/js/pages/admin/Settings.svelte`, `app/Http/Controllers/Admin/SettingsController.php` | Hermes |
| Konten publik | Satu editor aktif per section; label “terverifikasi/aktif” sesuai field; state seragam | `resources/js/pages/admin/Content.svelte`, `app/Http/Controllers/Admin/SiteContentController.php` | Hermes |
| Audit log | Gabungkan tab + filter jadi satu toolbar; batasi lebar daftar aktor; `<pre>` collapse default | `resources/js/pages/admin/Logs.svelte` | Hermes |
| LX Calendar (editor + daftar) | Toolbar filter ringkas; petunjuk tap sel di mobile; `aria-label` pada “+n”; uji keyboard editor | `resources/js/pages/Calendar/Index.svelte`, `resources/js/components/calendar/EventEditor.svelte`, `resources/js/components/calendar/EventCard.svelte` | Hermes (editor hanya UI; logika wiki kalender tidak diubah) |
| Superadmin System, iZuna | Tidak disentuh | — | ChatGPT / owner iZuna |

## 5. Urutan implementasi yang disarankan (setelah approval)

1. Fondasi state & token: `KpiCard.svelte`, komponen state baru bila perlu, samakan `text-destructive`.
2. Command Overview: rangkum aksi, pastikan KPI dari query nyata, uji tema terang.
3. Roster + Impor + Akun: hierarki aksi dan konfirmasi destruktif.
4. Content + Settings + Logs + StaffProfiles: konsistensi state dan label.
5. Calendar: mobile toolbar, aria, keyboard.
6. Koordinasi dengan ChatGPT untuk sidebar/pratinjau; verifikasi lintas peran dengan `EnsureRole` + `RolePreview`.

Setiap langkah harus punya diff kecil dan CI hijau di cabang fitur masing-masing, breadth first tidak diperlukan. Tidak ada perubahan ke fase terkunci.

## 6. Acceptance checklist

Semua entrance: `/management`, `/management/calendar`, `/management/players`, `/management/roster/import`, `/management/accounts`, `/management/staff`, `/management/settings`, `/management/content`, `/management/logs`. Uji dengan dua peran: management dan superadmin, plus sesi view-as management/user.

**Layout — 375 px**
- [ ] Tidak ada horizontal scroll pada halaman mana pun.
- [ ] Tabel pratinjau impor dapat di-scroll secara jelas dan kolom tidak terpotong.
- [ ] Grid kalender 7 kolom masih dapat dibaca; tap tanggal membuka daftar hari yang terlihat di dekat sel.
- [ ] Toolbar filter kalender tidak mendorong grid keluar dari viewport pertama.
- [ ] Tombol aksi utama dapat dijangkau dengan satu tangan (tidak tertutup banner pratinjau).

**Layout — 768 px**
- [ ] KPI `grid-cols-2` tidak overflow; angka `tabular-nums` tidak terpotong.
- [ ] Form dua kolom (`sm:grid-cols-2`) tetap sejajar; label tidak terpotong.
- [ ] Panel kalender `sm:block` menampilkan maksimal dua event + tautan “+n lainnya”.

**Layout — 1440 px**
- [ ] `max-w-7xl` menjaga panjang baris; quick actions tidak lebih dari 4 item.
- [ ] Command Overview: KPI, divisi, donut, quick actions, aktivitas tidak saling bertabrakan.
- [ ] Audit log: tab aktor banyak tidak merusak toolbar.

**Tema terang & gelap**
- [ ] Teks不低于 kontras 4.5:1 pada latar panel di kedua tema.
- [ ] Donut SVG, dot legenda, dan progress bar terbaca di kedua tema.
- [ ] Banner pratinjau tidak menutupi konten di kedua tema.
- [ ] Error state `text-destructive` terbaca di kedua tema.

**State**
- [ ] Setiap halaman punya empty state yang menjelaskan tindakan berikutnya.
- [ ] Setiap submit menunjukkan `processing`/loading dan mencegah double submit.
- [ ] Error validasi memakai `role="alert"` dengan pesan dari server, bukan teks rekaan.
- [ ] Sukses memakai `role="status"`.

**Aksesibilitas**
- [ ] Navigasi keyboard penuh: Tab, Shift+Tab, Enter, Escape pada editor kalender.
- [ ] Skip link ke konten utama bekerja.
- [ ] Semua tombol ikon punya `aria-label`.
- [ ] `aria-current`/`aria-pressed` sesuai state aktif.
- [ ] Tidak ada informasi yang hanya disampaikan oleh warna.

**Destruktif & data**
- [ ] Hapus akun/member/tim memakai konfirmasi dengan daftar dampak, bukan `confirm()` polos.
- [ ] Impor Excel menunjukkan ringkasan jumlah baris sebelum commit.
- [ ] Tidak ada angka, nama, atau data member rekaan di UI maupun dokumentasi.
- [ ] KPI mencantumkan cakupan dan sumber query.

**Peran & pratinjau**
- [ ] `/management/*` menolak akses saat view-as `user` bila memang tidak diizinkan; diuji lewat HTTP, bukan hanya lewat sidebar.
- [ ] Badge peran mengikuti `effectiveRole`.
- [ ] “Keluar pratinjau” dapat diakses dari halaman MANAGEMENT.
- [ ] Aksi superadmin tidak bocor ke management melalui tautan langsung.

## 7. Keputusan terbuka

- Apakah `pathways` bisa berisi nilai di luar `competitive/casual/trial`? Need konfirmasi owner/DB sebelum mengubah KPI. **Jangan mengarang kategori.** → Slice 1: UI kini menghitung sisa di luar 3 jalur dan melabeli cakupannya; query backend tidak diubah.
- Apakah `is_verified` pada legacy/achievements benar-benar berkorelasi dengan publikasi? Perlu cek `SiteContentController` dan halaman publik.
- Apakah panel Command Overview memang didesain gelap permanen? Menentukan apakah token hardcoded perlu diganti atau cukup dikonfirmasi kontrasnya. → Terjawab: ya, `.lx-command-canvas`/`.lx-command-panel` selalu gelap; token dipertahankan.
- Siapa pemilik final kontrol “Keluar pratinjau” di halaman MANAGEMENT: ChatGPT (sidebar/banner) atau Hermes (halaman management)? Koordinasi sebelum implementasi.

## 8. Status paket ini

- Dokumen audit: commit `c7ba6a8`, draft PR #27.
- Slice 1 implementasi (branch `feat/hermes-management-ux`, worktree `D:\Luxury Elite\LX-hermes-management-ux`): hanya `CommandOverview.svelte` + pembaruan dokumen ini. `KpiCard.svelte` tidak perlu diubah setelah verifikasi CSS (props/`tone` tetap).
- Slice 1 mengubah: prioritas aksi harian jadi 4 (calendar, roster/tim, pengurus, akun member) dengan nomor urut; tujuan lain tetap lewat sidebar + tautan audit; label cakupan KPI 3 jalur; `immediateRender: false` pada tween GSAP; `motion-safe:active:scale` pada aksi; padding/space lebih rapat untuk mobile.
- Tidak berubah: props, route, backend, RBAC, sidebar, shared CSS, dependencies, aset.
- Test/build/format: lihat laporan akhir sesi; bila tooling lokal memblokir, ditulis apa adanya tanpa klaim PASS.
- PR: draft ke `integration/izuna-calendar`; **tidak di-merge**, tidak deploy.
- Slice 2 implementasi (branch `feat/hermes-roster-import-ux`, worktree `D:\Luxury Elite\LX-hermes-roster-import`, base `9456427` / PR29): hanya `Roster.svelte` + `Import.svelte`. Nav duplikat diganti back link Workspace (`backHref`); konfirmasi hapus member menyebut dampak nyata dari controller (profil + penempatan + avatar + akun login terhubung, transaksional); konfirmasi hapus tim menyebut syarat penempatan kosong (controller menolak bila masih ada); impor: label jumlah baris pratinjau diambil dari `preview.length` riil, hint invalidasi saat file diganti, catatan komit atomik (tidak ada simpan sebagian), feedback busy "Memproses…/Menyimpan…", `motion-safe:active:scale` pada tombol. Endpoint, nama form, validasi, pagination, kontrak data tidak berubah. ChatGPT tetap pemilik `Accounts.svelte` dan integrasi akhir.
