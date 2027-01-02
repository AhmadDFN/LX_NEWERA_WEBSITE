# LX Draft 5.3 | Catatan kerja 3 Januari 2027

Branch `feat/lx-draft-5`, lanjutan dari 89d3542. Owner menyetujui fase 5.3 tanpa merge, deploy, atau dependensi baru.

## Audit 5.2D

Dilihat di Chromium dengan WebGL perangkat lunak. Nilai auditor 6,5 dari target 9. Kartu, Radar, pesawat, dan cahaya sudah baik. Yang lemah: kaki menggeser saat lari, tekukan lutut saat mendarat tertutup percikan, adegan gelombang, layar kosong di akhir Roda, nama panjang yang terpotong, dan durasi 13–15 detik untuk film pertama.

## Subfase

| Fase | Isi | Status |
| --- | --- | --- |
| A | Roda tanpa layar kosong. Nama panjang dibungkus atau dipotong di tengah. Papan penutup di atas papan tim. Teks film berbahasa Indonesia tanpa nomor versi. Hasil undian tetap berlaku bila pengguna pindah langkah atau memuat ulang halaman. ESLint dan Prettier bersih. | Selesai |
| B | Gerak lari, terjun, mendarat, dan diam | Berikutnya |
| C | Adegan banyak pemain | Terbuka |
| D | Detail karakter, warna fraksi, palka | Terbuka |
| E | Durasi, tes akhir | Terbuka |

## Aturan hasil undian

`DraftSession.lock()` menyimpan hasil ke browser sebelum film dimulai. `ArenaStep` mendudukkan pemain itu ketika film selesai, dilewati, atau ditinggalkan. Algoritma pengacakan di `draft.ts` tidak berubah.
