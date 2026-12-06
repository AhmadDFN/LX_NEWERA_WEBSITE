# Phase 1: Public Portal & Roster Foundation

> **Status:** Part 1A selesai; Fondasi 1B.1 terimplementasi; 1B.2 terimplementasi secara lokal.
> **Urutan Eksekusi:** Part 1A (Public Portal) -> Part 1B (Admin Roster & Excel Import)

## Part 1A — Public Portal (SELESAI)
1. **Persistent Layout (`MainLayout.svelte`):**
- Navbar HUD taktis (Home, Roster, Trophies/Legacy, CTA Rekrutmen) + Footer dengan tautan resmi LX.
- Integrasi Lenis Smooth Scroll + GSAP ScrollTrigger.
2. **Landing Page (`Home.svelte`):**
- **Hero Section:** Logo LX (`images/logo-lx.png`) dengan animasi pembuka **Tactical Impact**, identitas Luxury Elite, dan tombol CTA Rekrutmen dinamis dari tabel `site_settings` (`recruitment_open = true` -> aktif menuju form; `false` -> tombol nonaktif bertuliskan `"Coming Soon"`).
- **Jalur Komunitas:** Penjelasan ringkas jalur `Competitive`, `Trial`, dan `Casual`.
- **Roster Preview:** Sorotan roster aktif yang memiliki `publish_consent = true`.
- **Legacy & Prestasi:** Timeline singkat transisi **TBX -> Luxury Elite** serta kartu rekam jejak terverifikasi (termasuk partisipasi *DFNC Season 2: Mobile Warfare — Group D (2026)* lengkap dengan atribusi sumber Liquipedia).
3. **Upcoming Event & Sponsor:** Menampilkan data aktif dari database (atau *empty state* jujur bila belum ada jadwal/sponsor aktif).
4. **Halaman Roster Publik (`Roster/Index.svelte`):**
- Filter interaktif 6 kategori (`Management`, `Warfare`, `Detonation`, `Operation`, `Casual`, `All Members`) dengan transisi kartu GSAP.
- Pastikan backend controller hanya melakukan `select()` kolom publik (`ign`, `avatar_path`, `title` khusus Management) agar data internal tidak bocor di Inertia page props.

**Catatan penyelesaian Part 1A:** `HomeController` dan `RosterController` memakai `Schema::hasTable(...)`/`Schema::hasColumn(...)` guards; ketika skema roster belum tersedia, props tetap menyediakan enam kategori dengan daftar anggota kosong dan CTA rekrutmen tertutup. UI/empty state, navigasi Inertia, dan SFX sudah diverifikasi. Pengujian visual `gsap/Flip` dengan data terisi akan dilakukan setelah migrasi tabel Part 1B tersedia.

**ASTRA-CORE — Landing Page Final (Pre-1B):** Landing memakai `HeroSection`, `CommunitySection`, `ManagementSection` (1 leader + 10 pengurus divisi dengan kartu bergaya `luxuryelite.web.id`: overlay gradien, badge divisi di panel identitas di bawah foto, garis aksen cyan yang memanjang saat hover), `LegacyTimeline` (3 fase dinamis + arsip prestasi terverifikasi), dan `StandbyModules` (ringkasan divisi, aktivitas scrim, partner ELITE E-SPORT). Lenis smooth scroll diintegrasikan dengan `scrollToSection` dan `ScrollTrigger`. Material Precision Tactical Luxury (`.lx-glass`, `.lx-glass-silk`, `.lx-pill-*`, `gold-shimmer`, `cyan-silver-shimmer`) konsisten di desktop dan mobile. Props, filter privasi (`publish_consent`), dan tes `PublicPagesTest` tidak berubah.

**Mobile Redesign:** Di bawah `lg`, header 64 px dan drawer memisahkan rute halaman dari waypoint Home. HUD bawah berlaku hingga `xl`; rail kanan tetap di desktop. Lenis memakai tinggi navbar aktual agar judul seksi tidak tertutup. Hero 390 px memprioritaskan emblem 176 px, bezel 224 px, dan dua CTA sejajar; jumlah partikel mobile 16 dan animasi dekoratif menghormati reduced motion. Kartu leader vertikal terpusat menampilkan potret 4:5 selebar kartu tanpa badge menutupi mahkota. Tag divisi semua pengurus berada di panel identitas; grid pengurus, roster preview, dan ringkasan divisi tetap dua kolom di mobile. Tidak ada perubahan pada data publik atau filter consent.

## Part 1B — Auth, Skema Inti & Admin Roster (AKTIF)

Aturan kanonis: [DOMAIN_RULES](../00-core/DOMAIN_RULES.md). Rincian: [Rencana Phase 1B](../superpowers/plans/2026-12-04-phase-1b-auth-core-roster.md).

### 1B.1 — Fondasi (TERIMPLEMENTASI)

- Migrasi, model dan seeder inti: `users`, `site_settings`, `divisions`, `teams`, `player_profiles`, `player_game_accounts`, `division_placements`, `achievements`, `sponsors`, `activity_logs`. Seed tiga mode resmi dan rekrutmen tertutup, tanpa akun contoh/password default.
- Fortify Username/Email; sinkronisasi status profil ke `users.is_active`; `EnsureActiveUser` logout pada request berikutnya jika dinonaktifkan.
- Pisahkan RBAC website (`superadmin` eksklusif `iRzell`, `management`, `user`), status/pathway/title clan, serta mode/class/vehicle/placement game. Management hanya dapat mengelola akun Level 1; pelanggaran `403`.
- `/superadmin/*`: System Diagnostics, Staff & Privilege Governance, audit per akun, System Feature Flags. `/management/*`: Command Overview dan operasi sesuai matriks domain. `View As` hanya turun via session dengan banner persisten.
- Audit append-only. Management melihat All Logs operasional tanpa `superadmin`; Superadmin melihat All Logs, tab Superadmin, dan tab per akun management, dengan Before → After.

**Implementasi dan batas verifikasi:** `php artisan test` mencakup fondasi pada SQLite terisolasi, termasuk sesi nonaktif sebelum/selama tantangan 2FA, batas target RBAC, preview role, serta filter daftar/detail audit. Jangan jalankan migrasi terhadap database deploy tanpa backup dan verifikasi lingkungan. Untuk instalasi baru, `php artisan migrate --seed` membuat skema dan data referensi, bukan akun; bootstrap akun resmi dengan `php artisan lx:provision-superadmin` dari terminal interaktif. Akun lama tanpa username mendapatkan `member-<id>`; alamat email lama tetap dapat dipakai untuk login. Penempatan/akun produksi dan data profil pengurus tidak dibuat otomatis. Pada 1B.1, diagnostik, flag, dan roster operasional belum dicakup.

### 1B.2 — Operasional & Integrasi Publik (IMPLEMENTASI LOKAL)

- `/management/players` mengelola profil dan akun Level 1, serta tim per divisi. Tim dengan penempatan harus dikosongkan sebelum dihapus; divisi tim tidak diubah. Tim/slot dicek di server, termasuk saat impor. `/superadmin/accounts` memuat pengelolaan akun dan profil pengurus, tanpa memungkinkan pengurus memutasi staf lain.
- `/management/settings` mengelola rekrutmen. Portal menampilkan rekrutmen terbuka hanya jika flag aktif dan URL eksternal terisi.
- `/management/roster/import` memakai template satu sheet (maks. 5 MB / 500 baris). Isi UID sebagai teks, pilihan jamak dengan `|`, dan kolom boolean dengan `0`/`1`. `username` opsional untuk menautkan **akun `user` tanpa profil**; impor tidak membuat password/akun. Pratinjau tidak menulis profil, penempatan, atau audit; komit berkas yang sama mengulang validasi dan menyimpan satu transaksi bersama audit. Ekstensi PHP ZIP/DOM diperlukan; upload avatar membutuhkan GD dengan dukungan WebP.
- `/` dan `/roster` hanya menampilkan profil aktif dengan persetujuan publikasi. Pengurus awal tidak di-seed dan kartu landing kosong sampai ada profil pengurus yang sah. Avatar hasil unggah tersimpan di disk privat dan disajikan hanya jika profil aktif dan menyetujui publikasi. File publik lama tidak dihapus pada fase ini.
- Verifikasi lokal: Pest memakai SQLite terisolasi. Uji browser terautentikasi, koreografi Flip dengan data resmi, dan smoke test MySQL belum dilakukan. CRUD prestasi/sponsor tidak termasuk brief sistem 1B.2 terbaru.

Phase 1B.3 menutup URL potret lama dan menyiapkan gerbang CI serta keamanan. Lihat [checklist Phase 1B.3](PHASE_1B_3_RELEASE.md) untuk persyaratan verifikasi dan persetujuan rilis.
