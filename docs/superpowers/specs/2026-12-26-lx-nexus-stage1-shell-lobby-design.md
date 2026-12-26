# LX Nexus Tahap 1: Kerangka dan Lobby — Design

Status: desain dasar disetujui owner 26 Desember 2026. Tambahan owner pada persetujuan itu: pakai unslop, petakan menu per modul, dan hilangkan alur berulang. Peta modul dan arah visual di bawah menunggu persetujuan bersama rencana kerja. Belum ada kode.

## Intent

Owner ingin LX Nexus terlihat kurang lebih seperti `docs/design/lx-nexus-preview.html`. Arahan owner: file itu hanya referensi tampilan; yang berlebihan dibuang, yang kurang ditambah, dan alur mengikuti web app. Acuan yang berlaku adalah versi 3.058 baris berjudul "Tactical Command Portal" yang dilampirkan owner. Versi 998 baris dengan nama sama di `main` adalah versi lama; versi baru ikut dimasukkan ke repo pada PR Tahap 1.

PR #117 hanya mengubah latar, sudut kartu, dan warna menu aktif, sehingga hasilnya belum mendekati referensi.

## Goals

- Kerangka dan Lobby memiliki kesan referensi: panel hampir hitam, garis tipis, rail menempel di tepi, hierarki jelas.
- Semua fungsi, hak akses, dan aturan bisnis tetap sama. Setiap pekerjaan punya satu tempat di menu.
- Lobby menjawab secara berurutan: pertandingan berikutnya, kondisi divisi, tindakan, hasil, agenda.

## Non-goals

- Susunan isi halaman selain Lobby. Halaman itu hanya ikut berubah lewat kerangka dan warna bersama.
- MVP, catatan VOD bermenit, win streak, aksi negosiasi baru, migrasi, dependency baru, dan Discord.
- Website publik (`/`, `/roster` untuk pengunjung, rekrutmen).

## Anti-goals

- Data contoh atau angka tetap yang terlihat asli.
- WR untuk Operation.
- Tampilan mirip referensi, tetapi menu atau fungsi lama hilang.

## Approaches

1. **Bertahap, kerangka dan Lobby dulu (dipilih dan disetujui owner).** Mudah dinilai dan dikembalikan. Gaya isi halaman lain sempat berbeda.
2. Semua halaman sekaligus. Langsung seragam, tetapi sulit diperiksa dan berisiko besar.
3. Poles warna saja. Cepat, tetapi mengulang kekurangan #117.

## Kerangka

### Peta modul

Pengulangan yang ditemukan pada menu Superadmin (25 tujuan):

| Pengulangan | Bukti | Penyelesaian |
|---|---|---|
| Tiga beranda: `/dashboard`, `/management`, `/superadmin` | `/superadmin` hanya berisi tautan; `/management` berisi tugas, komposisi roster, dan lima log | Satu beranda, Lobby. Tugas dan komposisi roster pindah ke Lobby; log tetap di Audit |
| Akun Member dan Akun & Hak Akses | Controller dan halaman yang sama | Satu tujuan sesuai role |
| Konten Publik dan Konten Owner | Tabel dan halaman yang sama | Satu tujuan |
| Audit Operasional dan Audit Governance | Bagi Superadmin isinya sama | Satu tujuan sesuai role |
| Pertandingan dan Hasil Media di menu dan di tab Scrim Center | Tujuan sama | Hanya di tab |
| Impor di menu dan di tab Roster | Tujuan sama | Hanya di tab |
| Profil, Keamanan, Tampilan, Website di menu dan menu akun | Menu akun sudah memuat Pengaturan Akun dan Website | Hanya di menu akun |
| Enam aksi cepat Lobby mengulang menu | Semua tujuannya sudah ada di menu atau menu akun | Diganti daftar tugas dan satu tombol Request Scrim |

Hasilnya delapan modul untuk Management dan Superadmin, lima untuk Member.

| Grup | Modul | Tab di dalamnya | Role |
|---|---|---|---|
| Operations | Lobby | tidak ada | semua |
| Operations | Scrim Center | Ringkasan, Negosiasi, Pertandingan, Hasil Media & VOD | semua; tab pengelolaan hanya admin |
| Operations | Jadwal LX | tidak ada | semua |
| Operations | Battle Records | tidak ada | semua |
| People | Roster | admin: Pemain, Tim, Penempatan, Impor, Profil publik; member: profil publik | semua |
| People | Akun & Pengurus | Akun, Pengurus | admin |
| Public Content | Konten Publik | Konten, Rekrutmen, LX Alliance | admin |
| Governance | Sistem | Superadmin: Pengaturan, Audit; Management: Audit saja | admin |

- Grup mengikuti LX-DEC-032. Perubahannya: grup Personal pindah ke menu akun. Register keputusan diperbarui pada PR yang sama.
- Alamat lama tetap berfungsi. `/management` dan `/superadmin` tetap memeriksa hak akses, lalu mengarahkan ke `/dashboard`.
- Halaman utama modul tidak lagi punya tautan "Kembali ke ringkasan"; menu kiri sudah menunjukkan posisi. Halaman detail tetap punya tautan kembali.
- Penyuntingan profil pengurus masih tersedia di Akun (Superadmin) dan Pengurus. Isinya tidak identik, jadi penyatuannya diputuskan pada Tahap 4.

### Menu kiri

- Rail menempel di tepi kiri, setinggi layar di bawah header, bergaris kanan, tanpa kotak melayang. Lebar 192px pada tablet dan 256px pada desktop. Semua modul terlihat tanpa menggulir pada tinggi layar 768px, sehingga grup tidak perlu dibuka-tutup.
- Ikon dipertahankan. Nomor 01–09 dari referensi tidak dipakai.

### Header

- Satu baris: logo LX asli, nama LX NEXUS, role, View As, tema, dan akun. Teks "ASTRA-CORE" dihapus.
- Tautan cepat dari referensi tidak ditambahkan karena mengulang menu kiri.
- Dropdown divisi diganti deretan tombol All / Warfare / Detonation / Operation di baris kedua. Baris ini hanya tampil di `/management/scrims` dan `/management/scrims/records`, yang belum punya filter divisi sendiri. `/scrims` dan `/battle-records` tetap memakai filter di dalam halamannya, supaya tidak ada dua filter yang sama.
- Perilaku filter tetap: parameter `division` berubah, `page` dan `match` direset, parameter lain dipertahankan, dan pilihan terakhir terbawa di antara keempat halaman yang mendukung filter. Tombol tidak memuat angka kuota.
- Banner View As kuning, mode baca-saja, dan penyamaran identitas tetap (LX-DEC-033, 034).

### HP

- Navigasi bawah Lobby / Scrim / Jadwal / Roster / Menu dan laci menu dipertahankan. Header HP referensi tidak diikuti karena isinya bertumpuk.
- Tombol divisi dapat digeser horizontal di dalam barisnya; halaman tidak boleh ikut bergeser. Filter di laci dihapus karena tombol sudah terlihat di halaman terkait.

### Warna dan permukaan

- Mode gelap: kanvas `#020612`, panel `#090b10`, permukaan terangkat `#111625`, garis kartu `rgb(148 163 184 / 14%)`. Emas `#d4af37` hanya untuk tombol utama. Cyan `#22d3ee` hanya untuk posisi aktif, fokus, tautan, dan hitung mundur.
- Token diganti hanya di dalam `.lx-nexus-shell`, sehingga website publik tidak berubah. Input memakai garis yang lebih kuat daripada kartu agar tetap terlihat.
- Aksen sudut hanya pada panel pertandingan berikutnya. Mode terang memakai susunan yang sama dengan token terang sekarang.
- Preset "Nexus Classic", tombol SIMULASI, label portal, dan nomor versi dari referensi dibuang. Info rilis tetap khusus Superadmin (LX-DEC-011).

### Arah unslop

- **Produk.** Ruang kerja LX untuk menjadwalkan scrim, memastikan pemain hadir, dan mencatat hasil Delta Force.
- **Karakter.** Taktis, tegas, tenang.
- **Dunia.** Ruang briefing sebelum pertandingan: papan skor, daftar pemain, jam.
- **Momen.** Panel pertandingan berikutnya. Hanya bagian ini yang boleh menonjol.
- **Ciri khas.** Sudut bidik di panel itu, tidak dipakai di tempat lain.

Tanda yang ditemukan dan diperbaiki di kerangka dan Lobby:

- Kisi cyan dan dua cahaya radial di latar: dihapus.
- Gradasi cyan-emas pada menu aktif dan gradasi biru pada panel: menjadi permukaan polos.
- Label kapital renggang seperti "NEXT MATCH" dan "DAILY BRIEFING": menjadi huruf biasa.
- Emas dan cyan bersaing di setiap kartu: masing-masing mendapat satu peran.
- Judul tebal 800: menjadi 500–600. Huruf mono hanya untuk jam dan angka.
- "Selamat datang, …" dan "Command Hub": judul menjadi "Lobby", dengan tanggal hari ini dalam WIB.
- Jarak dan radius mengikuti kelipatan 4; kartu 12px, tombol 8px.

Logo, font Instrument Sans, warna emas LX, dan isi halaman dipertahankan. Tidak ada gambar baru.

## Lobby

```text
Lobby                                              [Request Scrim]
Sabtu, 26 Desember 2026 WIB
+--------------------------------------------------------------+
| Pertandingan berikutnya · Divisi · seri · status              |
| [LX] Tim LX            02:14:35                    Lawan      |
| Open Room 20:00 WIB · Start Game 20:15 WIB                    |
| RSVP: IN n  TENTATIVE n  OUT n              [Detail jadwal]   |
+--------------------------------------------------------------+
Member n · Tim n · Pertandingan n · Mendatang n · WR gabungan —
[ Warfare          ] [ Detonation       ] [ Operation         ]
[ Perlu ditindak (admin)                ] [ Hasil terbaru     ]
[ Agenda: mendatang | 7 hari terakhir   ] [ Tim saya / Roster ]
```

Jam dan angka dalam sketsa hanya menunjukkan posisi.

1. **Pertandingan berikutnya.** Susunan LX, hitung mundur, lawan. Data, urutan, dan isi `nextMatch` yang ada tetap dipakai. Tanpa Start Game tampil "Jam belum ditentukan"; setelah lewat tampil "Waktu mulai tercapai". Tanpa pertandingan, hero menjadi ringkas dengan teks kosong yang ada dan dua tautan.
2. **RSVP di hero (tambahan).** Memakai komponen `LiveRsvp` dan endpoint yang ada. Aturan tampil sama dengan Scrim Center: pertandingan CONFIRMED, agenda confirmed, sebelum batas RSVP dan sebelum selesai, pengguna boleh melihat, skema siap, dan bukan View As. Selain itu blok RSVP tidak tampil. Logika kelayakan dan hitungan dipindahkan ke satu tempat yang dipakai Lobby dan Scrim Center, bukan disalin. Data dimuat ulang tiap 15 detik hanya ketika RSVP tampil dan tab terlihat (LX-DEC-031).
3. **Ringkasan.** Empat KPI menjadi satu baris tipis. WR gabungan Warfare dan Detonation masuk baris ini, dihitung oleh `winRate` yang ada.
4. **Kartu divisi.** Nama, jumlah tim, starter dan cadangan dari kuota sistem, bar terisi, dan W-L-D. Warfare/Detonation menampilkan WR; Operation menampilkan poin dan peringkat terbaik (LX-DEC-044). Kartu membuka Battle Records dengan divisi terkait. Bar diberi label "Roster terisi", bukan kesiapan pertandingan (LX-DEC-036).
5. **Perlu ditindak (admin).** Menggantikan aksi cepat. Isinya jumlah negosiasi terbuka dan pemain aktif tanpa divisi, masing-masing membuka tempat kerjanya. Kosong: "Tidak ada tugas menunggu". Tombol Request Scrim ada di judul halaman, hanya untuk admin. Member tidak melihat panel ini; Hasil terbaru memakai lebar penuh.
6. **Hasil terbaru (tambahan).** Maksimal tiga hasil final dari perhitungan Battle Records yang sama: lawan, divisi, tanggal, dan skor. Operation menampilkan poin. Tautan "Lihat semua" menuju Battle Records. Kosong: "Belum ada hasil final."
7. **Agenda.** Agenda mendatang dan aktivitas 7 hari terakhir digabung dalam satu panel dengan dua tab. Jumlah agenda 7 hari dari Daily Briefing masuk judul panel.
8. **Tim saya / Roster.** Member yang punya tim melihat timnya; lainnya melihat jumlah roster aktif dan yang tampil publik. Admin juga melihat jumlah Competitive, Casual, dan Trial dari halaman Management lama. Status rekrutmen dari Daily Briefing pindah ke panel ini. Panel Daily Briefing terpisah dihapus tanpa kehilangan informasinya.

Di HP, urutannya sama dalam satu kolom.

## Batas teknis

- Perubahan server: `DashboardController`, `ScrimOverviewController`, satu kelas bersama untuk RSVP, tujuan setelah View As, dan pengalihan dua beranda lama. Props baru: `nextMatch.rsvp`, `recentResults`, `pendingWork`, dan `pathways`. Dua yang terakhir hanya dikirim kepada admin yang lolos pemeriksaan keamanan. Prop lama tetap.
- `ScrimRsvpController` tidak diubah; server tetap memeriksa ulang syarat saat jawaban dikirim.
- Props Lobby dihitung hanya saat diminta, supaya pembaruan RSVP 15 detik tidak menghitung ulang seluruh riwayat pertandingan.
- `recentResults` memakai `battleData`, tetap satu pembacaan untuk statistik dan hasil. Aturan hasil final tidak disalin.
- Bila tabel belum tersedia, Lobby tetap terbuka dengan keadaan kosong.
- Svelte Runes. Animasi hanya transisi CSS ringan dan mati pada `prefers-reduced-motion`.
- Komponen judul halaman dibuat agar dapat dipakai ulang di tahap berikutnya, tetapi Tahap 1 hanya memasangnya di Lobby.

## Verifikasi

- Pest: RSVP Lobby muncul/hilang untuk setiap syarat, View As tanpa RSVP, hasil terbaru hanya yang final dan maksimal tiga, Operation tanpa WR, dan tidak ada data pribadi di props.
- Tes menu diperbarui ke peta modul: setiap halaman lama menandai tepat satu modul aktif, dan tidak ada tujuan ganda.
- QA browser: tiga role; gelap dan terang; 390, 768, 1024, dan 1440px; tanpa geser horizontal; target sentuh minimal 44px; keyboard; View As; reduced motion.
- Tangkapan layar Lobby kosong dan berisi (basis data uji sekali pakai) diperlihatkan kepada owner di samping referensi sebelum meminta merge.
- `npm run build`, `php artisan test`, Pint, lalu aset `lx-build` dari CI sesuai alur rilis. Merge dan deploy masing-masing memerlukan persetujuan owner.

## Tahap berikutnya

Tahap 2 Scrim Center dan Battle Records; Tahap 3 Roster dan Media; Tahap 4 Kalender, Impor, Konten Publik, dan System. Setiap tahap punya desain dan persetujuan sendiri.

## Diserahkan kepada pelaksana

Jarak, ukuran huruf, pemecahan komponen, dan nama kelas CSS, selama kontrak di atas terpenuhi.
