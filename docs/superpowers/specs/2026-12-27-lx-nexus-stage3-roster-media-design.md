# LX Nexus Tahap 3: Roster dan Media — Design

Status: tampilan dan alur mockup disetujui owner 27 Desember 2026 ("Setuju"), dengan Media sebagai tab di dalam Battle Records. Bagian "Penyesuaian setelah memeriksa kode" menunggu persetujuan bersama rencana kerja. Belum ada kode.

## Intent

Pengurus mengelola pemain dan tim tanpa bolak-balik antar tab yang berisi orang yang sama. Pengurus dan anggota menemukan scoreboard dan VOD dari semua match di satu tempat, dan pengurus tahu media mana yang menunggu persetujuan. Tampilan mengikuti `docs/design/lx-nexus-preview.html`; alur, hak akses, dan data mengikuti web app.

Acuan tampilan: `docs/design/lx-nexus-stage3-mockup/index.html`.

## Goals

- Pemain, Tim, dan Penempatan menjadi Direktori dan Susunan Tim. Setiap pemain punya satu panel dengan satu tombol simpan.
- Pencarian dan filter pemain mencakup seluruh roster.
- Galeri media lintas match dengan pratinjau dan daftar "Perlu ditinjau".
- Formulir unggah hanya ada di halaman match.
- Delapan modul, alamat menu, dan hak akses tidak berubah.

## Non-goals

- Halaman `/roster` untuk pengunjung, isi halaman Impor (tahap 4), dan pengelolaan profil pengurus (modul 06).
- MVP, catatan VOD per menit, lineup per match, persetujuan media massal.
- Migrasi, dependency baru, Discord, pengiriman otomatis.

## Anti-goals

- Data internal (UID, domisili, class, jalur, kendaraan, Ladies, kontak) sampai ke props anggota.
- Media privat terlihat anggota lewat galeri, pratinjau, atau hitungan.
- Penempatan divisi lain hilang karena mengisi satu slot.

## Approaches

- **Media di dalam Battle Records (dipilih owner).** Hasil match langsung ke medianya; menu tetap delapan modul.
- **Media sebagai modul sendiri.** Persis referensi, tetapi nomor modul 05–08 bergeser.
- **Media tetap per match.** Paling kecil, tetapi tidak ada daftar peninjauan dan anggota harus membuka match satu per satu.

## Roster & Tim (modul 05, admin)

Tab: Direktori, Susunan Tim, Impor Excel. Tab "Profil publik" dihapus; View As User menampilkan yang dilihat anggota. Bilah divisi global tidak tampil di Roster karena kategori sudah mencakup divisi.

### Direktori — `/management/roster`

- Tiga kartu kapasitas divisi: jumlah penempatan terhadap total kuota semua tim di divisi itu. Klik membuka Susunan Tim divisi tersebut.
- Kategori dengan jumlah: Semua, Management, Warfare, Detonation, Operation, Casual, Belum ditempatkan.
- "Belum ditempatkan" memakai definisi angka tugas Lobby: anggota roster aktif, jalur bukan casual, tanpa penempatan.
- Cari IGN dan filter Jalur, Status, dan Publikasi dijalankan server. 24 kartu per halaman.
- Kartu: foto atau inisial, IGN, jalur, status, tiap penempatan (divisi, tim, slot, skuad), UID, domisili, class utama, dan status publikasi.
- Kartu pengurus hanya memuat IGN, jabatan, jalur, status, dan penempatan, lalu mengarah ke modul 06.

### Panel pemain

- Empat bagian: Penempatan, Identitas, Publikasi, Akun. Semua isian yang ada sekarang tetap ada.
- Data diambil saat panel dibuka, bukan dari daftar.
- Pindah bagian tidak menghapus isian. Kesalahan membuka bagian yang memuat isian bermasalah.
- Menutup panel dengan isian yang belum disimpan meminta konfirmasi.
- "Tambah Pemain" memakai panel yang sama, dibuka pada Identitas.
- Hapus pemain ada di Akun, dengan penjelasan bahwa akun login ikut terhapus dan saran memakai status Nonaktif.

### Susunan Tim — `/management/roster?tab=teams&team=ID`

- Satu tim ditampilkan setiap kali, dengan pilihan semua tim di atasnya.
- Starter dan cadangan terhadap kuota. Warfare dikelompokkan per kode skuad; tanpa kode tampil sebagai "Tanpa kode".
- Kuota terlampaui tampil sebagai "Over Capacity", pemain dipertahankan, dan slot kosong tidak ditawarkan (LX-DEC-008).
- Slot kosong membuka daftar pemain aktif yang belum punya tim di divisi itu. Yang belum punya tim sama sekali tampil lebih dulu, jalur casual terakhir.
- Mengisi slot mempertahankan penempatan pemain di divisi lain.
- Klik pemain membuka panelnya untuk memindah atau mengosongkan. Pengurus mengarah ke modul 06.
- Buat, ubah nama, dan hapus tim memakai aturan sekarang.
- Teks tetap: "Kapasitas roster, bukan kehadiran match." (LX-DEC-036)

## Roster anggota — `/roster` setelah login

Tampilan Direktori yang sama dengan data publik yang sama seperti sekarang: IGN, foto, divisi, dan jabatan hanya pada Management. Kapasitas menghitung profil publik saja. Penanda "Privacy Guard aktif" tampil. Tidak ada panel, tim per pemain, atau kategori Belum ditempatkan.

## Media & VOD — `/battle-records/media` (modul 04)

- Battle Records punya dua tab: Hasil, Media & VOD. Admin melihat jumlah media privat pada tab itu.
- Filter: divisi (bilah global), jenis (Scoreboard, VOD Review, Bukti), dan match. Admin juga: Aktif (bawaan, tanpa arsip), Perlu ditinjau (PRIVATE), Terlihat anggota, Arsip. 24 per halaman, terbaru dulu.
- Anggota hanya mendapat media MEMBER_VISIBLE dengan waktu persetujuan, pada match yang boleh mereka lihat. Syaratnya sama dengan daftar media per match.
- Kartu: pratinjau, jenis, divisi, lawan, tanggal, bagian (Seluruh match atau Game N), dan hasil bila sudah final. Admin juga melihat status akses dan tombolnya.
- Persetujuan tetap satu per satu dengan konfirmasi (LX-DEC-020).
- Panel media: gambar besar, rincian, unduh atau buka VOD, dan media lain dari match itu.
- "Lihat N media" pada tab Hasil membuka galeri tersaring ke match itu.
- "+ Tambah Media" meminta pilih match, lalu membuka `/management/scrims/ID?step=media`.

### Langkah Media di halaman match

- Pilihan jenis, area tarik gambar atau ketuk, tautan VOD, dan tombol Seluruh match atau Game N sebagai pengganti ID game. Tombol Game hanya untuk game yang tercatat.
- Daftar media match dengan pratinjau, status, dan tombol akses.
- Server menolak unggahan untuk match CANCELLED atau DECLINED. Media lama tetap bisa dilihat dan diatur aksesnya.

## Penyesuaian setelah memeriksa kode

1. **Filter Jalur, Status, dan Publikasi dipertahankan.** Mockup tidak menampilkannya. Tanpa filter ini pengurus kehilangan cara mencari pemain nonaktif, trial, atau privat. Letaknya di "Filter lain" di bawah kategori.
2. **Halaman memakai Sebelumnya dan Berikutnya**, sama seperti Battle Records, bukan "Muat berikutnya".
3. **Pemain casual tetap bisa dipilih untuk slot**, di urutan terakhir. Aturan sekarang mengizinkannya.
4. **Pratinjau memakai gambar kecil terpisah.** Gambar asli bisa mencapai 8 MB. Server membuat salinan maksimal 960px saat pertama dibuka dan menyimpannya di penyimpanan privat yang sama. Akses diperiksa pada setiap permintaan.
5. **Pratinjau tidak dicatat di audit; unduhan tetap dicatat.** Kalau pratinjau dicatat, satu kunjungan galeri menambah hingga 24 baris log.
6. **Foto pemain privat tampil sebagai inisial** di Direktori, karena alamat foto yang ada hanya melayani profil publik.

## Alamat lama

| Alamat | Tujuan |
|---|---|
| `/management/roster?tab=placement`, `/management/players?tab=placement` | `/management/roster?category=unplaced` |
| `/management/players` | tetap berfungsi, isi sama dengan `/management/roster` |

## Verifikasi

- Pest untuk filter, hitungan, privasi props, pengisian slot, akses pratinjau dan galeri, serta penolakan unggahan.
- QA browser tiga role; gelap dan terang; 390, 768, 1024, 1440px; keyboard; tanpa geser horizontal.
- Tangkapan layar hasil bangun disandingkan dengan mockup dan diperlihatkan kepada owner sebelum meminta merge.
- Merge dan deploy masing-masing memerlukan persetujuan baru.
