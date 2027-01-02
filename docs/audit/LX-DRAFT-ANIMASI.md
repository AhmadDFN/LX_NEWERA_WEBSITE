# LX Draft — audit film pada staging `00bbf0c`

Audit lokal Chromium, lebar 390 dan 1366 px, WebGL perangkat lunak, dengan nama contoh. Waktu diperlambat untuk menangkap fase. Temuan ini menyangkut komposisi. Performa perangkat dan sinkronisasi audio masih perlu diuji langsung. Semua usulan menunggu persetujuan.

| Prioritas | Yang terlihat | Percobaan yang disarankan |
| --- | --- | --- |
| 1 | Di pintu pesawat pada 390 px, awal nama keluar layar. Saat mendarat pada 1366 px, nama tim terpotong di kiri. Dalam gelombang besar beberapa nama bertumpuk. | Ukur batas teks setelah proyeksi ke layar. Sisakan 16 px di tepi, ruang kontrol dan takarir. Jika padat, kelompokkan label menurut tim. |
| 1 | Kilatan serentak menutupi satu baris nama di Kartu. Roda punya satu pusat perhatian yang jelas. | Pertahankan Roda. Uji sorot bergiliran di tepi kartu dan beri waktu membaca setelah efek reda. |
| 2 | Badan pesawat menyatu dengan langit. Pintu terbuka tampak seperti bidang kuning datar. | Di `world.ts`, variasikan kekasaran panel, beri rusuk kabin dan cahaya dari dalam. Coba bayangan kontak di bawah kapsul. |
| 3 | Pergantian kamera di `film.ts#cut` meredupkan seluruh kanvas selama 140 ms lalu menerangkannya selama 200 ms. | Coba selaraskan sorot Radar dengan lampu pintu melalui satu timeline GSAP. Pertahankan arah gerak, suara, dan durasi. |

Pertahankan Three.js dan GSAP. Uji satu jalur Radar sampai mendarat sebelum mengubah semua mode. Gunakan undian yang sama untuk membandingkan versi. Targetkan nama dan tim terbaca selama 0,6–0,9 detik tanpa tertutup partikel. Bandingkan 1 dan 10 pemain dengan nama sampai 40 karakter. Ukur waktu per frame pada perangkat fisik sebelum mengaktifkan efek tambahan.

## Referensi kode

- [Three.js Materials Car](https://github.com/mrdoob/three.js/blob/r180/examples/webgl_materials_car.html) untuk refleksi lingkungan dan bayangan kontak.
- [Three.js Selective Bloom](https://github.com/mrdoob/three.js/blob/dev/examples/webgl_postprocessing_unreal_bloom_selective.html) untuk membatasi pijar pada lampu di perangkat kuat.
- [GSAP Timeline](https://github.com/greensock/GSAP/blob/master/src/gsap-core.js) untuk menyelaraskan kamera, cahaya dan teks dengan penanda waktu.

## Uji di ponsel setelah ada persetujuan memperbarui UJI

- [ ] Impor CSV dengan nama duplikat, baris salah dan tipe Pro. Cek pratinjau, batal, lalu ulangi dan tambahkan.
- [ ] Putar satu dan satu gelombang dalam 3D penuh serta ringan. Coba lewati dan mode pengurangan gerak.
- [ ] Periksa suara, layar penuh, rotasi layar dan kembali ke halaman.
- [ ] Pilih leader, sembunyikan Pro, unduh CSV dan PNG. Periksa nama panjang, cadangan, dan gambar setelah dibagikan.
