# Panduan Operasional & Tata Kelola Superadmin (LX NEXUS)

> **Audiens:** `Superadmin` / Owner (`iRzell`).
> **Basis UI:** Shell **LX NEXUS** (`feat/lx-nexus-dashboard-shell` di atas `main` `e2e46cd`, candidate `4464f3a`).

---

## 1. Keamanan Akses & Batas Peran

- Role **`superadmin` (Level 3 — System Governance)** eksklusif untuk akun owner **`iRzell`** (`User::mayAuthenticate()` menolak login `superadmin` untuk username lain).
- **Persyaratan Akses Terprivilese (`EnsurePrivilegedAuthentication`)**: Saat `LX_ENFORCE_PRIVILEGED_AUTHENTICATION=true` di produksi, seluruh rute `/superadmin/*`, `/management/*`, dan `/view-as` mewajibkan:
  1. **2FA terkonfirmasi** (`two_factor_confirmed_at` aktif).
  2. **Email terverifikasi** jika kolom email terisi.
  3. **Session fingerprint valid** dari login password + tantangan 2FA pada sesi aktif.
- **View As (`/view-as`)**: `Superadmin` dapat melihat antarmuka sebagai `Management` atau `User` tanpa mengubah identitas atau role tersimpan di database. Audit log tetap mencatat **`iRzell`** sebagai aktor asli.

---

## 2. Navigasi Eksklusif Superadmin (LX NEXUS)

1. **Global Tile `System`** (`/superadmin/system`): Tersedia khusus untuk `Superadmin` untuk akses cepat ke Diagnostik Sistem.
2. **Global Tile `Command Center`** (`/management`): Akses penuh ke seluruh operasi harian `Management`.
3. **Contextual XMB Rail — Grup `Governance`**:
   - `Overview System` (`/superadmin`)
   - `Akun & Hak Akses` (`/superadmin/accounts`)
   - `Discord Center` (`/superadmin/discord`)
   - `Diagnostik Sistem` (`/superadmin/system`)
   - `Konten Owner` (`/superadmin/content`)
   - `Audit Governance` (`/superadmin/logs`)

---

## 3. Modul Governance Utama

### A. Overview System (`/superadmin`)
Ringkasan kendali organisasi LX dengan tautan langsung ke pengelolaan akun/pengurus, diagnostik sistem, Discord Center, konten publik, dan audit governance.

### B. Akun & Hak Akses (`/superadmin/accounts` & `/superadmin/staff`)
- Satu-satunya peran yang dapat membuat, mengedit, menonaktifkan, atau menghapus akun **`Management` (Level 2)** serta mengaitkan akun ke profil pengurus resmi (`official_profile_id`).
- Pencarian dan filter (`role`, `status`) pada `/superadmin/accounts` bekerja pada **halaman paginasi yang sedang aktif**.
- Akun owner (`iRzell`) dilindungi dari deaktivasi atau penurunan hak akses secara tidak sengaja.
- Perubahan `staff_display_order` (urutan tampil pengurus di portal publik) hanya dapat dilakukan oleh `Superadmin`.

### C. Diagnostik Sistem & Feature Flags (`/superadmin/system`)
Menampilkan status aktual server secara *read-only*:
- Koneksi **Database**, **Environment** (`production`), status **Debug** (`false` wajib di produksi), ketersediaan encoder **WebP**, serta keberadaan dan izin tulis direktori **private avatar storage**.
- **Feature Flags**: Mengaktifkan/menonaktifkan fitur terproteksi seperti **`avatar_upload`** dan **`roster_import`** dengan badge status `ON`/`OFF` yang jelas.

### D. Discord Center (`/superadmin/discord`)
- Menampilkan status konfigurasi integrasi **iZuna HTTP Interactions** dan **Calendar Sync** tanpa mengekspos token atau URL webhook.
- Memeriksa prasyarat teknis secara *read-only*: `IZUNA_APPLICATION_ID`, `IZUNA_PUBLIC_KEY` (Ed25519), **PHP Sodium**, `IZUNA_GUILD_ID`, `IZUNA_CHANNEL_ID`, `IZUNA_ALLOWED_ROLE_IDS`, skema Calendar, dan status `APP_DEBUG=false`.
- Menampilkan kesiapan destinasi divisi (`General`, `Detonation`, `Warfare`, `Operation`) dalam kondisi masked.
- Integrasi default dalam keadaan **`OFF`** (`IZUNA_ENABLED=false`, `DISCORD_CALENDAR_ENABLED=false`) hingga disetujui owner.

### E. Konten Owner (`/superadmin/content`) & Audit Governance (`/superadmin/logs`)
- `/superadmin/content`: Pengelolaan konten publik dengan hak akses penuh owner (terpisah dari delegasi `/management/content`).
- `/superadmin/logs`: Memiliki tab **`All Logs`**, **`Superadmin`**, serta tab terpisah **per akun `Management`**, lengkap dengan detail **`Before → After`**.
- **Catatan Append-Only**: Di tingkat aplikasi Laravel, log bersifat *append-only* (tanpa endpoint edit/hapus). Pada Business Shared Hosting, pembatasan ini ditegakkan di tingkat aplikasi, bukan *database-level immutability* pada user MySQL.
