# Panduan Operasional & Pengaturan Dashboard Management (LX NEXUS)

> **Audiens:** Pengurus / `Management` (dan `Superadmin` sebagai referensi batas akses).  
> **Basis UI:** Shell **LX NEXUS** (`feat/lx-nexus-dashboard-shell` di atas `main` `e2e46cd`).

---

## 1. Login, Navigasi & Pengaturan Dasar

### Login, Email, 2FA & Privileged Session
- Masuk melalui halaman `/login` menggunakan **Username** atau **Email** dan password.
- Pengaturan profil pribadi, ganti password, **Two-Factor Authentication (2FA)**, dan **Passkey** ada di menu **Akun** (`/settings/profile` & `/settings/security`).
- **Persyaratan Akses Pengurus (`EnsurePrivilegedAuthentication`)**: Saat gerbang keamanan produksi aktif (`LX_ENFORCE_PRIVILEGED_AUTHENTICATION=true`), seluruh rute `/management/*` dan `/view-as` mewajibkan:
  1. **Two-Factor Authentication (2FA)** sudah aktif dan terkonfirmasi (`two_factor_confirmed_at`).
  2. **Email terverifikasi** *apabila* akun memiliki alamat email (email tetap opsional; namun jika diisi, wajib diverifikasi sebelum akses pengurus diizinkan).
  3. **Sesi autentikasi terprivilese** yang valid (login dengan password + tantangan 2FA pada sesi berjalan). Jika Anda baru saja mengubah password atau mengaktifkan 2FA, sistem dapat meminta login ulang agar sidik jari sesi (*session fingerprint*) terbarui.

### Struktur Navigasi LX NEXUS
1. **Utility Header (Atas):**
   - Tombol **Tema** (Dark / Light) untuk kenyamanan membaca.
   - **View As Banner** (jika aktif): memungkinkan `Management` melihat tampilan dari sudut pandang `Member` (`/view-as`). Klik **Exit** pada banner untuk kembali ke mode `Management`.
   - **Profile Capsule** di kanan atas untuk menuju pengaturan akun atau logout.
2. **Global Tile Strip (Bar Navigasi Utama):**
   - `Lobby` (`/dashboard`): Hub ringkas anggota.
   - `Jadwal LX` (`/calendar`): Tampilan jadwal umum internal.
   - `Roster` (`/roster`) & `Portal LX` (`/`): Tautan cepat ke halaman publik.
   - `Command Center` (`/management`): Pusat kendali operasional `Management`.
   - `System` (`/superadmin/system`): *Khusus `Superadmin`.*
   - `Akun` (`/settings/profile`): Pengaturan profil & keamanan pribadi.
3. **Contextual XMB Rail (Menu Samping Command Center):**
   - Muncul saat berada di `/management/*` (otomatis menjadi *drawer* di layar `<= 1024px` dan *bottom nav* di mobile).
   - Untuk `Management`, menu terbagi menjadi 3 grup: **Operations**, **People**, dan **Public Content**. *(Grup **Governance** hanya tampil untuk `Superadmin`).*

---

## 2. Grup Operations

### A. Ringkasan (`/management`)
Halaman utama saat membuka `Command Center`:
- Menampilkan **6 aksi cepat harian** untuk langsung melompat ke tugas utama (Kelola Roster, Impor XLSX, Jadwal & Scrim, Akun Member, Konten Publik, LX Alliance).
- Menampilkan **angka ringkasan aktual** dari database (`pathways`, `divisions`, `recruitmentOpen`, dan aktivitas terbaru).

### B. Jadwal & Scrim (`/management/calendar`)
Digunakan untuk mengatur jadwal kegiatan dan scrim tim:
1. Klik tombol tambah event/jadwal, lalu isi:
   - **Judul & Deskripsi** acara.
   - **Divisi** (`Havoc Warfare`, `Detonation 5v5`, atau `Hazard Operations 3v3`) serta tim terkait bila ada.
   - **Waktu mulai & selesai** (input ditampilkan dalam zona waktu **WIB / Asia/Jakarta**).
2. Untuk mengubah jadwal yang sudah ada, pilih event terkait lalu simpan perubahan (*edit*).
3. **Kirim ke Discord**: Tombol publikasi Discord hanya aktif jika integrasi Discord (`IZUNA_ENABLED` / `DISCORD_CALENDAR_ENABLED`) diaktifkan oleh `Superadmin`. Pengiriman membutuhkan konfigurasi Discord yang lengkap di server (`IZUNA_PUBLIC_KEY` Ed25519, ekstensi **PHP Sodium**, `IZUNA_GUILD_ID`, `IZUNA_CHANNEL_ID`, `IZUNA_ALLOWED_ROLE_IDS`, serta webhook divisi yang terverifikasi). Saat status integrasi `OFF` (kondisi default), jadwal tetap tersimpan aman di kalender internal tanpa mengirim pesan ke Discord.

**Scrim & tampilan manajemen:** kalender manajemen mendukung acara Scrim (label/badge Scrim) dan tampilan drawer/projection untuk jadwal/batal; event Calendar V1 yang tidak tertaut tetap memakai editor lama (PR60).

### C. Rekrutmen (`/management/settings`)
Digunakan untuk mengatur status pendaftaran anggota baru di portal publik:
1. Aktifkan/nonaktifkan toggle **Status Rekrutmen (`recruitment_open`)**.
2. Isi **URL Pendaftaran (`recruitment_url`)** (misal link Google Form / Discord invite resmi).
3. Klik **Simpan** dan verifikasi di `Portal LX` (`/`).

---

## 3. Grup People

### A. Roster & Tim (`/management/players`)
Halaman ini memiliki dua tab utama:
1. **Tab `Pemain`**:
   - Gunakan filter (`pathway`, `status`, `consent`) dan pencarian untuk menemukan pemain dengan cepat.
   - **Tambah / Edit Pemain**: Isi nama/IGN, divisi, tim, pathway (`competitive` / `casual` / `trial`), status (`active` / `inactive`), serta unggah/crop foto avatar.
   - **Aturan Privasi Publik (`publish_consent`)**:
     - Perhatikan **badge consent** pada setiap profil.
     - Pemain dan fotonya **hanya tampil di `/roster` publik** jika `status = active` **DAN** `publish_consent = true` (sudah menyetujui publikasi).
     - Jangan mengaktifkan `publish_consent` tanpa persetujuan pemain yang bersangkutan.
2. **Tab `Tim per Divisi`**:
   - Tambah, ubah nama, atau hapus tim di bawah masing-masing divisi resmi.

### B. Pengurus LX (`/management/staff`)
Digunakan untuk mengatur profil publik jajaran pengurus/staf LX yang ditampilkan di halaman publik (nama tampilan, jabatan/peran publik, dan status tampil), terpisah dari hak akses login sistem.

### C. Akun Member (`/management/accounts`)
Digunakan untuk mengelola **akun `Member` (Level 1 / `user`) saja**:
1. Gunakan pencarian serta filter **`role`** dan **`status`** serta tombol **`Reset filter`**. **Catatan:** filter dan pencarian ini bekerja pada **halaman paginasi yang sedang aktif** (bukan pencarian lintas seluruh halaman sekaligus).
2. **Tambah Akun**: Buat akun baru dengan username, nama, dan password awal khusus untuk role `user` (`Member`).
3. **Batas Wewenang Ketat**:
   - `Management` **tidak dapat** membuat akun `management` atau `superadmin`, mempromosikan akun ke level `management`/`superadmin`, maupun mengedit kredensial, menonaktifkan, mereset password, atau menghapus akun `management`/`superadmin` (server mengembalikan `403 Forbidden`).
   - **Akun Owner (`iRzell`) diproteksi penuh** oleh sistem.

### D. Impor Roster (`/management/roster/import`)
Digunakan untuk **menambahkan profil roster baru** secara massal dan atomik melalui Excel (`.xlsx`):
1. **Sifat Impor (Create-Only)**: Impor XLSX **membuat profil baru**, bukan memperbarui (*update*) profil yang sudah ada di database. Untuk mengubah profil yang sudah ada, gunakan halaman `/management/players` atau `/management/staff`.
2. **Langkah 1 — Unduh Template**: Klik unduh template resmi (`/management/roster/import/template`). Jangan mengubah nama header kolom pada template.
3. **Langkah 2 — Isi & Unggah File**: Isi data pemain di Excel sesuai format, mulai baris 2 pada lembar Roster. Isi minimal IGN, pathway dan status. Pilih file .xlsx di halaman Impor Roster (maksimal 500 baris data dan 5 MB). Jika muncul kesalahan seperti Q4, perbaiki kolom Q baris 4 di Excel, simpan dan pilih ulang file.
4. **Langkah 3 — Pratinjau & Cek Error**: Sistem memvalidasi setiap baris sebelum menyimpan. Jika ada baris bermasalah, perbaiki file Excel berdasarkan pesan error per baris yang tampil.
5. **Langkah 4 — Konfirmasi Impor**: Jalankan impor setelah seluruh baris valid (impor bersifat atomik: jika gagal validasi, tidak ada baris yang tersimpan). Pratinjau menampilkan baris, IGN, pathway, status, dan consent/publish_consent (PR54).

---

## 4. Grup Public Content

### A. Konten Publik (`/management/content`)
Digunakan untuk memperbarui teks/data bagian publik website dan daftar **Sponsor**:
1. Pilih *section* yang ingin diubah, perbarui isi/status aktifnya, lalu klik **Simpan**.
2. Untuk **Sponsor**, unggah logo sesuai format yang didukung; sistem otomatis memproses dan menyimpannya ke storage privat yang disajikan aman melalui `/sponsor-logos/{file}`.

### B. LX Alliance (`/management/alliance/campaigns`)
Digunakan untuk mengelola kampanye partner/brand (seperti `LX × RAPS POINT`) yang tampil di hero landing page:
1. **Buat / Edit Campaign**:
   - Pilih partner/sponsor terkait, isi judul campaign, tautan media/TikTok, mode tampilan, dan jadwal tayang (WIB).
   - Simpan sebagai **Draft** terlebih dahulu.
2. **Preview Sebelum Tayang**:
   - Gunakan fitur **Preview** untuk memeriksa tampilan campaign sebelum dipublikasikan ke pengunjung.
3. **Publish, Pause, Archive & Featured**:
   - Ubah status ke **`published`** jika hak media dan jadwal sudah disetujui owner.
   - Pilih **Featured** pada 1 campaign aktif yang ingin ditampilkan sebagai takeover utama di beranda (`/`).
   - Gunakan **`paused`** atau **`archived`** untuk menghentikan penayangan kapan saja tanpa menghapus riwayat.

### C. Audit Operasional (`/management/logs`)
- Menampilkan riwayat perubahan operasional (pembuatan akun `Member`, perubahan roster, impor XLSX, perubahan konten/campaign).
- **Batasan Akses Log**: `Management` **tidak dapat melihat log aktivitas `Superadmin`** — seluruh entri dengan `actor_role = superadmin` disaring dari daftar dan ditolak pada halaman detail.
- Gunakan filter untuk melacak aktivitas, lalu klik baris log untuk melihat detail **`Before → After`**.
- **Perilaku Append-Only (Aplikasi vs Database)**: Di tingkat **aplikasi Laravel**, `activity_logs` bersifat *append-only* (tidak ada endpoint edit maupun hapus log). Namun pada lingkungan **Business Shared Hosting**, proteksi ini berada di level aplikasi (bukan *immutable trigger/grant* terpisah di level database MySQL karena keterbatasan hak akses DB shared hosting).

---

## 5. Batas Wewenang & Checklist Harian Management

| Area | Management | Superadmin |
|---|---|---|
| Ringkasan, Jadwal, Rekrutmen | Ya | Ya |
| Roster, Tim, Pengurus, Impor XLSX | Ya | Ya |
| Akun Member (di bawah levelnya) | Ya | Ya (semua non-owner) |
| Konten Publik, LX Alliance, Audit Logs | Ya | Ya |
| Kelola Staf/Admin (`Governance`) & Discord/System Flags | **Tidak** | Ya |

### Checklist Cepat Sebelum Menutup Sesi Kerja
- [ ] Pastikan akun baru/perubahan role sudah sesuai kebutuhan (tidak ada akun uji tertinggal aktif).
- [ ] Pastikan pemain baru yang tampil di `/roster` publik memang memiliki izin `publish_consent`.
- [ ] Selalu cek **Preview** dan konfirmasi jadwal sebelum mempublikasikan campaign di `LX Alliance`.
- [ ] Jika sempat menggunakan **View As**, klik **Exit** agar kembali ke mode normal.
