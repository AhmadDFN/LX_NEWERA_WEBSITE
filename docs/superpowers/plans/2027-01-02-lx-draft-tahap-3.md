# Tahap 3 LX Draft: pilihan animasi dan efek

Owner mencoba tahap 2 di HP pada 2 Januari 2027. 3D penuh lancar, dan owner meminta lebih banyak animasi serta lebih dari satu pilihan.

## Hasil

- **Animasi pemilihan:** Radar, Kartu, Roda, dan Campur. Campur adalah bawaan, dan tidak mengulang animasi yang sama dua kali berturut-turut. Pilihan tersimpan di perangkat.
- **Kartu:** satu nama dipilih dari deretan kartu yang melambat. Pada Putar semua, tumpukan kartu dikocok lalu dibagikan dan dibuka bersama.
- **Roda:** roda emas berhenti di penunjuk. Pada Putar semua, semua bagian roda menyala bergantian.
- **Radar:** kamera masuk dari sudut rendah, ada denyut radar, titik, dan percikan saat nama terkunci.
- **Penerjunan:** pesawat melintas, lampu palka merah lalu hijau, garis angin, kamera mengitari kapsul, jet pengerem, gelombang kejut, dan percikan. Dua jet pengawal ikut pada gelombang.
- **Penutup:** konfeti dan landasan menyala saat tidak ada lagi pemain atau slot.

Hasil acak tetap ditentukan sebelum animasi. Tidak ada dependency baru dan nama tidak dikirim ke server.

## Kode

- `drop/select.ts`: ketiga cara pemilihan
- `drop/descent.ts`: penerjunan dan penutup
- `drop/fx.ts`: percikan, konfeti, gelombang kejut, dan angin
- `drop/stage.ts`: bagian film yang boleh dipakai tiap adegan
- `drop/film.ts`: kanvas, papan tim, kamera, dan urutan adegan

## Belum ada

- Suara, karena belum diminta lagi oleh owner
- Kartu dan Roda untuk tampilan Tanpa 3D, yang tetap memakai gulungan nama
- Tahap 4: Excel, PNG, dan uji di HP lain
