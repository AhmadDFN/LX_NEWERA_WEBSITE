# Domain Rules & Data Architecture — Luxury Elite

## 1. Autentikasi & Hak Akses (RBAC)
- **Login Fleksibel:** Kolom `users.username` (unik, wajib) dan `users.email` (nullable, unik). Form login menerima **Username atau Email** agar member tidak wajib menyerahkan email sementara akun staff tetap dapat masuk.
- **Akun Member:** Dibuat manual oleh admin (tidak otomatis dibuat saat impor Excel). Dilarang memakai password default hardcoded.
- **Official Role Enum (`users.role`):** `superadmin`, `manager`, `coach`, `competitive`, `trial`, `casual`.

## 2. Struktur Roster & Divisi (Delta Force)
- **6 Kategori Halaman Roster Publik:**
1. `Management` — Hanya pengurus, menampilkan jabatan (mis. Founder).
2. `Warfare`
3. `Detonation`
4. `Operation`
5. `Casual`
6. `All Members` — Seluruh anggota aktif termasuk pengurus; setiap orang hanya muncul **satu kali** (deduplikasi). Jabatan hanya muncul di kategori Management.
- **Aturan Penempatan Divisi:**
- Status keanggotaan umum (`active` / `inactive`) terpisah dari status kompetitif (`is_competitive`: boolean).
- Satu pemain boleh terdaftar di **lebih dari satu divisi** (`Detonation`, `Operation`, `Warfare`), tetapi dalam **satu divisi yang sama hanya boleh berada di satu team aktif**.
- Tiap penempatan divisi menyimpan `team_id`, slot (`starter` / `substitute`), dan `squad_code` khusus Warfare.
- Panduan kapasitas per team: Detonation (7: 5 inti + 2 cadangan), Operation (4: 3 inti + 1 cadangan), Warfare (25: 20 inti + 5 cadangan).
- **Profil & Game UID:**
- Tabel `player_profiles`: `ign` (unik), `avatar_path`, `publish_consent` (boolean), `province`, `city` (tanpa alamat lengkap), `primary_role` (`Assault`, `Engineer`, `Medic`, `Recon`), `secondary_roles` (JSON array), `is_vehicle_user` (boolean), `vehicle_specialties` (JSON array: `Lav G`, `Lav AA`, `FSV`, `MBT`, `LT`, `Amfiby`, `Assault Boat`, `Jet`, `Helicopter`), `is_ladies` (boolean internal).
- Tabel `player_game_accounts`: `player_profile_id`, `game_slug` (default: `delta-force`), `account_uid` (unik per game).

## 2.1 Kontrak Status Publik Part 1A
- CTA rekrutmen hanya dianggap terbuka (`recruitmentOpen = true`) jika `site_settings.recruitment_open` aktif dan `recruitment_url` tersedia serta tidak kosong. Tanpa URL form, CTA tetap tertutup.
- Status keanggotaan `active` / `inactive` berada di `player_profiles.status`. `division_placements` memetakan penempatan divisi dan tidak memiliki kolom status terpisah; publikasi roster tetap dibatasi status profil aktif dan consent.

## 3. Kebijakan Privasi & Konten Terverifikasi
- **Batas Usia:** Komunitas **18+** (anggota saat ini **21+**). Publikasi nama/IGN dan foto memerlukan `publish_consent = true`.
- **Data Internal Terlarang di Publik:** UID, provinsi/kota, spesialisasi kendaraan, status `is_ladies`, dan kontak pribadi tidak pernah dikirim ke props halaman publik.
- **Verifikasi Ladies:** Penanda internal saja (bukan pembatas divisi kompetitif). Diverifikasi melalui video call oleh admin perempuan dan formulir persetujuan bertanda tangan digital—dilarang merekam VC atau menyimpan dokumen identitas sensitif.
- **Anti-Data Palsu:** Dilarang mengisi data contoh fiktif untuk prestasi, sponsor, atau jadwal aktif. Jika data belum tersedia di database, tampilkan *empty state* yang rapi.
