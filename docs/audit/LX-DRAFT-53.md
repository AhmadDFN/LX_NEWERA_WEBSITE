# LX Draft 5.3 | Catatan kerja 3 Januari 2027

Branch `feat/lx-draft-5`, lanjutan dari 89d3542. Owner menyetujui fase 5.3 tanpa merge, deploy, atau dependensi baru.

## Audit 5.2D

Dilihat di Chromium dengan WebGL perangkat lunak. Nilai auditor 6,5 dari target 9. Kartu, Radar, pesawat, dan cahaya sudah baik. Yang lemah: kaki menggeser saat lari, tekukan lutut saat mendarat tertutup percikan, adegan gelombang, layar kosong di akhir Roda, nama panjang yang terpotong, dan durasi 13–15 detik untuk film pertama.

## Subfase

| Fase | Isi | Status |
| --- | --- | --- |
| A | Roda tanpa layar kosong. Nama panjang dibungkus atau dipotong di tengah. Papan penutup di atas papan tim. Teks film berbahasa Indonesia tanpa nomor versi. Hasil undian tetap berlaku bila pengguna pindah langkah atau memuat ulang halaman. ESLint dan Prettier bersih. | Selesai |
| B | Kerangka baru dengan tulang kaki dan kulit yang menyatu di siku, lutut, dan pinggang. Telapak terkunci ke ramp lewat `gait.ts`. Pendaratan satu lutut, lalu berdiri dan menoleh. Percikan rendah dan melebar. | Selesai |
| C | Skuad keluar berpasangan, sampai 10 pemain berlari, lalu terbang dalam formasi. Kamera mundur mengikuti rasio layar. Gelombang lebih besar memakai sosok statis untuk sisanya. | Selesai |
| D | Warna fraksi di bahu dan helm, sisi luar palka, lampu palka kecil, warna baju lebih terang. | Selesai |
| E | Intro dan jeda dipendekkan, tes akhir, catatan ini. | Selesai |
| F | Operator LX baru: tubuh manusia berlisensi CC0, seragam dan perlengkapan asli LX, warna fraksi di lengan, helm, rompi, dan tas. Dua tingkat detail. Lihat [LX-OPERATOR](LX-OPERATOR.md). | Selesai |

Film pertama satu pemain: Radar 12,3 detik (sebelumnya 13), Roda 13,8 (14,8). Film berikutnya sekitar 0,8 detik lebih pendek.

## Berkas

- `gait.ts`: hitungan kaki dan langkah, tanpa Three.js. Diuji `tests/Frontend/draft-gait.test.mjs`.
- `pose.ts`: `run()` dan `kneel()` menggerakkan tulang. Hanya menampilkan, tidak memilih pemain.
- `descent.ts`: urutan pesawat, lari, terjun, mendarat. `EDGE` dan `floorAt` mengikuti ukuran ramp di `world.ts`. Ubah keduanya bersama.
- `scripts/lx-operator.mjs` menulis `vanguard.glb` dan `vanguard-far.glb`. Ukuran tulang harus sama dengan `LEG` di `gait.ts`.

## Bukti

ESLint, Prettier, dan tipe bersih. Tes frontend 38/38. `draft_film.py` lulus 5/5 dan `public_pages_qa.py` lulus di Chromium lokal dengan WebGL perangkat lunak. Dilihat pada 390, 640, 740, 960, dan 1000 px, juga 3D ringan dan gelombang 24 pemain.

Beban puncak per frame sesudah fase F: Radar 1 pemain 70 draw call, Roda 10 pemain 118, Kartu 24 pemain di layar 390 px 116. Segitiga paling banyak sekitar 58 ribu. FPS perangkat belum diukur.

Layar gelap yang muncul sekali pada film 10 pemain berasal dari `DropStage`: saat perangkat lambat melaporkan dua perubahan posisi sekaligus, yang dipakai justru laporan lama, sehingga film tidak digambar. Sekarang laporan terakhir yang dipakai. Diuji dengan laporan ganda buatan: gelap sebelum perbaikan, normal sesudahnya.

## Masih terbuka

1. Uji di HP Android dan iPhone: kelancaran, suara, rotasi, panas.
2. `public/lx-build` belum dibangun ulang. Lakukan sesudah commit source, sebelum PR ke staging: build rilis, `hostinger-assets.mjs stamp` dan `verify`, lalu commit terpisah.
3. `tests/Frontend` tidak dijalankan oleh workflow CI mana pun. Jalankan `node --test tests/Frontend/*.test.mjs` sendiri.
4. Kandidat menuju 9/10 sesudah umpan balik owner: sosok statis pada gelombang besar, dan variasi gerak mendarat.
5. Merge, deploy, dan rilis menunggu persetujuan owner. Rollback manual di `deploy-production.yml` membuat ID transaksi baru, sedangkan `remote_deploy.sh` mencari cadangan dengan ID lama. Perbaiki sebelum rilis.

## Aturan hasil undian

`DraftSession.lock()` menyimpan hasil ke browser sebelum film dimulai. `ArenaStep` mendudukkan pemain itu ketika film selesai, dilewati, atau ditinggalkan. Algoritma pengacakan di `draft.ts` tidak berubah.
