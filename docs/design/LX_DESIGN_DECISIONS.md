# LX NEXUS — cara menggunakan referensi

[Handoff](LX_NEXUS_DESIGN_HANDOFF.md) dan [preview](lx-nexus-preview.html) adalah referensi visual asli, bukan aturan operasional. Preview memakai CDN eksternal. Jika berbeda, ikuti [keputusan pemilik](../audit/DECISION_REGISTER.md) dan [selisih per modul](../audit/FEATURE_COVERAGE.md).

Gunakan Astra-Core (#020612, #D4AF37, #22D3EE), Instrument Sans dan JetBrains Mono, tabular numbers, tema terang/gelap, reduced motion. Pertahankan Unified Workspace dengan XMB rail, drawer mobile, banner amber preview baca-saja, data nyata dan empty state. Mobile: Lobby, Scrim, Jadwal, Roster, Menu.

Operations: Lobby, Management, Calendar, Scrim, Battle Records. People: Roster (Management, Warfare, Detonation, Operation, Casual, All Members), Accounts, Import, Pengurus. Public Content: Website, Recruitment, Alliance. Governance: Logs dan System khusus Superadmin (aturan, histori, rilis, komunikasi). Personal: profil, keamanan, tampilan, website. Filter setiap tujuan berdasarkan izin.

## Tahap 2 (26 Desember 2026): tampilan mengikuti referensi

Pemilik memilih [preview](lx-nexus-preview.html) sebagai arah visual dan menyetujui [mockup tahap 2](lx-nexus-stage2-mockup/index.html). Arah "unslop" dari tahap 1 tidak dipakai lagi. Menu tetap delapan modul milik aplikasi.

- Kisi latar, sudut HUD pada kartu, label mono huruf besar, dan nomor modul `01`–`08` berlaku di seluruh workspace. Warna dan bentuknya ada di kelas `.nx-*` dalam `resources/css/app.css`; jangan membuat gaya kartu atau tombol baru per halaman.
- Emas untuk membuat scrim, cyan untuk satu tindakan utama per layar, merah untuk menutup atau membatalkan. Tombol IN berwarna cyan selama RSVP belum dijawab dan hijau setelah dipilih.
- Scrim Center punya empat daftar: Mendatang & RSVP, Belum Dijadwalkan, Perlu Hasil, Semua Match. Setiap match yang belum selesai ada tepat di satu dari tiga daftar pertama. Angka "Perlu ditindak" di Lobby memakai hitungan yang sama.
- Setiap match punya satu halaman dengan langkah Kesepakatan, Jadwal, Hasil, dan Media. Alamat lama dialihkan ke sana.
- Negosiasi yang gagal ditutup dengan alasan dan berstatus `DECLINED`. Match terjadwal berstatus `PENDING` dikonfirmasi pengurus sebelum terlihat anggota.
- Filter divisi dan hasil di Battle Records hanya menyaring daftar; kartu win rate tetap menghitung semua hasil final.
