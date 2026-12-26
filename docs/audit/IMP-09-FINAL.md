# IMP-09 — 26 Desember 2026 | NO-GO produksi

Kandidat lokal feat/astra-shell berdasarkan 5bd5a03865e64dc7f89b732d5a66edac53fda970 plus working tree. Bukan SHA rilis. Backup 145/145 file perubahan sebelum IMP-09: D:/LX-backups/IMP-09-start.zip, SHA-256 1c7fe31208e59a64776e6f0df97956948c473f94e96ddbca4cd86b463acff0d7. Bukan backup DB.

## Matriks konsolidasi

Seluruh 55 DEC dan 35 AUD teridentifikasi. Matriks awal sebelum integrasi: DEC 41 PASS/12 PARTIAL/2 FAIL, AUD 28 PASS/6 PARTIAL/1 FAIL. Koreksi di bawah menggantikan tiga FAIL lama, bukan bukti rilis. Konservatif: DEC 41 PASS/14 PARTIAL, AUD 28 PASS/7 PARTIAL. Nomor lain PASS dalam ruang lingkup lokal laporan masing-masing.

- DEC PARTIAL: 010,011,012,013,015,016,018,025,028,032,035,036,054,055.
- AUD PARTIAL: 004,005,006,007,010,016,035.
- DEC032: sesudah build baru, 98/98 kombinasi, drawer Logs, Escape, View As dan keluar lulus termasuk 360 px. Belum semua role dan rute turunan. tests/Browser/imp07_qa.py:83–116; resources/js/layouts/app/AppNexusLayout.svelte:80–84.
- DEC010, AUD004: app/Providers/AppServiceProvider.php:33–35 mengecualikan local/testing dari marker lama. tests/Feature/AssetSelectionTest.php:6–35 memeriksa URL Vite pada manifest sementara. Belum membuktikan HMR langsung atau artefak rilis baru; produksi tanpa marker belum dijamin memakai lx-build. Jangan aktifkan artefak lama.

## Verifikasi akhir lokal

Pest SQLite memori: 336 tes, 333 lulus, 3 dilewati, 3509 asersi. tests/Feature/DatabaseEngineTest.php:18,110,199 memerlukan MySQL terisolasi. Pint, git diff --check, Node 7 tes, Svelte 0 error/0 warning, Vite build 4220 modul dan Chromium 98/98 lulus. Tidak ada klaim CI, host, provider eksternal atau data produksi.

## Prioritas

- P0: tidak ditemukan pada cakupan lokal. P1: tahan rilis sampai upgrade dan restore MySQL, konkurensi roster, dan artefak rilis terisolasi dibuktikan. Risiko DDL parsial ketika backfill gagal: database/migrations/2026_12_30_000004_snapshot_scrim_timing.php:12–18. Jangan ulang migrasi buta.
- P2: verifikasi klasifikasi payload, lineup terpisah dari RSVP, agenda dan menu lintas role, metadata revisi dan tema. P3: perluasan interaksi filter media dan tampilan impor.
- Perbaikan tambahan: app/Http/Controllers/Admin/RosterImportController.php:69, app/Http/Middleware/HandleInertiaRequests.php:30–46, app/Http/Controllers/Public/HomeController.php:60 dan app/Http/Controllers/Public/RosterController.php:35.

## Bukti dan prosedur

[Keamanan](imp09/security.md) · [Database dan latihan restore](imp09/database.md) · [Roster](imp09/roster.md) · [Jadwal](imp09/scheduling.md) · [Hasil dan media](imp09/results.md) · [Publik](imp09/public.md) · [Visual sebelum build ulang](imp09/visual.md) · [Rilis sebelum integrasi dan checklist rollback](imp09/release.md).

Berikutnya: minta izin MySQL sekali pakai dengan versi dan collation target, data sintetis, tanpa kredensial produksi. Jalankan pengujian mesin, upgrade, kunci konkurensi dan pemulihan. Verifikasi paket rilis di salinan terisolasi sebelum keputusan ulang. Tidak ada izin push atau deployment.
