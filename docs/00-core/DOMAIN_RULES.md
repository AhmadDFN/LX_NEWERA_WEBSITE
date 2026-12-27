# Domain Rules & Data Architecture — Luxury Elite

## 1. Lapisan 1 — Website RBAC (`users.role`)

- Fortify menerima **Username atau Email**. `users.username` wajib dan unik; `users.email` nullable dan unik. Akun dibuat manual, bukan otomatis dari impor Excel; tanpa password default hardcoded.
- **`superadmin` (Level 3 — System Governance)** eksklusif akun `iRzell`: akses penuh `/superadmin/*` (System Diagnostics, Staff & Privilege Governance, Audit Log Terpisah Per-Management, System Feature Flags) dan `/management/*`. Backend melindungi akun ini dari edit, deaktivasi, penghapusan, atau perubahan role oleh `management`.
- **`management` (Level 2 — Admin Operasional Clan)** satu level setara bagi seluruh pengurus: akses `/management/*` (Command Overview, CRUD Roster & impor Excel all-or-nothing, Divisi/Team/Placement, Site Settings termasuk rekrutmen, editor konten publik (/management/content: riwayat, prestasi, sponsor), pengelolaan akun `user` Level 1 saja, All Logs operasional tanpa log `superadmin`). Backend wajib mengembalikan `403 Forbidden` untuk membuat akun Level 2/3, mempromosikan akun ke Level 2/3, atau mengedit kredensial, menonaktifkan, mereset password, maupun mengubah role akun Level 2/3, termasuk lewat impor atau URL langsung. Editor profil organisasi khusus pada /management/staff adalah pengecualian terbatas; tidak mengubah status, pengaitan akun, atau hak akses.
- **`user` (Level 1 — Member)**: portal publik dan fitur member (mis. RSVP scrim di Phase 2); `403 Forbidden` pada `/management/*` dan `/superadmin/*`.
- **`View As`** berbasis session, hanya turun: `superadmin` → `Management` / `User`; `management` → `User`. Tampilkan banner persisten dan aksi keluar preview. Jangan ganti identitas atau role tersimpan. Role efektif membatasi akses saat preview; tetap periksa role asli dan target pada server, dan audit mencatat aktor asli.

- **Autentikasi area pengurus:** Saat gerbang Phase 1B.3 diaktifkan, akun `management` dan `superadmin` memerlukan tantangan 2FA Fortify dalam sesi berjalan. Email tetap opsional. Jika email diisi, verifikasi diperlukan untuk akses pengurus. Akses pengaturan, verifikasi, dan pemulihan tetap tersedia untuk menuntaskan persyaratan.
- **Hapus akun sendiri:** Hanya akun `user`; wajib konfirmasi password. Nonaktifkan profil roster terkait dan catat snapshot aktor dalam transaksi penghapusan akun. Profil roster dipertahankan sebagai profil nonaktif tanpa tautan akun.

## 2. Lapisan 2 — Status & Jalur Keanggotaan Clan (`player_profiles`)

- `status`: `active` | `inactive`. Sinkronkan `users.is_active` dan status profil terkait secara atomik. Fortify menolak login nonaktif. `EnsureActiveUser` memutus sesi yang masih berjalan pada request autentikasi berikutnya: logout, invalidasi sesi, regenerasi token CSRF. Tidak ada push ke tab idle.
- `pathway`: `competitive` | `trial` | `casual`, wajib untuk `user`. Data awal: hanya **``IronFist`LX``**, **``Xua`LX``**, dan **``Tuff`LX``** `competitive`; delapan pengurus lainnya `casual`. Status profil pengurus (terkait login), pengaitan akun dan profil owner hanya boleh diubah superadmin. Management boleh mengedit IGN, title, divisi organisasi, pathway, penempatan game, avatar dan consent pada profil pengurus existing selain owner melalui /management/staff. Persetujuan publikasi baru atau perubahan IGN/foto yang tetap dipublikasikan memerlukan konfirmasi persetujuan pemilik. Data privat, UID dan kredensial tidak ditampilkan pada editor terdelegasi. Pathway bukan role akses atau penempatan game.
- Urutan tampil pengurus (staff_display_order) hanya dapat diubah melalui editor Superadmin; Management hanya melihat, termasuk View As Management.
- Pengaturan pribadi menggunakan profil roster yang terhubung dengan akun sendiri. IGN, avatar, lokasi tingkat provinsi/kota, class, spesialisasi kendaraan dan consent dapat diedit sendiri; UID, role, status, pathway, jabatan, divisi, placement, dan urutan tampil tetap administratif. Avatar privat hanya dapat diakses pemilik akun, tidak ada publikasi tanpa consent. Audit perubahan mandiri tidak menyimpan nilai privat.
- `title` adalah jabatan organisasi pengurus. Pada `/roster`, tampilkan hanya di kategori `Management`.

- **6 Kategori Halaman Roster Publik (`/roster`):**
  1. `Management` — Pengurus aktif dengan `publish_consent = true` (role website superadmin/management atau profil resmi dengan official_staff_key), menampilkan jabatan (title). Profil resmi boleh belum memiliki akun login. Pengaitan akun hanya oleh superadmin, sesuai Phase 1B.4.
  2. `Warfare` — Anggota aktif & `publish_consent = true` yang memiliki penempatan di divisi `warfare`.
  3. `Detonation` — Anggota aktif & `publish_consent = true` yang memiliki penempatan di divisi `detonation`.
  4. `Operation` — Anggota aktif & `publish_consent = true` yang memiliki penempatan di divisi `operation`.
  5. `Casual` — Anggota aktif & `publish_consent = true` dengan `pathway = 'casual'` (mencakup pengurus berjalur casual maupun member casual).
  6. `All Members` — Seluruh anggota aktif & `publish_consent = true` (termasuk pengurus dan member `trial`); setiap orang hanya muncul **satu kali** (deduplikasi) dan jabatan tidak ditampilkan.

## 3. Lapisan 3 — Mode, Class & Penempatan Delta Force

- `divisions`: `warfare` (Havoc Warfare), `detonation` (Detonation 5v5), `operation` (Hazard Operations 3v3). `Casual` berasal dari `player_profiles.pathway`, bukan tabel `divisions`.
- **Aturan Penempatan Divisi & Mode Permainan:**
  - Status keanggotaan umum (`active` / `inactive`) berada di `player_profiles.status`; jalur bermain berada di `player_profiles.pathway`.
  - Satu pemain boleh terdaftar di **lebih dari satu mode/divisi** (`warfare`, `detonation`, `operation`), tetapi dalam **satu divisi yang sama hanya boleh berada di satu team aktif** (`unique(['player_profile_id', 'division_id'])` pada penempatan berjalan; perpindahan memperbarui baris, histori masuk audit).
  - Tiap penempatan divisi menyimpan `team_id`, slot (`starter` / `substitute`), dan `squad_code` khusus Warfare.
  - Kuota awal per tim (LX-DEC-001–008): Detonation 5 inti + 2 cadangan, Operation 3 inti + 2 cadangan, Warfare 20 inti + 5 cadangan dengan squad_code. Target: konfigurasi Superadmin dengan pratinjau dampak; jangan keluarkan pemain otomatis saat kuota berkurang. Lihat [keputusan](../audit/DECISION_REGISTER.md).
  - Mengisi slot dari Susunan Tim hanya menambah satu penempatan untuk pemain aktif yang belum punya tim di divisi itu; penempatan di divisi lain tetap. Tim yang melebihi kuota mempertahankan pemainnya dan tidak menerima tambahan (LX-DEC-062).
- **Profil & Role dalam Game Delta Force:**
  - Tabel `player_profiles`: `ign` (unik), `title` (jabatan khusus Management), `avatar_path`, `status` (`active`/`inactive`), `pathway` (`competitive`/`trial`/`casual`), `publish_consent` (boolean), `province`, `city` (tanpa alamat lengkap), `primary_role` (`Assault`, `Engineer`, `Medic`, `Recon`), `secondary_roles` (JSON array), `is_vehicle_user` (boolean), `vehicle_specialties` (JSON array: `Lav G`, `Lav AA`, `FSV`, `MBT`, `LT`, `Amfiby`, `Assault Boat`, `Jet`, `Helicopter`), `is_ladies` (boolean internal).
  - Tabel `player_game_accounts`: `player_profile_id`, `game_slug` (default: `delta-force`), `account_uid` (unik per game).

## 4. Rekrutmen & Audit Log

- `recruitmentOpen = true` hanya jika `site_settings.recruitment_open` aktif dan `recruitment_url` tersedia serta tidak kosong.
- `activity_logs` **append-only**: `actor_user_id` nullable dengan FK `nullOnDelete`, `actor_snapshot` JSON, `actor_role`, `module`, `action`, `subject_type`, `subject_id`, `summary`, `changes` JSON (`before`/`after`), `ip_address`, `created_at`. Snapshot memuat kunci stabil akun agar riwayat tetap dapat diatribusikan setelah akun diubah atau dihapus. Mutasi dan audit dicatat dalam transaksi yang sama; jangan catat password, token, atau rahasia. Tidak ada endpoint edit/hapus log.
- Unduhan media scrim dicatat di audit. Pratinjau (salinan maksimal 960px di penyimpanan privat) memeriksa akses pada setiap permintaan tetapi tidak dicatat (LX-DEC-061).
- `/management/logs`: `All Logs` menggabungkan aktivitas operasional; seluruh entri `actor_role = superadmin` ditolak baik dari daftar maupun detail.
- `/superadmin/logs`: tab `All Logs`, `Superadmin`, dan tab terpisah per akun `management`, dengan detail **Before → After**.

## 5. Kebijakan Privasi & Konten Terverifikasi
- **Batas Usia:** Komunitas **18+** (anggota saat ini **21+**). Publikasi nama/IGN dan foto memerlukan `publish_consent = true`.
- **Data Internal Terlarang di Publik:** UID, provinsi/kota, class/role in-game, spesialisasi kendaraan, status `is_ladies`, `pathway`, dan kontak pribadi tidak pernah dikirim ke props halaman publik.
- **Verifikasi Ladies:** Penanda internal saja (bukan pembatas divisi kompetitif). Diverifikasi melalui video call oleh admin perempuan dan formulir persetujuan bertanda tangan digital—dilarang merekam VC atau menyimpan dokumen identitas sensitif.
- **Delegasi konten publik:** Management dan Superadmin dapat menambah, mengedit, mempublikasikan dan menarik publikasi riwayat, prestasi dan sponsor melalui editor sesuai area role. Prestasi yang dipublikasikan wajib mempunyai sumber HTTPS atau sertifikat gambar resmi yang tersedia pada /certificates/; sponsor hanya diaktifkan jika hubungan dan izin publikasi telah dikonfirmasi. Upload logo disimpan sebagai WebP di private storage dan hanya disajikan untuk sponsor aktif. Deskripsi sponsor bergantung pada migrasi tambahan; sebelum migrasi, editor dan landing tetap kompatibel. Semua perubahan dicatat atas aktor asli dalam transaksi yang sama. Endpoint /superadmin/content tetap khusus effective role Superadmin; tidak ada delegasi hak akses, jadwal Phase 2 atau penghapusan permanen.
- **Anti-Data Palsu:** Dilarang mengisi data contoh fiktif untuk prestasi, sponsor, atau jadwal aktif. Jika data belum tersedia di database, tampilkan *empty state* yang rapi.
