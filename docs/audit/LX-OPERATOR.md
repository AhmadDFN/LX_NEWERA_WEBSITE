# Operator LX | Sumber, lisensi, dan cara mengganti

Operator di film `/draft` adalah karakter asli Luxury Elite. Tidak ada model, tekstur, atau suara dari game Delta Force, dan tidak ada tiruan operator dari game itu.

## Sumber dan lisensi

Bentuk tubuh dan bobot tulang berasal dari proyek [MakeHuman](https://github.com/makehumancommunity/makehuman), dirilis sebagai **CC0 1.0** (bebas dipakai dan dibagikan, tanpa kewajiban kredit). Dasarnya: [`LICENSE.md`](https://github.com/makehumancommunity/makehuman/blob/master/LICENSE.md) bagian C, `LICENSE.ASSETS.md`, dan kepala tiap berkas. Dibaca 3 Januari 2027. Pemegang hak cipta: Data Collection AB, Joel Palmius, dan Jonas Hauquier. Target bentuk tubuh awalnya dibuat Manuel Bastioni.

Kode program MakeHuman berlisensi AGPL dan tidak dipakai.

Seragam, helm, kacamata, rompi, tas, sepatu, dan tanda LX dibuat oleh `scripts/lx-operator.mjs`. Motif kain dihitung di `dress()` dalam `world.ts`, tanpa berkas gambar.

| Berkas asal | SHA-256 (16 huruf awal) |
| --- | --- |
| [`base.obj`](https://raw.githubusercontent.com/makehumancommunity/makehuman/master/makehuman/data/3dobjs/base.obj) | `8e761e6624b8f545` |
| [`default_weights.mhw`](https://raw.githubusercontent.com/makehumancommunity/makehuman/master/makehuman/data/rigs/default_weights.mhw) | `0f3641d651ae3d00` |
| [`caucasian-male-young.target`](https://raw.githubusercontent.com/makehumancommunity/makehuman/master/makehuman/data/targets/macrodetails/caucasian-male-young.target) | `70e228ba7164737d` |
| [`universal-male-young-maxmuscle-averageweight.target`](https://raw.githubusercontent.com/makehumancommunity/makehuman/master/makehuman/data/targets/macrodetails/universal-male-young-maxmuscle-averageweight.target) | `c171ff9cc95e9627` |
| [`male-young-maxmuscle-averageweight-idealproportions.target`](https://raw.githubusercontent.com/makehumancommunity/makehuman/master/makehuman/data/targets/macrodetails/proportions/male-young-maxmuscle-averageweight-idealproportions.target) | `d9452857903d18a2` |
| [`male-young-averagemuscle-averageweight-idealproportions.target`](https://raw.githubusercontent.com/makehumancommunity/makehuman/master/makehuman/data/targets/macrodetails/proportions/male-young-averagemuscle-averageweight-idealproportions.target) | `7bbd790604c90841` |

## Membuat ulang

1. Unduh enam berkas di atas ke satu folder kosong di luar repo.
2. Jalankan `node scripts/lx-operator.mjs <folder>`.
3. Samakan `LEG` di `gait.ts` dengan angka yang dicetak skrip.

Hasilnya `vanguard.glb` untuk satu pemain (456 KB, sekitar 16.700 segitiga) dan `vanguard-far.glb` untuk gelombang (247 KB, sekitar 6.500 segitiga). Keduanya hanya dimuat di `/draft` saat 3D penuh aktif. Mode 3D ringan memakai sosok dari balok.

## Mengganti model

Ganti kedua berkas GLB. Model baru harus memenuhi ini:

- Nama tulang: `hips`, `chest`, `head`, `armL/R`, `elbowL/R`, `thighL/R`, `shinL/R`, `footL/R`. Kiri berada di x negatif.
- Semua rotasi tulang nol saat berdiri dengan lengan turun, menghadap z positif, telapak di y = 0, ukuran dalam meter.
- Mesh ber-skin `Cloth`, `Accent`, dan `Lens`. `Accent` diwarnai dengan warna fraksi. Mesh lain boleh ditambah.
- Panjang tulang kaki sama dengan `LEG` di `gait.ts`.
- Lisensinya mengizinkan pemakaian di situs dan pembagian di repo publik. Model dari game memerlukan izin tertulis pemilik haknya.
