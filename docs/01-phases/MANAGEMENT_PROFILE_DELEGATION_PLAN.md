# Phase 1B.4 — Delegasi pengelolaan profil pengurus

Status: implemented dan merged PR #12 pada fe075ee; CI kandidat dan main 6/6 lulus. Screenshot owner 23:23 WIB mengonfirmasi halaman /management/staff tersedia dalam View As Management. Uji penyimpanan edit, login management nyata, penolakan URL khusus owner dan audit pada host masih perlu dilakukan. Domain rules telah diselaraskan dengan implementasi. Ini bukan persetujuan rilis produksi.

## Batas kewenangan yang disetujui

- Management dapat mengedit profil organisasi pengurus existing (termasuk profil resmi tanpa akun): IGN, title, staff_division, pathway (staff_display_order hanya dibaca; perubahan khusus Superadmin sejak 2026-12-08), penempatan game dan avatar menggunakan layanan privat. Validasi kapasitas, UID dan aturan pathway tetap berlaku. Jangan mengizinkan pengubahan atribut identitas sumber resmi, pengaitan user atau flag leader secara terselubung.
- Izin publikasi dapat dicatat berdasarkan persetujuan pemilik profil yang benar-benar diperoleh; simpan audit, jangan menganggap role sebagai consent. Perubahan IGN/foto perlu memastikan persetujuan mencakup konten baru. Penarikan consent harus segera berlaku.
- Profil khusus owner iRzell tetap hanya dapat diubah owner, termasuk bila profil belum terhubung; periksa reserved key/linked role pada server.
- Management tidak boleh membuat, menghapus, menonaktifkan, mempromosikan, mengubah username/email autentikasi atau mereset password akun management lain; tidak boleh mengubah role superadmin, status profil pengurus yang tersinkron ke status akun, official_staff_key atau user_id. Perubahan status pengurus tetap owner-only. Akses pengaturan password akun sendiri tetap tersedia.
- Data internal sensitif tidak perlu diproyeksikan pada editor pengurus terdelegasi. Jangan membuka seluruh Accounts superadmin atau route existing yang dapat menyinkronkan status ke akun.
- Seluruh mutasi diotorisasi berdasarkan role efektif dan role asli, termasuk View As, dicatat dengan aktor asli dan hanya field yang diizinkan. Superadmin tetap dapat mengakses semua operasi ini.

## Rencana implementasi

1. Audit StaffController, RosterData, PlayerProfile::save, EnsureRole, RolePreview, AccountController dan avatar service. Buat policy/endpoint pengelolaan konten pengurus tersendiri pada /management/staff dengan proyeksi terbatas dan allowlist field. Jangan hanya memperluas middleware route superadmin. Verifikasi target role/reserved owner di bawah lock; jangan membuat akun atau profil baru melalui editor.
2. Tambah halaman/menu Pengurus di Management Dashboard sesuai desain LX. Gunakan form khusus yang tidak mengirim status, user_id, role, atau kredensial. Gunakan transaksi, validasi metadata, consent dan avatar, serta audit before/after; bersihkan file baru bila mutasi gagal.
3. Tambah tes management dapat mengubah profil terkait dan tanpa akun; user/guest ditolak; owner profile ditolak; direct request dengan field terlarang ditolak tanpa efek; status akun tidak berubah; consent/withdrawal dan audit berfungsi; konflik penempatan/UID ditolak; role preview tidak memperluas akses.
4. Perbarui DOMAIN_RULES dan handoff setelah implementasi. Build public/lx-build yang cocok dengan source menggunakan pipeline PR #10. CI PHP 8.3/8.4/8.5, MySQL, quality, hostinger-assets dan dependency audit sesuai kebutuhan. Review sebelum merge; uji role management nyata di development host dengan persetujuan owner.
5. Tidak ada perubahan database host, password, APP_KEY atau rilis produksi dari dokumen ini. Phase 2 tetap terkunci.

Batas disetujui: perubahan profil owner dan perubahan status keanggotaan pengurus tetap eksklusif superadmin. UID dan detail privat tidak disertakan dalam editor terdelegasi. Jangan memperluas hak akses di luar cakupan ini.
