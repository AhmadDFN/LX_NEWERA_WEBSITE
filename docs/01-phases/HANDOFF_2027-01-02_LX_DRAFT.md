# Serah terima LX NEWERA: LX Draft

> **Sudah digantikan.** Setelah catatan ini ditulis, owner memutuskan tahap 2 diteruskan oleh Claude. Tahap 2 selesai; lihat [rencana tahap 2](../superpowers/plans/2027-01-02-lx-draft-tahap-2.md). Jangan menjalankan prompt di bawah. Bagian lain tetap berlaku sebagai latar belakang.

Keadaan per 2 Januari 2027, sekitar pukul 18.00 WIB.

## Prompt untuk agen berikutnya

Salin seluruh isi kotak ini ke sesi baru.

```text
Lanjutkan pengerjaan LX Draft di repo https://github.com/AhmadDFN/LX_NEWERA_WEBSITE. Jawab saya dalam bahasa Indonesia yang singkat.

LX Draft adalah halaman publik /draft untuk mengacak pemain ke dalam tim. Stack: Laravel 13, Inertia, Svelte 5 Runes, TypeScript, Tailwind 4, GSAP. Konsep yang saya pilih adalah "Film operasi": nama terpilih lewat radar, lalu pemain diterjunkan dari pesawat ke landasan timnya. Tahap 1 (fungsi dan tampilan 2D) sudah ada di staging. Saya sudah menyetujui tahap 2 dan pemakaian Three.js.

MULAI
1. git fetch origin, lalu lanjutkan branch feat/lx-draft-tahap-2. Jangan mulai dari main. Gabungkan origin/staging terbaru ke branch itu jika staging sudah maju.
2. Baca berurutan:
   - AGENTS.md
   - docs/01-phases/HANDOFF_2027-01-02_LX_DRAFT.md
   - docs/superpowers/specs/2027-01-02-lx-draft-design.md
   - docs/superpowers/plans/2027-01-02-lx-draft-tahap-2.md
   - resources/js/lib/draft.ts, resources/js/lib/draftSession.svelte.ts, resources/js/lib/drop/layout.ts
   - resources/js/components/draft/ArenaStep.svelte

KERJAKAN: hanya tahap 2
- Film 3D dengan pemilihan Radar, penerjunan, pendaratan, dan papan tim.
- "Putar semua" per gelombang dengan nextWave(), satu pemain untuk tiap tim. Target 40 pemain sekitar 30 detik.
- Tombol Cepat dan Lewati.
- Versi ringan yang aktif otomatis saat gerakan tersendat dan bisa dipilih lewat tombol.
- Versi 2D jika WebGL tidak tersedia. Hasil langsung tampil jika perangkat meminta gerak dikurangi.
- Three.js dimuat hanya saat Arena dibuka. Tambahan unduhan di bawah 250 KB setelah dikompresi.
Kartu, Roda, suara, konfeti, Excel, dan PNG adalah tahap 3 dan 4. Jangan dikerjakan sekarang.

ATURAN
- Hasil ditentukan sebelum animasi. Jangan mengubah aturan keadilan di draft.ts tanpa bertanya.
- Nama pemain tetap di browser dan tidak dikirim ke server.
- Bentuk 3D dibuat sendiri. Jangan memakai logo, karakter, atau musik Delta Force.
- Repo ini publik. Jangan menulis sandi, token, lokasi server, atau data anggota.

UJI
- node --test tests/Frontend/*.test.mjs
- npm run format:check, npm run lint:check, npm run types:check
- php artisan test --filter=PublicPagesTest
- Tambahkan tes browser untuk film, karena tes yang ada memakai gerak dikurangi.
- Lihat sendiri hasilnya di lebar 360, 390, 768, dan 1366 piksel, termasuk draft terbesar dan tanpa WebGL.
- Bangun ulang public/lx-build seperti di rencana tahap 2. CI menolak aset lama.

SELESAI
Buat PR ke staging. Laporkan apa yang bisa saya coba, apa yang belum diperiksa, dan ukuran tambahan unduhannya.

TANYA SAYA DULU sebelum:
- menggabungkan PR ke staging atau main,
- merilis ke situs utama atau memperbarui situs uji,
- menjalankan migrasi database,
- menambah dependency selain three dan @types/three,
- memulai tahap 3.
```

## Alur kerja

| Branch | Situs | Cara naik |
|---|---|---|
| `staging` | uji.luxuryelite.web.id | PR dari branch kerja, lalu situs uji diperbarui secara manual |
| `main` | luxuryelite.web.id | PR dari `staging`, lalu rilis manual yang perlu persetujuan owner |

Situs uji tidak mengikuti `staging` secara otomatis. Yang memperbaruinya perlu akses ke panel hosting: siapkan rilis baru di samping rilis lama, cadangkan berkas masuk dan aset publik, alihkan, lalu periksa halaman, hash aset, dan `noindex`. Situs uji memakai database sendiri dengan data "Contoh". Jangan mengisinya dengan data anggota.

## LX Draft

Halaman ini menggantikan Team Randomizer di Google Sites. Tidak ada database, dan nama hanya tersimpan di browser pengunjung.

### Tahap 1: selesai

Ada di `staging` lewat [PR #139](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/pull/139), dan sudah berjalan di situs uji.

- Halaman `/draft` dan menu LX DRAFT di laptop, HP, dan kaki halaman
- Pengisian pemain, Pro atau Normal, fraksi, tim, dan slot
- Pengacakan Seimbang dan Acak penuh, dengan gulungan nama 2D
- Leader, tukar, keluarkan, isi manual, cadangan, dan salin untuk WA/Discord

### Tahap 2: dijeda

Kodenya ada di `feat/lx-draft-tahap-2`, belum digabung dan belum ada PR.

- **Selesai:** Three.js terpasang, perhitungan gelombang, susunan landasan, dan tesnya.
- **Setengah jadi:** `DraftSession` sudah bisa menerima banyak pemain sekaligus, tetapi Arena masih memutar satu per satu.
- **Belum dimulai:** adegan 3D, Radar, kamera, versi ringan, pilihan tampilan, tombol Lewati, dan tes browser untuk film.

`public/lx-build` di branch ini masih milik tahap 1, jadi harus dibangun ulang sebelum PR.

### Tahap 3 dan 4: belum disetujui

- **Tahap 3:** Kartu, Roda, suara, dan konfeti
- **Tahap 4:** impor dan unduh Excel, PNG, dan uji di HP asli

### Berkas penting

| Berkas | Isi |
|---|---|
| `resources/js/pages/Draft.svelte` | Halaman dan tiga langkahnya |
| `resources/js/components/draft/` | Pemain, tim, Arena, dan hasil |
| `resources/js/lib/draft.ts` | Aturan pengacakan, tanpa tampilan |
| `resources/js/lib/draftSession.svelte.ts` | Isi draft dan penyimpanan di browser |
| `resources/js/lib/drop/layout.ts` | Susunan landasan 3D |
| `tests/Frontend/draft.test.mjs` | Tes pengacakan |
| `tests/Browser/public_pages_qa.py` | Tes halaman di browser |

### Keputusan

- Pengacak memakai `crypto.getRandomValues`, dan hasil ditentukan sebelum animasi.
- Mode Seimbang membagi Pro antar fraksi, lalu antar tim.
- Batasnya 200 pemain, 4 fraksi, 12 tim per fraksi, dan 20 slot per tim.
- Satu gelombang diambil dari satu pengacakan penuh supaya tetap adil.

### Yang belum diperiksa dan kendala

- Belum pernah dicoba di HP asli. Lebar 360 sampai 1366 piksel hanya diperiksa di browser komputer.
- Tes di `tests/Frontend` tidak dijalankan CI, jadi jalankan sendiri.
- View yang sudah dikompilasi mengubah isi CSS. Jalankan `php artisan view:clear` sebelum build.

## Yang masih terbuka di luar LX Draft

- **Prestasi 03:** owner menetapkan teksnya menjadi "Juara 3". Ubah di dashboard situs utama, Konten Publik lalu Prestasi.
- **Jadwal scrim di beranda:** owner belum memutuskan apakah jam scrim boleh terlihat publik.
- **Rollback manual:** dari pembacaan kode, alur tombolnya tampak tidak berfungsi. Periksa dan perbaiki sebelum rilis.
- **Rilis:** situs utama masih memakai rilis 27 Desember 2026. Rilis berikutnya membawa semua perubahan sejak itu, termasuk perubahan database, dan perlu persetujuan owner.
