# Rencana tahap 2 LX Draft: film penerjunan 3D

**Tujuan:** Arena di `/draft` menampilkan hasil acak sebagai film 3D buatan sendiri, dengan gelombang untuk banyak pemain, versi ringan, dan versi 2D.

**Spesifikasi:** [desain LX Draft](../specs/2027-01-02-lx-draft-design.md)

## Batasan

- Hasil selalu ditentukan sebelum animasi. Film hanya menampilkan `Pick` yang sudah jadi.
- Nama pemain tidak dikirim ke server.
- Tambahan unduhan di bawah 250 KB setelah dikompresi. Three.js dimuat dengan `import()` saat Arena dibuka, bukan di beranda atau roster.
- Bentuk 3D dibuat lewat kode. Tidak ada logo, karakter, atau musik Delta Force.
- Kartu, Roda, suara, dan konfeti adalah tahap 3. Excel dan PNG adalah tahap 4.

## Sudah ada di branch

- [x] `three` dan `@types/three` 0.188 terpasang, `npm audit` bersih. Belum ada kode yang mengimpornya.
- [x] `draft.ts`: `nextWave()` memberi satu pemain untuk tiap tim yang masih terbuka, diambil dari satu pengacakan penuh. `seatPicks()` menempatkan hasilnya.
- [x] `drop/layout.ts`: `padLayout(draft, columns)` menyusun landasan per fraksi, `seatSpot(pad, seat)` memberi posisi pemain di landasan.
- [x] `DraftSession.last` menjadi `Pick[]`, dan `seat()` menerima `Pick[]`.
- [x] Empat tes baru di `tests/Frontend/draft.test.mjs`.

## Belum ada

- [ ] **Dunia 3D, `resources/js/lib/drop/world.ts`:** medan dengan garis kontur, landasan segi enam berwarna fraksi, pesawat dengan palka, kapsul, awan, piringan radar, dan label nama dari `CanvasTexture`.
- [ ] **Film, `resources/js/lib/drop/film.ts`:** kelas dengan `play(picks, fast): Promise<void>`, `finish()`, `seats(draft)`, `resize()`, `lite`, dan `dispose()`. Timeline GSAP di dalam `gsap.context()`.
- [ ] **`components/draft/DropStage.svelte`:** kanvas, teks fase, `import()` film, dan pembersihan saat unmount.
- [ ] **`components/draft/ReelStage.svelte`:** pindahan gulungan 2D yang sekarang ada di `ArenaStep.svelte`.
- [ ] **`ArenaStep.svelte`:** kedua panggung memakai antarmuka yang sama, `play(picks, fast): Promise<boolean>` dan `finish()`. Jika film mengembalikan `false`, hasil yang sama diputar di panggung 2D.
- [ ] Tes browser tanpa `reduced_motion`, build aset, PR ke `staging`.

## Usulan isi film

Urutan satu putaran, sekitar 6 detik. Tombol **Cepat** memakai `timeScale` sekitar 2,4.

| Fase | Waktu | Isi |
|---|---|---|
| Radar | 0 sampai 2 dtk | Kamera dari atas, sapuan radar menyalakan nama calon, lalu mengunci nama terpilih |
| Pesawat | 2 sampai 3,5 dtk | Palka terbuka, kapsul bernama keluar |
| Terjun | 3,3 sampai 4,7 dtk | Kamera mengikuti kapsul menembus awan |
| Mendarat | 4,7 sampai 5,3 dtk | Debu, cahaya landasan, nama tim dan pemain menyala |
| Papan tim | 5,3 sampai 6,3 dtk | Kamera naik sampai semua landasan terlihat |

- **Putar:** satu `nextPick()`. **Putar semua:** `nextWave()` berulang. 20 lawan 20 menjadi 4 gelombang, target sekitar 30 detik.
- **Lewati:** menyelesaikan film yang sedang berjalan. **Langsung hasil** tetap mengisi semua slot.
- **Tampilan:** Penuh, Ringan, atau Tanpa 3D. Ringan memakai ketajaman 1x dan lebih sedikit awan. Pindah otomatis ke Ringan jika rata-rata frame di atas sekitar 38 ms, lalu ke 2D jika masih di atas sekitar 90 ms.
- **HP:** 3 kolom landasan dan panggung 4:5. Layar lebar 6 kolom dan 16:9.
- Berhenti menggambar saat panggung tidak terlihat.

## Yang harus dijaga

1. WebGL tidak tersedia, `import()` gagal, atau konteks WebGL hilang di tengah film: hasil tetap masuk dan panggung 2D muncul.
2. Pengunjung pindah langkah saat film berjalan: tidak ada hasil ganda dan memori GPU dilepas.
3. Gerak dikurangi: hasil langsung tampil dan Three.js tidak dimuat.
4. Draft terbesar, 4 fraksi dengan 12 tim: label masih terbaca dan kamera memuat semua landasan.
5. Nama 40 karakter dan huruf non-Latin: label diperkecil atau dipotong, daftar tim tetap memuat nama lengkap.

## Pemeriksaan

```bash
node --test tests/Frontend/*.test.mjs
npm run format:check && npm run lint:check && npm run types:check
php artisan test --filter=PublicPagesTest
php artisan view:clear
LX_RELEASE_BUILD=1 npm run build
```

Setelah build, commit sumbernya, jalankan `node scripts/hostinger-assets.mjs stamp` lalu `verify`, dan commit `public/lx-build`. `view:clear` diperlukan karena view yang sudah dikompilasi ikut mengubah isi CSS. CI menolak aset yang tidak cocok dengan sumbernya.
