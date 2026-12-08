# 01 — Konteks Proyek, Audiens & Glosarium Domain

## Profil Proyek
- **Nama Proyek:** Luxury Elite (LX) — New Era Website (`LX_NEWERA_WEBSITE`)
- **Repositori:** `AhmadDFN/LX_NEWERA_WEBSITE`
- **Lingkungan Kerja:** Windows (lokal dev `D:\Luxury Elite\LX_NEWERA_WEBSITE`) dengan target deployment Business Web Hosting (PHP + MySQL + Static Vite Build tanpa Node SSR daemon).
- **Tujuan Utama:** Portal resmi komunitas esports **Luxury Elite (LX)** (berfokus pada Delta Force) yang menggabungkan halaman publik berestetika taktis (*Precision Tactical Luxury*), manajemen roster & tim per divisi, audit log transaksi, serta operasional *scrim* dan jalur rekrutmen bertahap.

## Target Audiens & Aktor Sistem
1. **Pengunjung Publik:** Calon anggota baru, partner/sponsor, dan komunitas luar yang melihat identitas clan, daftar pengurus, roster aktif yang menyetujui publikasi, serta status rekrutmen.
2. **Member (`user` — RBAC Level 1):** Anggota komunitas berusia **18+** (anggota aktif saat ini **21+**) yang mengakses portal member dan fitur partisipasi (seperti *Live RSVP Scrim* pada Phase 2).
3. **Pengurus Operasional (`management` — RBAC Level 2):** Satu level setara bagi seluruh pengurus clan untuk mengelola profil anggota Level 1, tim/divisi, impor roster XLSX, pengaturan rekrutmen, dan log operasional.
4. **System Governance (`superadmin` — RBAC Level 3):** Eksklusif akun **`iRzell`** dengan kendali penuh atas diagnostik sistem, tata kelola akun staf/pengurus, *feature flags*, dan audit log lintas seluruh pengurus.

## Glosarium Istilah Internal
- **RBAC 3 Level (`users.role`):** Pemisahan hak akses website antara `user` (Level 1), `management` (Level 2), dan `superadmin` (Level 3).
- **Pathway (`player_profiles.pathway`):** Jalur keanggotaan clan (`competitive`, `trial`, `casual`). Menentukan status kompetitif anggota, bukan role akses admin atau penempatan game.
- **Division (`divisions.slug`):** Tiga mode permainan resmi Delta Force di LX: `warfare` (Havoc Warfare), `detonation` (Detonation 5v5), dan `operation` (Hazard Operations 3v3).
- **Slot (`division_placements.slot`):** Posisi pemain dalam tim (`starter` atau `substitute`), ditambah `squad_code` khusus divisi `warfare`.
- **View As:** Fitur simulasi hak akses berbasis session yang hanya boleh turun tingkat (`superadmin` → `management`/`user`; `management` → `user`) dengan banner persisten tanpa mengubah role asli di database.
- **Tactical Impact & Astra-Core:** Sistem bahasa desain dark-gold-cyan dan koreografi animasi GSAP + Lenis khusus komponen UI publik (`MainLayout`, `Home`, `Roster`).
