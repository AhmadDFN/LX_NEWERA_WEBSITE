# 04 — Data & Fakta Aktif Proyek

## 1. Status Fase & Repositori
- **Phase 1A (Selesai):** Public Portal (`MainLayout`, `Home`, `Roster` 6 kategori) dengan desain *Precision Tactical Luxury*.
- **Phase 1B (Selesai & Terpublikasi):** Fondasi RBAC 3 tingkat, Fortify login Username/Email, `View As`, CRUD akun/staf/profil/tim, rekrutmen, impor XLSX atomik + guard TOCTOU, serta portal publik berbasis `publish_consent = true`. Terkunci di commit `5a43c65` pada branch `feat/phase-1b-foundation` (77 tes Pest lulus, 652 assertions).
- **Phase 2 (Siap Dirancang):** Schedule Availability Publik, Scrim Operations & Live RSVP.
- **Phase 3 (Terkunci):** Rekrutmen Baru & Jalur Casual → Trial → Competitive.

## 2. Stack Teknis & Token Desain
- **Backend:** Laravel 13, PHP 8.3+, Laravel Fortify (Username atau Email), MySQL/MariaDB.
- **Frontend:** Inertia.js v3 (`@inertiajs/svelte`), Svelte 5 Runes, Vite 8, Tailwind CSS v4 (`@theme` di `resources/css/app.css`), GSAP 3 + Lenis.
- **Palet Warna:** Canvas `#020612`, Surface `#090b10` & `#111625`, Aksen Primer Cyan `#22d3ee`, Aksen Prestise Gold `#D4AF37`, Emerald `#10B981`, Crimson `#EF4444`, Amber `#F59E0B`.
- **Tipografi:** `Instrument Sans` (heading/body) dan `JetBrains Mono` / monospace (label HUD, kode divisi).

## 3. Aturan Bisnis & Kapasitas Tim
- **Akun Eksklusif:** `superadmin` hanya untuk `iRzell` (bootstrap CLI: `php artisan lx:provision-superadmin`). Tidak ada password default *hardcoded*.
- **Aturan Pathway Awal:** Hanya **`IronFist`LX`**, **`Xua`LX`**, dan **`Tuff`LX`** yang berstatus `competitive`; delapan pengurus lainnya `casual`. Hanya `superadmin` yang dapat mengubah profil, status, `title`, `pathway`, atau penempatan pengurus.
- **Kapasitas Tim per Divisi:**
  - `warfare` (Havoc Warfare): maksimal **25** pemain (**20** `starter` + **5** `substitute`, wajib `squad_code`).
  - `detonation` (Detonation 5v5): maksimal **7** pemain (**5** `starter` + **2** `substitute`).
  - `operation` (Hazard Operations 3v3): maksimal **4** pemain (**3** `starter` + **1** `substitute`).
- **6 Kategori Roster Publik (`/roster`):** `Management` (menampilkan `title`), `Warfare`, `Detonation`, `Operation`, `Casual` (`pathway = casual`), dan `All Members` (deduplikasi, tanpa `title`).
- **Kebijakan Anti-Data Palsu:** Dilarang mengisi data contoh fiktif untuk prestasi, sponsor, pengurus, atau jadwal aktif.
