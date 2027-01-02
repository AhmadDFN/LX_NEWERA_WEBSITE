# Rencana halaman LX Draft

Memindahkan Team Randomizer dari Google Sites ke situs LX NEWERA sebagai halaman publik 3D.

- **Status:** konsep **Film operasi** dipilih pada 2 Januari 2027. Tahap 1 selesai di `staging`. Tahap 2 disetujui dan sebagian kodenya ada di `feat/lx-draft-tahap-2`; lihat [rencana tahap 2](../plans/2027-01-02-lx-draft-tahap-2.md).
- **Disusun:** 2 Januari 2027, dari halaman asli dan kode `staging` (`be2253b`)
- **Sketsa:** disimpan di luar repo

## 1. Jawaban singkat

Bisa. Laravel, Svelte, dan GSAP sudah ada di situs. Yang belum ada hanya Three.js. Halaman ini tidak memerlukan database, dan nama pemain tetap di browser pengunjung.

## 2. Isi halaman asli yang dipertahankan

**Roster & Custom Tim**
- Tempel nama, satu per baris, dengan `Nama, Pro` atau `Nama`.
- Impor Excel atau CSV, unduh templat, dan muat 40 nama demo.
- Cari nama, ubah Pro atau Normal, hapus satu atau semua.
- Ubah nama fraksi, nama tim, dan jumlah slot. Tambah atau hapus tim dan fraksi.
- Acak posisi tim, atau kembali ke bawaan: 2 fraksi, masing-masing 5 tim berisi 4 pemain.

**Arena Draft**
- Mode Balancing dan Full Random.
- Tiga animasi: Wheel, Case Drop, dan Cyber Scan.
- Putar sekali, putar semua dengan tombol berhenti, acak instan, kocok urutan, dan reset.
- Pilih tim tujuan, lihat nama terakhir, sisa pemain, dan isi tiap tim. Ada suara dan konfeti.

**Hasil**
- Pilih leader, tukar dua pemain, keluarkan, atau isi slot secara manual.
- Daftar pemain cadangan.
- Unduh PNG dan Excel, salin untuk WA/Discord, dan sembunyikan tanda PRO.

> Dicoba dengan 19 nama contoh: tempel nama, Wheel, Cyber Scan, putar semua, acak instan, reset, leader, dan salin. Impor, unduhan, tukar, isi manual, Full Random, dan putaran Case Drop hanya dilihat tombolnya. Kode asli tidak bisa dibaca, jadi aturan di bawah berasal dari hasil percobaan.

## 3. Yang sebaiknya diperbaiki

| Yang terlihat di halaman asli | Di halaman baru |
|---|---|
| Mode Balancing pada "putar semua" menempatkan 5 Pro di Fraksi 1 dan hanya 1 di Fraksi 2 (satu percobaan) | Pro dibagi rata antar fraksi dulu, lalu antar tim |
| Pada mode Balancing, layar menampilkan semua nama, tetapi yang terpilih selalu Pro selama Pro masih ada | Hanya nama yang berpeluang terpilih yang ditampilkan |
| Nama yang sama bisa masuk dua kali | Muncul peringatan, dan Anda memilih |
| Semua nama hilang setelah halaman dimuat ulang | Tersimpan di perangkat itu, dengan tombol hapus |
| Putar semua memakan sekitar 6 detik per pemain, jadi hampir 4 menit untuk 40 orang | Ada pilihan kecepatan |

## 4. Tiga pilihan konsep

Ukuran Three.js diukur dari versi 0.188: sekitar 140 KB setelah dikompresi, hampir sebesar kode dasar situs sekarang (sekitar 150 KB). Ukuran lainnya adalah perkiraan.

| | A. Ruang Komando (saran) | B. Roda 3D saja | C. Film operasi |
|---|---|---|---|
| **Yang dilihat** | Meja komando dengan semua tim di sekelilingnya | Roda emas 3D, papan tim tetap datar | Kamera terbang di atas pangkalan, pemain diterjunkan |
| **Yang dilakukan** | Pilih Roda, Kartu, atau Radar. Nama terpilih terbang ke timnya | Putar roda | Menonton tiap penerjunan |
| **Tambahan unduhan** | Sekitar 170 KB | Sekitar 155 KB | 2 sampai 5 MB |
| **HP Android murah** | Lancar jika efeknya dikurangi, perlu diuji | Paling ringan | Berisiko tersendat |
| **Kekurangan** | Pengerjaannya lebih banyak dari B | Dua animasi lain tetap 2D | Lambat untuk 40 pemain |

**Pilihan Anda: C, Film operasi.** Perkiraan 2 sampai 5 MB di tabel berlaku jika memakai model 3D jadi. Rancangan di bawah memakai bentuk buatan sendiri, sehingga targetnya di bawah 250 KB.

### Isi film

1. **Pemilihan:** nama terpilih muncul lewat salah satu dari tiga cara lama.
   - **Radar:** sapuan radar di atas peta mengunci satu nama.
   - **Kartu:** deretan kartu pemain bergerak di dalam kabin, lalu satu berhenti di tengah.
   - **Roda:** pintu palka berbentuk roda berputar sampai nama terpilih berada di penunjuk.
2. **Penerjunan:** palka terbuka, kamera mengikuti kapsul bernama pemain turun menembus awan.
3. **Pendaratan:** kapsul mendarat di landasan timnya. Nama tim dan pemain menyala.
4. **Papan tim:** kamera naik dan memperlihatkan semua landasan, lalu lanjut ke nama berikutnya.

### Jawaban untuk dua kelemahannya

- **Lambat untuk 40 pemain:** pada "Putar semua", satu pemain untuk tiap tim terjun bersama. Draft 20 lawan 20 menjadi 4 gelombang, dengan target sekitar 30 detik. Tersedia tombol **Cepat** dan **Lewati**.
- **Berat di HP murah:** ada versi ringan dengan lebih sedikit awan, kabut, dan ketajaman. Versi ini dipilih otomatis jika gerakannya tersendat, dan bisa dipilih lewat tombol.
- **Unduhan:** pesawat, kapsul, medan, dan awan dibuat dari bentuk sederhana lewat kode. Tidak ada file model besar.

## 5. Halaman baru

- **Alamat:** `/draft`
- **Menu:** **LX DRAFT** di menu atas, menu HP, dan kaki halaman
- **Tampilan:** kepala dan kaki halaman yang sama dengan situs publik, warna gelap, emas, dan cyan, dengan gaya kartu LX NEXUS
- **Kredit:** "iRzell" tetap ada

Susunan dari atas ke bawah:

1. Judul dan tiga langkah: **Pemain**, **Arena**, **Hasil**.
2. Langkah yang sedang dibuka. Di Arena: panggung 3D, tombol putar, lalu nama terakhir.
3. Daftar tim. Di HP, daftar ini tampil di bawah panggung agar mudah dibaca.
4. Keterangan singkat cara pengacakan dan penyimpanan nama.

## 6. Alur

```mermaid
flowchart TD
    A["Klik LX DRAFT"] --> B["Isi pemain dan atur tim"]
    B --> C["Pilih mode dan animasi"]
    C --> D["Browser mengacak hasil"]
    D --> E["Animasi menampilkan hasil"]
    E --> F{"Masih ada pemain dan slot?"}
    F -- "Ya" --> D
    F -- "Tidak" --> G["Atur leader dan tukar pemain"]
    G --> H["Unduh atau salin hasil"]
```

1. Pengunjung menekan **LX DRAFT**.
2. Nama diisi dan tim diatur.
3. Mode dan animasi dipilih.
4. Browser menentukan hasilnya, lalu animasi menampilkannya.
5. Langkah 4 berulang sampai pemain atau slot habis. Sisanya menjadi cadangan.
6. Leader dipilih, pemain ditukar jika perlu, lalu hasil diunduh atau disalin.

## 7. Cara pengacakan

- **Sumber acak:** pengacak bawaan browser yang aman (`crypto.getRandomValues`), tanpa kecondongan ke nama tertentu.
- **Hasil ditentukan sebelum animasi.** Kecepatan HP atau cara menekan tombol tidak memengaruhi siapa yang terpilih.
- **Full Random:** setiap nama yang tersisa punya peluang sama.
- **Balancing:** Pro dibagi rata antar fraksi, lalu antar tim. Setelah itu pemain Normal mengisi slot tersisa. Jika pemain lebih banyak dari slot, Pro didahulukan. Jika beberapa tim setara, timnya diacak.
- **Keterbatasan:** hasil dibuat di perangkat pembawa acara, jadi orang lain tidak bisa membuktikannya sendiri. Bukti dari server bisa ditambahkan nanti, tetapi itu pekerjaan terpisah.

## 8. Teknis

- **Server:** satu rute Laravel yang menampilkan halaman. Tidak ada database atau pengiriman nama.
- **Three.js** ditambahkan pada tahap 2, saat mulai dipakai. Pustaka ini hanya dimuat saat Arena dibuka, sehingga beranda dan roster tidak bertambah berat.
- **GSAP** menggerakkan nama, kapsul, dan kamera.
- **HP:** ketajaman dibatasi, tanpa bayangan berat, dan animasi berhenti saat layar tidak terlihat.
- **Tanpa 3D:** jika WebGL tidak tersedia, muncul versi 2D dengan hasil yang sama.
- **Gerak dikurangi:** jika pengaturan itu aktif di perangkat, hasil langsung tampil tanpa putaran.
- **Akses:** semua tombol bisa dipakai lewat keyboard, dan hasil dibacakan pembaca layar. Nama tim selalu tertulis, tidak hanya dibedakan warna.
- **Suara:** mati sejak awal, mengikuti aturan situs.
- **PNG** digambar langsung di browser. **Excel** memerlukan satu pustaka tambahan, dimuat hanya saat tombolnya ditekan. Saya memilih yang lolos pemeriksaan keamanan repo dan menyebut namanya sebelum dipasang.

### Gambar dan nama

Logo LX dari repo dipakai, sedangkan bentuk 3D dibuat sendiri. Tidak ada logo, karakter, atau musik dari Delta Force. "Delta Force" hanya muncul sebagai nama game.

### Yang saya sarankan tidak dibawa

- Tulisan "CS2 Style" pada Case Drop. Namanya menjadi **Kartu**.
- Ikon sosok mata-mata pada Cyber Scan, diganti bentuk buatan sendiri.
- Daftar 40 nama demo lama, diganti "Contoh 01" sampai "Contoh 40".

## 9. Tahap pengerjaan

Setiap tahap masuk ke `staging` lewat PR, lalu situs uji diperbarui agar bisa Anda coba. Tahap berikutnya menunggu persetujuan Anda.

1. **Fungsi dulu:** halaman, menu, pengisian pemain dan tim, pengacakan adil, leader, tukar, isi manual, cadangan, dan salin hasil. Arena masih 2D.
2. **Film operasi:** penerjunan 3D dengan pemilihan Radar, gelombang untuk banyak pemain, versi ringan, dan versi tanpa 3D.
3. **Kartu dan Roda:** dua cara pemilihan lainnya, ditambah suara dan konfeti.
4. **Pemolesan:** impor dan unduh Excel, PNG, dan uji di HP asli.

Naik ke `main` dan rilis ke situs utama tetap memerlukan persetujuan terpisah.

### Pengujian

- Ribuan pengacakan otomatis untuk memastikan peluang merata, slot tidak berlebih, dan Pro terbagi rata.
- Halaman terbuka tanpa login, dan tidak ada nama yang dikirim ke server.
- Tampilan di lebar 360, 390, 768, dan 1366 piksel.
- Kondisi tanpa WebGL dan dengan gerak dikurangi.
- Kelancaran di HP Android asli. Ini memerlukan bantuan Anda, karena belum bisa dipastikan dari sini.

## 10. Keputusan

1. **Konsep:** Film operasi, pilihan Anda.
2. **Menu dan alamat:** **LX DRAFT** dan `/draft`.
3. **Nama pemain:** tersimpan di perangkat, dengan tombol hapus. Di komputer bersama, daftar terakhir bisa terlihat orang berikutnya.
4. **Batas tahap 1:** 200 pemain, 4 fraksi, 12 tim per fraksi, dan 20 slot per tim.
