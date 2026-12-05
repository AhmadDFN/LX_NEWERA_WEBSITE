# Phase 1: Public Portal & Roster Foundation

> **Status:** Part 1A selesai; Part 1B menjadi fase aktif berikutnya.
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

## Part 1B — Admin Roster Management (AKTIF)
1. **Migrasi Database Inti:** `users` (username + nullable email), `site_settings`, `divisions`, `teams`, `player_profiles`, `player_game_accounts`, `division_placements`, `achievements`, `sponsors`.
2. **Auth & RBAC Middleware:** Halaman login Svelte (Username atau Email) + proteksi grup rute `/management/*`.
3. **CRUD & Impor Excel All-or-Nothing (`/management/players`):**
- Form tambah/edit pemain satuan (lengkap dengan multi-role, vehicle specialties, dan penempatan lintas divisi).
- Impor Excel (`.xlsx`): validasi server-side seluruh baris -> tampilkan layar preview & daftar error per baris -> simpan dalam satu `DB::transaction()` hanya jika 100% baris valid dan bebas duplikat IGN/UID.
