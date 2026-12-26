# IMP-09 — Audit rilis lokal

**Tahan rilis (P1).** Status menilai kondisi lokal, bukan hasil CI atau produksi. Prioritas pada kolom terakhir menunjukkan sisa pekerjaan; tidak ditemukan P0 dalam cakupan ini. Tanpa fetch, instalasi, build, suite, akses host atau perubahan Git.

| ID | Status | Bukti lokal | Sisa dan perbaikan |
|---|---|---|---|
| LX-DEC-009 | PASS | docs/audit/BASELINE.md:3; `git rev-parse HEAD origin/main main` menunjukkan HEAD dan origin/main lokal `5bd5a03`, main `5588dcf`. `git diff --name-only HEAD -- resources/js` mencatat 33 berkas berubah. | P3 Catat perubahan baru secara terpisah; arsip awal bukan salinan kandidat akhir. |
| LX-DEC-010 | FAIL | vite.config.ts:21-22 memisahkan keluaran, tetapi app/Providers/AppServiceProvider.php:33-34 memilih lx-build jika marker ada dan HMR lokal mati. | P1 Pilih mode eksplisit di Laravel dan Vite: lokal memakai build kecuali uji rilis, produksi hanya lx-build. Tolak manifest hilang dan hot file pada mode rilis. |
| LX-DEC-011 | PARTIAL | routes/web.php:79-81,116-123 membatasi System ke Superadmin. app/Http/Controllers/Admin/SystemController.php:37-50 menyaring SHA 40 hex; config/app.php:1 dan seterusnya tidak mendefinisikan revision maupun deployment_revision. .github/workflows/deploy-production.yml:139-141 menulis RELEASE_INFO. | P2 Hubungkan SHA sumber dan aktivasi ke metadata privat tervalidasi; tampilkan mode dan status tidak tersedia bila kosong. Uji akses negatif dan isi props. Marker publik bukan bukti akses admin. |
| LX-DEC-012 | PARTIAL | docs/design/lx-nexus/references/README.md:1-3 mengindeks REF; docs/design/LX_NEXUS_DESIGN_HANDOFF.md:1-3 ada secara lokal. | P2 Satukan indeks dan tiga berkas belum terlacak sebelum serah terima. |
| LX-DEC-014 | PASS | docs/audit/DECISION_REGISTER.md:3,18 menetapkan acuan bisnis, bukan izin rilis. | P3 Pertahankan status operasional hanya di Project Control. |
| LX-AUD-004 | FAIL | public/build/manifest.json:251-252 (77 entri, app-C915HUup.js) berbeda dari public/lx-build/manifest.json:193-194 (61 entri, app-CQW2vUsj.js). Kedua hot file tidak ada. app/Providers/AppServiceProvider.php:33-34 memilih yang kedua. | P1 Uji URL skrip aktual pada HMR, build biasa, dan rilis. Jangan menjalankan build rilis di pohon kerja aktif. |
| LX-AUD-005 | PARTIAL | docs/audit/BASELINE.md:3; `git rev-list --count main..origin/main` = 117. | P2 Tetap gunakan SHA terpatok; rekonsiliasi main terpisah setelah izin, tanpa reset. |
| LX-AUD-006 | PARTIAL | README.md:61 mencatat ed50ca8 historis; public/lx-build/release.json:2-6 menunjukkan 43db112, bukan SHA aktivasi. | P2 Beri label waktu dan konteks; cocokkan marker yang disajikan, RELEASE_INFO dan target aktif setelah izin. Jangan sunting marker manual. |
| LX-AUD-007 | PARTIAL | docs/design/LX_NEXUS_DESIGN_HANDOFF.md:1-3; `git ls-files docs/design` = 44, tiga tambahan belum terlacak. | P2 Tinjau dan sertakan LX_DESIGN_DECISIONS.md, LX_NEXUS_DESIGN_HANDOFF.md dan lx-nexus-preview.html di docs/design setelah persetujuan. |
| LX-AUD-035 | PARTIAL | docs/LX_PROJECT_STATE.md:11-13 menyebut hasil masih terbuka; app/Services/ScrimResults.php:29,40,71 sudah menyediakan riwayat, finalisasi dan simpan. | P2 Pisahkan implementasi lokal, pengujian, integrasi dan aktivasi pada register kanonis setelah bukti tersedia. |

## Risiko build dan CI

`node scripts/hostinger-assets.mjs verify` lulus untuk `43db1120c0ee0ee5924d8378dc435c65d4ec6784`: entri, dependensi, font, leluhur, checksum sumber dan berkas (scripts/hostinger-assets.mjs:45-88). Verifikator membaca `git ls-tree HEAD`, bukan perubahan lokal, serta mengecualikan public/lx-build (baris 15-22). Jadi hasil ini tidak membuktikan kandidat dapat dibangun. Perubahan sumber dalam cakupan setelah commit memerlukan artefak baru.

.github/workflows/tests.yml:68-120 memeriksa aset terlacak, membangun ulang dengan LX_RELEASE_BUILD=1, memberi marker, memverifikasi, mengunggah artefak lalu membandingkan keluaran selain release.json. Unggahan bukan tanda job lulus. .github/workflows/deploy-production.yml:111-145 memeriksa leluhur main, mencari tests.yml sukses untuk SHA input, menjalankan verify_release.sh dan mengemas sumber serta aset. Leluhur belum tentu tip main. Belum ada bukti eksekusi CI kandidat akhir dalam audit ini.

## Daftar periksa peluncuran dan pemulihan (belum dijalankan)

- [ ] Selesaikan P1. Pin SHA akhir; jalankan lint, tipe, suite, build terisolasi, regresi browser sesuai docs/audit/MASTER_IMPLEMENTATION_PLAN.md:16-18 serta uji MySQL dan upgrade (.github/workflows/tests.yml:163-165).
- [ ] Cocokkan source-commit.txt, SHA256SUMS, revision, sourceChecksum dan seluruh berkas artefak Linux dengan run sumber. Pisahkan pembaruan aset, ulangi verifikasi leluhur dan semua pemeriksaan pada SHA akhir. Tolak pemeriksaan hilang atau tertunda.
- [ ] Minta izin terpisah untuk host, simulasi, deploy dan daftar migrasi tepat. Tanpa izin migrasi, inventaris kosong dan migrasi mati. Pastikan cadangan DB dan penyimpanan privat dapat dipulihkan di lingkungan terisolasi; catat SHA sebelumnya, target, ID transaksi dan checksum snapshot.
- [ ] Setelah simulasi lulus, gunakan SHA serta inventaris identik. Catat ID run, verifikasi aktivasi, marker publik, chunk yang dimuat, status migrasi, halaman publik, login dan pembatasan peran. Hentikan bila tidak cocok.
- [ ] Bila aktivasi atau smoke gagal, cek hasil rollback (.github/workflows/deploy-production.yml:335) dan keadaan aktif sebelum mencoba lagi. Dengan izin, pulihkan target aplikasi dan aset pasangan dari snapshot terverifikasi. Jangan membalik migrasi otomatis; bila skema tidak kompatibel, hentikan dan eskalasi pemulihan data terpisah. Ulangi smoke dan cocokkan SHA lama sebelum menutup insiden.
