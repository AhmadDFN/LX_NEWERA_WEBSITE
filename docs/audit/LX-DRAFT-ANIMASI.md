# LX Draft — audit film pada staging `00bbf0c`

Audit lokal Chromium, lebar 390 dan 1366 px, WebGL perangkat lunak, dengan nama contoh. Waktu diperlambat untuk menangkap fase. Temuan ini menyangkut komposisi. Performa perangkat dan sinkronisasi audio masih perlu diuji langsung. Tabel mencatat usulan awal sebelum tahap 4.1B.

| Prioritas | Yang terlihat                                                                                                                                                | Percobaan yang disarankan                                                                                                               |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------- |
| 1         | Di pintu pesawat pada 390 px, awal nama keluar layar. Saat mendarat pada 1366 px, nama tim terpotong di kiri. Dalam gelombang besar beberapa nama bertumpuk. | Ukur batas teks setelah proyeksi ke layar. Sisakan 16 px di tepi, ruang kontrol dan takarir. Jika padat, kelompokkan label menurut tim. |
| 1         | Kilatan serentak menutupi satu baris nama di Kartu. Roda punya satu pusat perhatian yang jelas.                                                              | Pertahankan Roda. Uji sorot bergiliran di tepi kartu dan beri waktu membaca setelah efek reda.                                          |
| 2         | Badan pesawat menyatu dengan langit. Pintu terbuka tampak seperti bidang kuning datar.                                                                       | Di `world.ts`, variasikan kekasaran panel, beri rusuk kabin dan cahaya dari dalam. Coba bayangan kontak di bawah kapsul.                |
| 3         | Pergantian kamera di `film.ts#cut` meredupkan seluruh kanvas selama 140 ms lalu menerangkannya selama 200 ms.                                                | Coba selaraskan sorot Radar dengan lampu pintu melalui satu timeline GSAP. Pertahankan arah gerak, suara, dan durasi.                   |

Pertahankan Three.js dan GSAP. Uji satu jalur Radar sampai mendarat sebelum mengubah semua mode. Gunakan undian yang sama untuk membandingkan versi. Targetkan nama dan tim terbaca selama 0,6–0,9 detik tanpa tertutup partikel. Bandingkan 1 dan 10 pemain dengan nama sampai 40 karakter. Ukur waktu per frame pada perangkat fisik sebelum mengaktifkan efek tambahan.

## Tahap 4.1B — perubahan lokal pada film pemain

- Radar, Kartu, dan Roda memakai lapisan teks yang sama saat satu pemain terjun dan saat 1–10 pemain mendarat. Teks tunggal membungkus dengan ruang tepi minimal 16 px. Dalam daftar, nama yang terlalu panjang berakhir dengan elipsis. Untuk lebih dari 10 pemain, label tetap di papan dan membesar hingga ukuran akhir tanpa melewatinya.
- Percikan Kartu bergantian dari kiri dan kanan, di belakang permukaan kartu. Jumlahnya turun dari 180 menjadi 96 pada 3D penuh dan dari 50 menjadi 28 pada 3D ringan.
- Pada lebar arena di bawah 640 px, rasio piksel maksimum 3D penuh turun dari 2 menjadi 1,5. Pada perangkat dengan rasio minimal 2, jumlah piksel kanvas berkurang sekitar 44% pada ukuran CSS yang sama. Angka ini hanya perhitungan luas kanvas. Performa GPU perlu diukur di perangkat.
- Saat menunggu, 3D penuh menggambar paling banyak 15 kali per detik kecuali saat isi atau ukuran papan berubah. Mode ringan tetap menggambar hanya saat perlu. Batas ini tidak berlaku saat film diputar. Preferensi pengurangan gerak tetap melewati film.
- Setelah film selesai atau dilewati, pemutar melepaskan objek sementara dan menyimpan label terakhir di papan. Tekstur kartu yang diganti dilepas saat kartu berbalik. Tekstur awan yang juga dipakai bayangan dipertahankan sampai arena ditutup.

Periksa satu dan sepuluh pemain dengan nama 40 karakter pada 360, 390, 768, dan 1366 px. Coba juga lebih dari sepuluh tim untuk menilai keterbacaan label papan. Pada mode cepat, periksa waktu membaca secara terpisah. Ulangi pemutaran, lewati film di tengah, lalu tutup dan buka kembali arena untuk memeriksa penggunaan memori. Pengujian perangkat fisik masih terbuka.

## Referensi kode

- [Three.js Materials Car](https://github.com/mrdoob/three.js/blob/r180/examples/webgl_materials_car.html) untuk refleksi lingkungan dan bayangan kontak.
- [Three.js Selective Bloom](https://github.com/mrdoob/three.js/blob/dev/examples/webgl_postprocessing_unreal_bloom_selective.html) untuk membatasi pijar pada lampu di perangkat kuat.
- [GSAP Timeline](https://github.com/greensock/GSAP/blob/master/src/gsap-core.js) untuk menyelaraskan kamera, cahaya dan teks dengan penanda waktu.

## Uji di ponsel setelah ada persetujuan memperbarui UJI

- [ ] Impor CSV dengan nama duplikat, baris salah dan tipe Pro. Cek pratinjau, batal, lalu ulangi dan tambahkan.
- [ ] Putar satu dan satu gelombang dalam 3D penuh serta ringan. Coba lewati dan mode pengurangan gerak.
- [ ] Periksa suara, layar penuh, rotasi layar dan kembali ke halaman.
- [ ] Pilih leader, sembunyikan Pro, unduh CSV dan PNG. Periksa nama panjang, cadangan, dan gambar setelah dibagikan.

## Pengukuran Map Draw 4.1

Chromium headless, tinggi 800 CSS px, kompositor bawaan, WebGL perangkat lunak, satu pemutaran BO2 per mode. Pengukuran menghitung callback requestAnimationFrame selama dialog terbuka, termasuk pengambilan dua gambar.

| Lebar | Mode | Callback/detik | Durasi terukur |
| --- | --- | ---: | ---: |
| 360 | Tanpa 3D | 59 | 10,23 dtk |
| 390 | 3D ringan | 59 | 10,10 dtk |
| 1366 | 3D penuh | 33 | 10,23 dtk |

Angka ini mengukur jadwal frame browser. Render WebGL ringan dibatasi 30 kali per detik dan melewatkan frame ketika GPU masih sibuk. Kompositor yang dipaksa memakai SwiftShader mengalami timeout screenshot pada pengujian terpisah, termasuk pada mode tanpa 3D. Perlu uji Android kelas menengah dan iPhone untuk menilai FPS nyata, suara dan panas perangkat. Kontur dan globe dibuat prosedural dan bersifat ilustratif.
