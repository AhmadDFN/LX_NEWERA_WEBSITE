# Brainstorming: Materi TBX lama yang bisa dikembangkan di web LX

> **Status:** Daftar ide untuk dibahas. Belum ada konten yang dipasang ke landing, belum coding.
> **Konteks dikonfirmasi user:** TBX adalah nama Luxury Elite sebelum rebranding; pencapaian lama dapat dipandang sebagai bagian sejarah LX.
> **Sumber peninjauan:** https://tbxfams.my.id/ dan halaman publik Team, Schedule, Result.
> **Prinsip:** ambil ide yang relevan, lalu susun ulang dengan gaya visual dan kata-kata LX sendiri. Temuan berikut adalah catatan dari situs TBX yang ditinjau, belum diverifikasi independen. Jangan anggap konten lama masih berlaku/akurat atau siap dipublikasikan tanpa cek dan konfirmasi user.

## Arah landing dan navigasi LX dari brainstorming

User menjelaskan tujuan web: bukan promosi saja, tetapi “satu paket” untuk informasi clan, rekrutmen lewat form, roster/anggota, sponsor, prestasi, dan kemudian fungsi manajemen komunitas.

### Bagian landing yang user setujui sebagai wajib
- Logo LX.
- Kata-kata/hero untuk menjelaskan identitas LX (copy final belum diberikan).
- Roster.
- Upcoming event.
- Sponsor.
- Prestasi.
- Tombol Rekrutmen menjadi CTA landing; form dibuka hanya saat pendaftaran sedang open.

### Tombol Rekrutmen — keputusan brainstorming
- Saat opreq/rekrutmen **open**: tombol dapat diklik dan membuka form resmi.
- Saat opreq/rekrutmen **tidak open**: tombol tidak dapat diklik dan menampilkan **“Coming Soon”**.
- Status harus dapat diubah pengurus (detail pengaturan admin masih masuk desain fase rekrutmen); jangan mengandalkan status hardcoded.

### Halaman anggota — keputusan yang sudah dibahas
Nama halaman: **Roster**. Kategori yang diminta:
1. **Management** — pengurus saja; dapat menampilkan jabatan seperti Founder.
2. **Warfare**
3. **Detonation**
4. **Operation**
5. **Casual**
6. **All Members** — semua orang, termasuk pengurus; tiap anggota muncul satu kali di daftar ini.

Jabatan hanya untuk pengurus. Anggota lain ditampilkan tanpa jabatan. Satu pemain boleh berada di beberapa divisi kompetitif; dalam satu divisi yang sama ia hanya boleh ditempatkan pada satu team aktif. Lintas divisi boleh memiliki penempatan/team berbeda.

User menetapkan syarat komunitas **18+**; anggota yang ada saat ini disebut berusia **21+**. Data Ladies adalah penanda internal untuk memilah anggota, bukan syarat/larangan ikut competitive. Anggota Ladies dapat casual atau competitive; penerimaan ke competitive berdasarkan kemampuan dan aturan roster yang sama. Divisi competitive khusus Ladies mungkin dibutuhkan di masa depan, tetapi belum ditetapkan dan harus dibahas sebagai fase terpisah.

User mengusulkan verifikasi Ladies melalui video call oleh admin perempuan untuk mencegah penyamaran identitas dan menyatakan akan memakai formulir persetujuan resmi bertanda tangan digital. Sebelum implementasi, tentukan petugas yang boleh melihat status, data minimum, masa simpan formulir, proses keberatan/perubahan status. Rekomendasi privasi: jangan merekam VC atau menyimpan dokumen/foto sensitif tambahan; batasi akses ke formulir dan catat hanya status verifikasi serta informasi audit minimum.

Roster publik menampilkan nama/IGN dan foto sesuai arahan user. User menyatakan semua anggota berusia 21+; nama/foto tetap memerlukan persetujuan publikasi yang jelas. Data internal seperti UID, provinsi/kota, role, status kompetitif, team/squad, dan spesialisasi kendaraan tidak ditampilkan publik. Jangan tampilkan kontak pribadi.

### Data profil dan kompetitif — catatan awal
- Data profil yang disebut: provinsi dan kota (tanpa alamat lengkap), role utama dan satu atau lebih role sekunder Delta Force. UID disimpan sebagai ID akun yang terikat ke game, bukan kolom global; saat ini UID Delta Force dan game lain dapat memiliki ID tersendiri. Pilihan role Delta Force: **Assault, Engineer, Medic, Recon**; satu role utama dan role sekunder jamak.
- Profil juga menyimpan penanda Vehicle User serta spesialisasi kendaraan bila Vehicle User aktif.
- Spesialisasi kendaraan Delta Force: Lav G, Lav AA, FSV, MBT, LT, Amfiby, Assault Boat, Jet, Helicopter. Dapat memilih lebih dari satu.
- Status anggota umum: Aktif atau Nonaktif; Nonaktif berarti sudah keluar dari LX.
- Status competitive terpisah: On/Off. Jika On, divisi Deto, WF, OPS dapat dipilih lebih dari satu.
- Pada tiap penempatan divisi: pilih team dan status roster utama/cadangan. Warfare juga memiliki data squad khusus.
- Game yang digunakan saat ini adalah Delta Force. Jika LX menambah game, role, mode/divisi, kendaraan, squad, team, dan aturan kapasitas perlu ditentukan sesuai game—jangan menganggap atribut Delta Force berlaku umum.
- Format role utama/sekunder, UID, lokasi, dan keanggotaan team masih harus dirinci sebelum template Excel/form ditetapkan.

### Kandidat bagian tambahan (usulan, belum disetujui)
- Ringkasan divisi Competitive/Casual/Trial.
- History/match result sebagai arsip, jangan campur dengan upcoming event.
- Tautan Discord/sosial LX aktif.
- Statistik ringkas hanya jika berasal dari data terverifikasi (mis. jumlah roster aktif, capaian kompetisi).

## Temuan dari situs TBX

User mengonfirmasi bahwa TBX adalah nama lama Luxury Elite sebelum rebranding; pencapaian periode TBX boleh dipertimbangkan sebagai sejarah/prestasi LX. Jika dipilih, beri konteks periode dan sumber.

## DFNC Season 2 — Liquipedia

**Sumber:** [Delta Force National Championship Season 2 — Mobile Warfare](https://liquipedia.net/deltaforce/Delta_Force_National_Championship/2026/Season_2/Mobile/Warfare) dan [Group Stage](https://liquipedia.net/deltaforce/Delta_Force_National_Championship/2026/Season_2/Mobile/Warfare/Group_Stage). Halaman Liquipedia ditinjau melalui ekstraksi dan hasil pencarian web; akses browser interaktif terhalang verifikasi manusia.

**Fakta yang tercantum:**
- Event online Indonesia, diselenggarakan Garena Indonesia, Team Jade, dan UPoint.ID; tercatat 25 April–10 Mei 2026, 16 tim, prize pool Rp20.000.000 IDR, mode Mobile Warfare, Liquipedia B-Tier.
- Luxury Elite tampil di Group D.
- Hasil grup yang ditampilkan: LX 0–2 Toxido Amity (25 Apr), 1–1 Dominator SVS (26 Apr), 1–1 Akatsuki X Valhalla (2 Mei).
- Rekap grup menampilkan LX pada urutan ke-3 dengan catatan 0–2–1, map 2–4, 2 poin. Format grup adalah single round robin BO2; empat tim teratas lanjut ke playoff. LX tidak termasuk tim yang lolos playoff menurut tabel grup tersebut.

**Cara menyajikan yang disarankan:**
- Kandidat kartu prestasi/rekam jejak: **“Peserta — DFNC Season 2: Mobile Warfare (2026)”**, bukan “juara” atau “finalis”.
- Tambahkan hasil grup hanya jika memang ingin menunjukkan perjalanan kompetisi; pilihan lebih ringkas: “Berkompetisi di DFNC S2 Mobile Warfare — Group D.”
- Cantumkan tautan sumber Liquipedia (atribusi), tanggal/tahun, dan label mode **Mobile Warfare** agar tidak tertukar dengan mode/platform lain.
- Sebelum publikasi, cocokkan nama tim, hasil dan platform dengan bukti/tim LX; Liquipedia adalah sumber sekunder yang dapat berubah. Jangan menampilkan roster/lineup pemain secara otomatis dari halaman turnamen.

**Batas klaim:** sumber mendukung partisipasi dan hasil group stage di atas. Tidak mendukung klaim LX lolos playoff atau meraih placement juara pada event ini.
- Homepage memperkenalkan **TBX FAMS** sebagai komunitas Delta Force.
- Ada dua kategori komunitas: **Competitive** dan **Casual**.
- Situs mencantumkan “30+ Members” pada bagian Competitive.
- Ada bagian **Achievement History** dengan 3 item:
  1. 27 Agustus 2025 — “Championship Victory!”; deskripsi menyatakan TBX meraih juara dalam turnamen nasional, namun nama turnamen tidak jelas dari teks homepage.
  2. 17 Agustus 2025 — “SSS 1 St Place!”; deskripsi menyebut Squad SSS meraih juara 1 di Tournament Squad Merdeka with 5 KAGE.
  3. 2 Juli 2025 — “Runner Up”; deskripsi menyebut Squad SSS runner-up di Tournament Zoids.
- Homepage dan halaman result mencatat beberapa hasil scrim Desember 2025. Contoh hasil yang sama di kedua tempat: TBX 4–0 G2C (19 Des), 4–0 DOPE (20 Des), 3–0 DINO (21 Des). Halaman result juga menampilkan kekalahan/seri dan beberapa hasil belum selesai.
- Halaman Team menampilkan IGN, level, dan role/class pemain. Ada nilai berulang dan terlihat anomali data; bukan sumber roster LX terkini yang siap diimpor.
- Halaman Schedule menampilkan jadwal lawan, jam, format 20v20, dan map untuk Desember 2025; semua sudah lampau.
- Homepage memiliki bagian Sponsor dan tautan Discord/Instagram/TikTok.

## Rekomendasi kandidat untuk Luxury Elite

### A. Legacy TBX → Luxury Elite — prioritas tinggi
- Satu narasi singkat bahwa TBX adalah nama lama Luxury Elite dan perjalanan komunitas berlanjut setelah rebranding.
- Bisa memakai timeline sederhana: era TBX → rebranding → fokus LX saat ini.
- Minta user memberi tahun/tanggal rebranding dan kalimat sejarah resmi agar tidak mengarang detail.
- Bagian ini adalah **konten sejarah**, bukan klaim bahwa website LX telah diubah.

### B. Achievement / Hall of Fame — prioritas tinggi
- Ambil 2–3 capaian lama terpilih dari daftar TBX, bukan seluruh feed.
- Cantumkan tahun/tanggal, event, divisi/squad, placement, dan bukti bila tersedia.
- Beri label sejarah yang jelas, contohnya “Legacy TBX / sebelum rebranding”, agar tidak membingungkan dengan pencapaian LX setelah rebranding.
- Tiga klaim di homepage lama perlu detail tambahan/konfirmasi user sebelum dimasukkan ke situs publik; jangan menebak nama event atau squad.
- Sertifikat/foto tidak diunduh atau dipakai otomatis. User perlu memilih dan menyediakan file/aset yang disetujui.

### C. Kompetitif + komunitas Casual — prioritas menengah
- Ide dua jalur komunitas dari TBX cocok dengan visi LX: **competitive** dan **casual**, ditambah **trial** sebagai jalur anggota casual yang mencoba masuk competitive.
- Landing dapat menjelaskan perbedaan/tujuan tiap jalur dan CTA yang sesuai, setelah aturan penerimaan dan deskripsi resmi dikonfirmasi.
- Jangan menampilkan “30+ Members” sebagai angka saat ini; itu klaim lama. Ganti dengan hitungan roster aktif dari data LX atau hilangkan.

### D. Match history / hasil scrim — prioritas menengah
- Jadikan arsip hasil scrim sebagai rekam jejak, bukan jadwal aktif.
- Pertimbangkan ringkasan sederhana atau beberapa pertandingan pilihan; hindari menampilkan semua hasil lama bila tidak menambah konteks.
- Pastikan lawan, skor, tanggal, game mode, dan apakah skor map atau skor seri benar. Catat data belum pasti sebagai kosong, jangan dilengkapi dengan tebakan.
- Tentukan bersama user mana hasil yang boleh publik; lineup, chat, kontak dan data internal tidak ikut dipublikasikan.

### E. Schedule & availability — ide fitur, bukan migrasi jadwal lama
- Struktur jadwal lama menunjukkan nilai informasi yang berguna untuk lawan: tanggal, jam WIB, lawan, format, map.
- Jadwal Desember 2025 tidak boleh dianggap sebagai availability masa kini. Gunakan fitur schedule LX yang datanya baru.
- Informasi availability publik LX sudah disepakati secara umum; rincian yang boleh tampil (slot available saja atau status lain, tanggal/jam, dan cara lawan menghubungi LX) masih terbuka di `TODO_PLATFORM.md`.

### F. Roster publik — bangun dari data LX yang sah/terkini
- Halaman lama punya ide list pemain, level, spesialisasi; namun ada duplikasi/anomali data.
- Jangan impor atau menyalin IGN, level, foto, atau role pemain TBX secara massal. Buat roster LX dari template/data yang user kirim dan anggota yang setuju ditampilkan.
- Untuk anggota di bawah 18 tahun, jadikan publikasi identitas/foto **opt-in**: minta persetujuan jelas dari anggota dan persetujuan orang tua/wali sebelum menampilkan. Bila izin belum ada, jangan publikasikan foto atau identitas yang bisa mengarah ke orangnya.
- Jangan menampilkan nama legal, kontak pribadi, lokasi, jadwal personal, lineup masa depan, atau gabungan detail yang memudahkan orang asing mengidentifikasi/melacak anggota muda. Availability publik harus berupa informasi tingkat tim, bukan kebiasaan atau rutinitas seorang pemain.
- Hasil pertandingan atau sertifikat yang menampilkan nama/foto pemain muda juga perlu ditinjau dan disunting/di-crop bila perlu sebelum publikasi.
- Terapkan prinsip yang sama bagi semua anggota: kumpulkan data sesedikit mungkin, jelaskan di mana akan tampil, dan sediakan cara meminta penghapusan.

### G. Sponsor & komunitas
- Bagian sponsor dapat dipertahankan jika sponsor masih aktif dan logo/penyebutan disetujui.
- Tautan komunitas dapat diperbarui ke Discord dan kanal sosial resmi LX; jangan teruskan link TBX bila sudah usang.

## Susunan landing yang disarankan (konsep, belum disetujui)

1. Hero LX dan CTA gabung/rekrutmen.
2. Siapa Luxury Elite sekarang: fokus Competitive, Casual, Trial.
3. Roster aktif LX (data terkini + izin publikasi).
4. Legacy / sejarah TBX → LX (ringkas).
5. Achievement terpilih dengan bukti dan label periode.
6. Hasil/scrim terkini dari sistem LX; arsip TBX terpisah dan hanya bila berguna.
7. Jadwal availability publik dari data aktif LX.
8. Sponsor dan tautan komunitas (yang masih aktif).

Urutan ini usulan untuk didiskusikan; jangan memindahkan bagian landing sebelum user menyetujui desain.

## Pertanyaan untuk dilengkapi user

- [ ] Tahun/tanggal rebranding TBX menjadi Luxury Elite dan narasi sejarah yang ingin disampaikan.
- [ ] Nama resmi turnamen nasional pada 27 Agustus 2025; tim/squad/divisi; placement final.
- [ ] Konfirmasi detail dua prestasi Squad SSS: nama event, tanggal, lawan/penyelenggara jika ingin disebut, dan placement.
- [ ] Prestasi mana yang dipilih untuk landing (maksimal 2–3) dan apakah ada sertifikat/foto resmi yang akan disediakan.
- [ ] Hasil scrim TBX mana yang ingin dijadikan arsip, atau cukup prestasi turnamen saja.
- [ ] Apakah deskripsi Competitive/Casual lama masih mewakili LX; bagaimana Trial dijelaskan.
- [ ] Apakah sponsor/tautan komunitas lama masih aktif dan boleh ditampilkan.
- [ ] Roster, foto, nickname, class, dan izin publikasi roster LX terkini.
- [ ] Detail availability publik yang boleh dilihat tim lawan.

## Batas pekerjaan saat ini

- Ini hanya brainstorming dan pencatatan opsi.
- Tidak mengunduh aset, memindahkan data, mengubah landing, atau melakukan coding.
- Eksekusi landing menunggu user memanggil fase tersebut dan menyetujui desainnya.
