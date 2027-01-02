# Serah terima LX NEWERA: LX Draft

Keadaan per 2 Januari 2027, sekitar pukul 21.45 WIB. Tahap 1 sampai 3, layar penuh, dan suara ada di `staging` dan situs uji.

Tahap 4 dikerjakan di `feat/lx-draft-gabungan`, yang menyatukan PR #144 (CSV dan PNG) dan PR #145 (tampilan Radar baru), ditambah perbaikan:

- Pada Kartu dan Roda, pesawat selalu mulai melintas dari titik yang sama. Sebelumnya arahnya bergantung pada film sebelumnya.
- Impor CSV menerima kolom kosong di ujung baris, dan templat yang terbuka sebagai satu kolom di Excel berbahasa Indonesia.
- Nama panjang di PNG dipotong pada spasi, bukan di tengah kata.

Berkas Excel (.xlsx) belum ada dan menunggu keputusan owner. Usulannya `fflate` 0.8.4 (MIT, tanpa dependency turunan, sekitar 6 KB gzip, `npm audit` bersih) dengan pembaca dan penulis XML kecil buatan sendiri, dimuat hanya saat tombolnya ditekan. Uji di HP asli juga masih tersisa; daftarnya ada di [audit animasi](../audit/LX-DRAFT-ANIMASI.md).

> Prompt di bawah ditulis sebelum PR #144 dan #145 dan disimpan sebagai riwayat. Jangan menjalankannya lagi.

## Prompt untuk agen berikutnya

Salin seluruh isi kotak ini ke sesi baru.

```text
Lanjutkan pengerjaan LX Draft di repo https://github.com/AhmadDFN/LX_NEWERA_WEBSITE. Jawab saya dalam bahasa Indonesia yang singkat.

LX Draft adalah halaman publik /draft untuk mengacak pemain ke dalam tim. Stack: Laravel 13, Inertia, Svelte 5 Runes, TypeScript, Tailwind 4, GSAP, Three.js. Tahap 1 sampai 3, layar penuh, dan suara sudah selesai di staging dan situs uji. Saya sudah mencobanya dan cocok. Jangan membuat ulang bagian itu.

MULAI
1. git fetch origin, lalu buat branch baru feat/lx-draft-tahap-4 dari origin/staging terbaru. Jangan mulai dari main.
2. Baca berurutan:
   - AGENTS.md
   - docs/01-phases/HANDOFF_2027-01-02_LX_DRAFT.md
   - docs/superpowers/specs/2027-01-02-lx-draft-design.md
   - docs/superpowers/plans/2027-01-02-lx-draft-tahap-3.md
   - resources/js/lib/draft.ts dan resources/js/lib/draftSession.svelte.ts
   - resources/js/components/draft/PlayerStep.svelte dan ResultStep.svelte

KERJAKAN: hanya tahap 4
- Impor daftar pemain dari Excel atau CSV di langkah Pemain, dengan templat yang bisa diunduh. Tampilkan dulu nama yang terbaca, termasuk baris yang dilewati dan alasannya, sebelum ditambahkan.
- Unduh hasil sebagai Excel di langkah Hasil.
- Unduh hasil sebagai gambar PNG bergaya LX NEXUS yang enak dibagikan di WhatsApp dan Discord. Gambar dibuat di browser. Ikuti pilihan sembunyikan tanda PRO.
- Siapkan daftar singkat untuk saya coba di HP asli: 3D penuh dan ringan, layar penuh, suara, impor, dan unduh.
Excel perlu satu pustaka tambahan. Sebutkan nama, ukuran, dan hasil pemeriksaan keamanannya, lalu tunggu izin saya sebelum memasangnya. Muat pustaka itu hanya saat tombolnya ditekan.

ATURAN
- Hasil ditentukan sebelum animasi. Jangan mengubah aturan keadilan di draft.ts tanpa bertanya.
- Nama pemain tetap di browser dan tidak dikirim ke server. Berkas impor juga dibaca di browser.
- Batas 200 pemain tetap berlaku. Isi berkas impor tidak tepercaya: jangan menjalankan rumusnya, dan saat mengunduh Excel, tulis nama sebagai teks, bukan rumus.
- Bentuk 3D dan suara dibuat sendiri. Jangan memakai logo, karakter, atau musik Delta Force.
- Repo ini publik. Jangan menulis sandi, token, lokasi server, atau data anggota.

UJI
- node --test tests/Frontend/*.test.mjs (tidak dijalankan CI)
- npm run format:check, npm run lint:check, npm run types:check
- php artisan test --filter=PublicPagesTest
- Tambahkan uji impor dan unduh ke tests/Browser/public_pages_qa.py
- Lihat sendiri hasilnya di lebar 360, 390, 768, dan 1366 piksel, termasuk draft terbesar dan nama yang panjang.
- Commit sumber dulu, lalu php artisan view:clear, npm run build, node scripts/hostinger-assets.mjs stamp, node scripts/hostinger-assets.mjs verify, dan commit public/lx-build. CI menolak aset lama.

SELESAI
Buat PR ke staging. Laporkan apa yang bisa saya coba, apa yang belum diperiksa, dan ukuran tambahan unduhannya.

TANYA SAYA DULU sebelum:
- menggabungkan PR ke staging atau main,
- merilis ke situs utama atau memperbarui situs uji,
- menjalankan migrasi database,
- menambah dependency.
```

## Alur kerja

| Branch | Situs | Cara naik |
|---|---|---|
| `staging` | uji.luxuryelite.web.id | PR dari branch kerja, lalu situs uji diperbarui secara manual |
| `main` | luxuryelite.web.id | PR dari `staging`, lalu rilis manual yang perlu persetujuan owner |

Situs uji tidak mengikuti `staging` secara otomatis. Yang memperbaruinya perlu akses ke panel hosting: siapkan rilis baru di samping rilis lama, cadangkan berkas masuk dan aset publik, alihkan, lalu periksa halaman, hash aset, dan `noindex`. Situs uji memakai database sendiri dengan data "Contoh". Jangan mengisinya dengan data anggota.

## LX Draft

Halaman ini menggantikan Team Randomizer di Google Sites. Tidak ada database, dan nama hanya tersimpan di browser pengunjung.

| Bagian | Isi | Masuk lewat |
|---|---|---|
| Tahap 1 | Halaman, menu, pemain, tim, pengacakan, dan hasil | PR #139 |
| Tahap 2 | Film 3D, Putar semua per gelombang, 3D ringan, dan Tanpa 3D | PR #140 |
| Tahap 3 | Radar, Kartu, Roda, Campur, efek terjun, dan konfeti | PR #141 |
| Tambahan | Layar penuh dan suara | PR #142 |
| Tahap 4 | Impor dan unduh Excel, gambar PNG, dan uji di HP asli | Belum dimulai |

### Berkas penting

| Berkas | Isi |
|---|---|
| `resources/js/pages/Draft.svelte` | Halaman dan tiga langkahnya |
| `resources/js/components/draft/ArenaStep.svelte` | Tombol, pilihan animasi, layar penuh, dan urutan putaran |
| `resources/js/components/draft/DropStage.svelte` | Panggung 3D; `ReelStage.svelte` untuk Tanpa 3D |
| `resources/js/lib/draft.ts` | Aturan pengacakan, tanpa tampilan |
| `resources/js/lib/draftSession.svelte.ts` | Isi draft dan penyimpanan di browser |
| `resources/js/lib/drop/film.ts` | Kanvas, kamera, dan urutan adegan |
| `resources/js/lib/drop/select.ts` | Adegan Radar, Kartu, dan Roda |
| `resources/js/lib/drop/descent.ts` | Penerjunan, pendaratan, dan penutup |
| `resources/js/lib/drop/fx.ts` | Percikan, konfeti, gelombang kejut, dan angin |
| `resources/js/lib/drop/sound.ts` | Semua suara, dibuat langsung oleh browser |
| `tests/Frontend/draft.test.mjs` | Tes pengacakan |
| `tests/Browser/public_pages_qa.py` | Tes halaman di browser |

### Keputusan

- Pengacak memakai `crypto.getRandomValues`, dan hasil ditentukan sebelum animasi.
- Mode Seimbang membagi Pro antar fraksi, lalu antar tim. Satu gelombang diambil dari satu pengacakan penuh supaya tetap adil.
- Batasnya 200 pemain, 4 fraksi, 12 tim per fraksi, dan 20 slot per tim.
- Campur adalah animasi bawaan dan tidak mengulang animasi yang sama dua kali berturut-turut.
- Suara menyala secara bawaan dan berbunyi setelah Putar ditekan. Rencana awal menyebut mati; ini diubah karena owner meminta suara, dan owner menyatakan cocok. Tombol suara di bagian atas situs adalah hal lain.
- iPhone tidak mengizinkan layar penuh untuk halaman, jadi arena menutupi halaman.

### Batas yang diketahui

- Owner mencoba 3D penuh di HP Android tanpa tersendat. iPhone dan HP kelas bawah belum pernah dicoba.
- Pilihan animasi tidak tampil pada Tanpa 3D, yang selalu memakai gulungan nama.
- Jika perangkat meminta gerak dikurangi, hasil langsung tampil tanpa film.
- Tes di `tests/Frontend` tidak dijalankan CI, jadi jalankan sendiri.
- View yang sudah dikompilasi mengubah isi CSS. Jalankan `php artisan view:clear` sebelum build.

## Yang masih terbuka di luar LX Draft

- **Prestasi 03:** owner menetapkan teksnya menjadi "Juara 3". Ubah di dashboard situs utama, Konten Publik lalu Prestasi.
- **Jadwal scrim di beranda:** owner belum memutuskan apakah jam scrim boleh terlihat publik.
- **Rollback manual:** dari pembacaan kode, alur tombolnya tampak tidak berfungsi. Periksa dan perbaiki sebelum rilis.
- **Rilis:** situs utama masih memakai rilis 27 Desember 2026. Rilis berikutnya membawa semua perubahan sejak itu, termasuk perubahan database, dan perlu persetujuan owner.
