# IMP-09 — Basis data | PARSIAL

Pest lokal `tests/Feature/Imp09DatabaseTest.php:6-29`: LULUS 1 tes, 11 asersi. APP_ENV=testing, DB_CONNECTION=sqlite, DB_DATABASE=:memory:, DB_URL kosong, APP_KEY sementara. `migrate` pada koneksi memori baru tanpa tabel migrasi; ledger cocok dengan 29 berkas, FK aktif, pemeriksaan FK kosong, versi awal dan indeks unik terpilih tersedia. Bukan uji data lama, penolakan setiap nilai ilegal, MySQL, atau pemulihan.

## Risiko dan tindakan

- P0: tidak ditemukan dalam cakupan lokal. Bukan izin rilis (`docs/audit/MASTER_IMPLEMENTATION_PLAN.md:16-20`).
- P1 — BLOKIR rilis sampai latihan pemulihan dan upgrade mesin target terbukti. `database/migrations/2026_12_30_000004_snapshot_scrim_timing.php:12-18` menambah kolom nullable tetapi juga mengisi 15/open_room jika waktu buka atau agenda tersedia. DDL yang berhasil sebelum UPDATE gagal dapat menyisakan kolom tanpa ledger. Pada salinan ukur waktu kunci, bandingkan jumlah dan nilai kedua kelompok sebelum/sesudah, uji tulis versi lama dan baca versi baru. Jika parsial, hentikan; rekonsiliasi skema dan ledger sebelum perbaikan maju, jangan ulang buta atau jalankan down.
- P2 — `database/migrations/2026_12_28_000007_create_scrim_media_table.php:13-14` memakai dua FK terpisah; DB tidak memastikan game milik pertandingan yang sama. `database/migrations/2026_12_30_000006_add_visibility_to_scrim_media.php:12-15` memberi default PRIVATE, bukan batas nilai atau syarat persetujuan. Periksa pasangan salah dan status tak sah pada salinan; uji penolakan lintas pertandingan pada aplikasi sebelum mempertimbangkan FK komposit dan CHECK sesuai aturan domain.
- P3 — `database/migrations/2026_12_30_000002_create_governance_versions.php:19-21` mengambil DEFAULTS aplikasi. Bekukan fixture versi 0 dan bandingkan hasil instalasi baru dengan data historis agar perubahan konstanta terdeteksi.

Sembilan migrasi terakhir secara statis menambah tabel atau kolom nullable/bernilai awal; bukan daftar pending host. Contoh: `database/migrations/2026_12_26_000001_add_builder_details_to_scrim_tables.php:16-37` (fixed/1, FK komposit kontak), `database/migrations/2026_12_28_080000_add_start_game_override_to_scrim_matches.php:11-12` (override), `database/migrations/2026_12_30_000005_finalize_scrim_results.php:11-14` (finalisasi). Unik per pertandingan: versi revisi `database/migrations/2026_12_26_000006_create_scrim_result_revisions.php:18`, pengguna RSVP `database/migrations/2026_12_29_000001_create_scrim_rsvps_table.php:17`. Uji pula efek RESTRICT pada penghapusan oleh kode lama dan CASCADE RSVP pada salinan.

## Daftar periksa pemulihan — belum dijalankan

Acuan `docs/01-phases/PRODUCTION_RELEASE_RUNBOOK.md:31-32`, `docs/01-phases/PRODUCTION_RELEASE_RUNBOOK.md:95`. Integritas arsip bukan bukti restore.

- [ ] Pemilik menyetujui target sekali pakai termasuk penghapusan, versi mesin/collation setara, batas RPO/RTO dan pasangan backup DB + storage privat. Pastikan identitas target terpisah, akses minimum, worker dan pengiriman eksternal mati.
- [ ] Verifikasi checksum dan waktu snapshot; operator berwenang memulihkan arsip terenkripsi dan storage ke lokasi privat terisolasi. Catat durasi dan umur data, tanpa nilai rahasia.
- [ ] Sebelum upgrade cocokkan tabel, jumlah baris, checksum, ledger, peran, snapshot aktor dan referensi avatar/media. Hentikan bila berbeda. Uji login, akses privat, larangan lintas peran serta audit hanya SELECT/INSERT dengan akun runtime.
- [ ] Cocokkan nama pending persis dengan inventaris disetujui; uji maju pada salinan, cek nol pending, FK, indeks, duplikasi serentak, backfill dan kompatibilitas kode lama. Uji pemulihan pasangan kode/aset lama tanpa menghapus skema. Selisih atau RPO/RTO terlewati berarti tidak lulus.
- [ ] Simpan bukti agregat, waktu, revisi dan keputusan; bersihkan salinan serta berkas sementara sesuai izin. Persetujuan produksi terpisah.
