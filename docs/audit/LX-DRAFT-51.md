# LX Draft 5.1 | Catatan uji lokal

Branch `feat/lx-draft-5`, basis staging 89c5514. Checkpoint 5.0 f7377b4.

| Fase | Commit | Perubahan |
| --- | --- | --- |
| A | e550936 | Rig Vanguard, generator scripts/lx-operator.mjs |
| B | b22d75a | Kabin dan gerak keluar palka |
| C | 20e85cb | Kamera mengikuti penerjun, intro sekali |
| D | 9ab0eb3 | Langit dan pencahayaan penerbangan |
| E | 45c7f0d | Radar, Kartu, Roda |
| F | 2ecc2d0 | Pendaratan dan penutup skuad |
| G | 7fcf0ee | Batas piksel GPU, pemuatan GLTF, uji rig |

## Bukti di 7fcf0ee

Build dan pemeriksaan tipe lulus. Tes frontend 36/36. tests/Browser/draft_film.py selesai dengan exit 0.
Chrome lokal /draft, 40 contoh, Seimbang, 3D penuh. Putar satu pemain dengan tiap mode. Tidak ada error atau peringatan di konsol saat dicek. Data contoh dibersihkan.

## Tindak lanjut untuk target 9/10

1. Periksa kontak kaki di ramp dan transisi ke terjun. Pose masih kaku. Tambahkan tekukan lutut dan perpindahan berat badan.
2. Tingkatkan kontras nama Radar di atas peta. Cek nama panjang dan posisi label terbawah terhadap teks status.
3. Uji FPS di HP fisik dan sinkronisasi suara. Keduanya belum diverifikasi. Ulangi uji WebGL setelah perubahan.
