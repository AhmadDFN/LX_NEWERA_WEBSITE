# LX NEXUS — Master UI/UX Design Brief & Mockup Prompt

> **Luxury Elite | Member Command Hub & Competitive Operations**  
> Versi dokumen: 1.0 · 9 Desember 2026 · Status: konsep visual disetujui, detail rancangan untuk review.  
> Tahap: **DESIGN ONLY — NO CODING, NO DEPLOYMENT**  
> Target: desktop web, tablet dan mobile web. Bahasa utama: Indonesia; nama modul gaming dalam bahasa Inggris.

## 0. Cara menggunakan dokumen

Dokumen ini menjadi acuan tunggal untuk merancang ulang dashboard Luxury Elite (LX), bukan instruksi untuk mengubah website saat ini. Gunakan bersama dua gambar mockup yang telah disetujui owner. Bagian 1–16 merupakan spesifikasi desain; bagian 17 merupakan master prompt yang bisa diberikan kepada AI designer; bagian 18 adalah checklist penerimaan mockup.

**Arah utama yang telah disetujui:** LX NEXUS, dengan Lobby bergaya game launcher dan Scrim Center bergaya tactical command room. Detail ukuran, desain mobile, struktur navigasi turunan, dan fase di bawah ini merupakan usulan desain yang harus diuji secara visual sebelum dianggap final. Persetujuan terhadap gambar tidak berarti persetujuan otomatis terhadap seluruh data, logo, fungsi atau angka yang digambarkan di dalam gambar tersebut.

### Referensi visual primer — dua mockup yang disetujui

| ID | File | Karakter visual yang dipertahankan |
|---|---|---|
| REF-01 | `luxury_elite_command_hub.png` | Lobby dengan latar markas sinematik, tujuh tile horizontal, judul welcome besar, Next Match, Daily Briefing, Roster Status dan Recent Activity. |
| REF-02 | `luxury_elite_scrim_command_center.png` | Scrim Center dengan navigasi global yang sama, submenu kontekstual di kiri, tiga pilihan divisi berwarna, banner versus besar, strip metadata dan tiga panel ringkasan. |

![REF-01 — LX NEXUS Lobby](luxury_elite_command_hub.png)

![REF-02 — LX NEXUS Scrim Center](luxury_elite_scrim_command_center.png)

Kedua referensi merupakan **concept art**, bukan screenshot website yang berfungsi atau data resmi. File gambar harus tersedia bersama dokumen agar preview Markdown dapat dirender.

### Referensi sekunder — prinsip, bukan salinan

- PlayStation 5: fokus tile horizontal, background yang berubah menurut konteks, prioritas satu konten utama dan akses cepat. Referensi awal: [Sony PS5 Design Story](https://www.sony.com/en/SonyInfo/design/stories/PS5/).
- XrossMediaBar (XMB): kategori horizontal dan submenu vertikal kontekstual; keteraturan navigasi tanpa sidebar global panjang.
- Delta Force: atmosfer tactical lobby, pemilihan mode dengan identitas visual kuat, informasi pertandingan yang mudah dipindai.
- Identitas LX: navy, black, gold, cyan, logo asli Luxury Elite dan tagline **Precision is Our Luxury**.

Jangan menyalin UI PlayStation secara pixel-for-pixel, memakai merek PlayStation sebagai identitas LX, atau menganggap artwork game bebas digunakan. Referensi eksternal ini berasal dari pembahasan sebelumnya; dokumen tidak mengklaim riset lisensi baru.

---

## 1. Product vision

### 1.1 Masalah desain dashboard sebelumnya

Dashboard yang live menggunakan struktur workspace administratif dengan sidebar panjang, kartu informasi dan formulir standar. Walaupun fungsional, pengalaman tersebut belum mencerminkan identitas gaming Luxury Elite. Owner menginginkan navigasi seperti memilih mode atau menu dalam game, bukan aplikasi admin perusahaan.

### 1.2 Target pengalaman

Ketika masuk, member merasa membuka markas digital LX. Pemilihan menu harus memberi konteks dan suasana yang khas tanpa memperlambat pekerjaan. Ketika melakukan pekerjaan administratif, antarmuka beralih ke workspace yang tenang, padat secukupnya dan mudah digunakan.

Prinsip desain:

1. **Game lobby first:** tile menu global, hero scene, satu focal point utama.
2. **Operations ready:** jadwal, pencarian, tabel, edit dan simpan tetap efisien.
3. **Premium, not noisy:** gold untuk hierarki; cyan untuk aksen; efek glow terkontrol.
4. **Contextual navigation:** submenu hanya muncul untuk modul aktif.
5. **Data trustworthy:** tidak ada angka, status, rank atau hasil buatan yang terlihat seperti data real.
6. **Access by role:** pilihan menu dan tindakan konsisten dengan otorisasi, tidak hanya menyembunyikan tombol.
7. **Mobile native-feeling:** bukan desktop yang diperkecil.
8. **Performance conscious:** artwork dekoratif tidak boleh menjadi syarat untuk mengakses fungsi.

### 1.3 Batas tahap ini

- Rancang seluruh visual, flow dan state; jangan menulis kode aplikasi, migration, API, atau mengubah source production.
- Jangan mengubah database, membuat scrim nyata, mengirim webhook, mendaftarkan slash command, melakukan merge atau deploy.
- Dashboard production yang baru dirilis tetap berjalan. Calendar V1 tetap dipertahankan. Bug dropdown divisi yang terlihat kosong merupakan pekerjaan hotfix terpisah; jangan anggap selesai karena mockup menggambarkan dropdown terisi.
- Scrim Center V2, Battle Records, Media Vault dan manual Discord merupakan cakupan rancangan. Ketersediaan runtime masing-masing harus diverifikasi di tahap implementasi.
- Jangan membuat sistem XP, level, rank, achievement atau presence real-time hanya karena tampil di concept art.

---

## 2. Visual language — LX NEXUS

### 2.1 Art direction

**Lobby:** pangkalan LX malam/dusk, pegunungan, hangar, lampu amber, silhouette tactical operator dan identitas LX. Komposisi luas, foreground minimal, title di area dengan kontras tinggi. Artwork menjadi penguat suasana, bukan objek yang harus dibaca.

**Scrim Center:** ruang komando futuristik dengan meja peta holografis, layar intelijen, lampu biru dan amber; panel kerja tetap gelap dan cukup opak. Prioritas pandangan: divisi → pertandingan utama → aksi → jadwal/hasil/negosiasi.

**Modul lain:** Roster = squad staging/hangar; Battle Records = intelligence room; Media Vault = archive wall; Command Center = operations desk; System = equipment/control terminal. Tema turunan harus terlihat sebagai satu keluarga, bukan tujuh website berbeda.

### 2.2 Warna desain (usulan token, bukan kode)

| Token | Nilai awal | Fungsi |
|---|---|---|
| Canvas | `#070D16` | Latar gelap utama |
| Navy base | `#0B1624` | Latar modul / fallback artwork |
| Surface | `#111F30` | Kartu dan panel |
| Surface raised | `#192B3C` | Dialog, dropdown, panel fokus |
| Border | `#34485A` | Garis pemisah tipis |
| Gold primary | `#E9BA59` | Menu aktif, judul penting, CTA utama |
| Gold highlight | `#FFE1A0` | Highlight kecil, bukan warna seluruh layar |
| Cyan secondary | `#44D9F2` | Fokus alternatif, data/indikator teknis |
| Text primary | `#F3F6FA` | Isi utama |
| Text secondary | `#B7C5D3` | Label pendukung |
| Text muted | `#91A2B5` | Metadata, tetap harus terbaca |
| Warfare | `#22C55E` | Identitas mode hijau |
| Detonation | `#EF4444` | Identitas mode merah |
| Operation | `#3B82F6` | Identitas mode biru |
| Warning | `#F5B942` | Perhatian/negosiasi/konflik |
| Neutral | `#94A3B8` | Pending, unknown, inactive |
| Danger | `#F87171` | Error/tindakan destruktif |

Warna divisi **bukan** warna status. Contoh: kartu Warfare beraksen hijau dengan label status NEGOTIABLE berwarna amber. Gunakan label, ikon dan bentuk selain warna. Teks normal minimal kontras 4.5:1; teks besar minimal 3:1; indikator fokus dan batas kontrol penting minimal 3:1 terhadap area sekitarnya. Nilai tersebut adalah target desain aksesibilitas, harus divalidasi terhadap komposisi aktual.

### 2.3 Tipografi

- Heading hero: condensed / geometric gaming display yang tegas, sedikit italic bila cocok. Gold atau putih, tidak semua huruf menggunakan efek metalik. Usulan ukuran desktop 48–72 px, mobile 28–38 px.
- Judul modul: 28–40 px desktop, 22–28 px mobile.
- Judul kartu: 16–22 px; label penting 14–16 px; isi 14–16 px.
- Metadata minimum usulan 12 px, jangan gunakan font kecil berlebihan seperti concept art.
- Gunakan font sans-serif yang sudah tersedia atau berlisensi. Huruf angka untuk waktu, skor dan tabel harus mudah dibedakan. Tabular numerals untuk data.
- Uppercase untuk heading pendek, badge dan menu; gunakan sentence case untuk kalimat, formulir, pesan error.
- Hindari font military stencil untuk paragraf, input dan data yang padat.

### 2.4 Shape, depth, lighting

- Tile global: bentuk trapesium/chamfer (sudut miring), ikon sederhana diikuti label yang terbaca.
- Panel hero: chamfer 8–14 px visual, border tipis, gold edge pada focal point.
- Workspace: panel radius kecil 6–12 px, border tenang; tabel dan input tidak harus mengikuti semua efek chamfer.
- Shadow/glow hanya pada menu fokus, CTA dan highlight penting. Gold glow kecil dan tidak menutupi tulisan.
- Gunakan overlay navy/black sekitar 65–85% di belakang area data sebagai titik awal, sesuaikan berdasarkan gambar.
- Jangan membuat glass transparan ekstrem, garis diagonal di setiap elemen, atau efek neon yang menyaingi konten.
- Ikon dari satu keluarga visual, konsisten ketebalan, dengan label untuk aksi penting. Gunakan ikon asli/berlisensi; tidak mengambil logo lawan dari mockup sebagai logo resmi.

### 2.5 Light mode dan low-effects mode

Dark cinematic adalah showcase utama, bukan alasan menghilangkan preferensi tema lama. Rancang dua turunan:

- **Light:** surface off-white, teks navy gelap, gold yang lebih tua, artwork sebagai strip/hero yang dibatasi. Kontras dan status diuji ulang.
- **Low-effects / reduced motion:** fallback navy datar atau gambar statis, tanpa parallax, animated glow, blur berat atau animasi kontinu. Semua navigasi dan fungsi tetap tersedia.

---

## 3. Layout system & navigasi global

### 3.1 Desktop shell

Urutan layar (bukan ukuran final):

```text
┌────────────────────────────────────────────────────────────────┐
│ LX LOGO | LX NEXUS             Quick controls | Avatar | Role │
├────────────────────────────────────────────────────────────────┤
│ LOBBY | SCRIM CENTER | ROSTER | RECORDS | MEDIA | COMMAND | SYSTEM │
├────────────────────────────────────────────────────────────────┤
│ Contextual workspace / hero                                    │
│                                                                │
│ [submenu bila dibutuhkan] [konten utama dan aksi kontekstual]   │
│                                                                │
├────────────────────────────────────────────────────────────────┤
│ Optional footer / build / shortcut hints                       │
└────────────────────────────────────────────────────────────────┘
```

- Header global 56–72 px, tile strip sekitar 64–88 px, margin luar 24–40 px, gap 12–16 px; uji pada layar 1366×768 dan 1920×1080.
- Desktop grid 12 kolom. Lobby: 5–6 kolom Next Match, 6–7 kolom ringkasan kanan. Scrim overview: submenu sekitar 200–240 px dan main area fleksibel.
- Tile tidak boleh membuat halaman horizontal overflow. Pada layar sempit, prioritaskan scroll strip atau menu overflow yang bisa digunakan dengan keyboard.
- Header boleh sticky jika tidak menutupi konten/fokus. Tidak perlu mengunci layar 100vh. Halaman dengan form dan tabel harus dapat scroll vertikal secara normal.
- Jangan membuat sidebar global permanen. Submenu Scrim Center/Command Center boleh tetap tampil dalam modul aktif agar pengguna dapat berpindah fungsi dengan cepat.

### 3.2 Menu utama

| Menu | Tujuan | Submenu atau konten |
|---|---|---|
| Lobby | Beranda member | Next Match, Daily Briefing, roster summary, activity |
| Scrim Center | Competitive operations | Overview, Negotiation, Schedule, Results, Map Library |
| Roster | Keanggotaan & tim | Divisions, Squads/Teams, Members, profile detail |
| Battle Records | Histori performa | Match History, statistics, filters, match detail |
| Media Vault | Arsip bukti dan VOD | Screenshots, VOD links, match grouping |
| Command Center | Workspace pengurus | Overview, roster admin, accounts, staff, import, content, logs, governance sesuai role |
| System | Pengaturan personal | Profile, Security, Appearance, quick controls |

Istilah **Battle Records** dan submenu Results Scrim Center menunjuk data pertandingan yang sama: Results untuk operasi entri/hasil pertandingan; Records untuk eksplorasi riwayat dan statistik. Media Vault mengakses media yang sama dengan detail pertandingan, bukan duplikasi data.

**Command Center** harus disembunyikan dari member biasa. Tombol notifikasi, pesan/inbox atau status online pada mockup tidak berarti sistem inbox, push notification atau presence tersedia. Jika belum ada backend, jangan tampilkan sebagai kontrol aktif; gunakan label Coming Soon hanya bila relevan dengan roadmap.

### 3.3 Interaksi bergaya console/game

- Default: tile aktif memakai gold border dan glow lembut; lainnya slate/navy.
- Hover: highlight ringan dan perubahan konteks dekoratif jika diinginkan, **tidak otomatis berpindah halaman**.
- Focus keyboard: outline jelas dan berbeda dari sekadar hover; panah kiri/kanan boleh memindah focus antartile, Enter/Space mengaktifkan. Jangan memutus Tab/Shift+Tab standar.
- Klik/tap satu kali membuka modul; jangan memaksa pengguna melewati halaman hero tambahan sebelum mengakses fungsi rutin.
- Tombol Back/browser history dan deep link harus mempertahankan modul, filter, dan posisi secara masuk akal. Dialog kembali ke kontrol pemicu saat ditutup.
- Context menu dengan pilihan vertikal ala XMB hanya untuk modul aktif; jangan menampilkan submenu di layar utama tanpa konteks.
- Active, hover, focus, pressed, disabled, loading dan empty state harus digambar dalam component sheet.
- Tidak ada autoplay audio, video, pemaksaan fullscreen, cursor custom yang mengganggu, atau efek controller yang wajib. Dukungan gamepad adalah eksplorasi masa depan, bukan syarat MVP.

### 3.4 Motion proposal

| Interaksi | Target waktu | Catatan |
|---|---:|---|
| Hover / focus | 100–160 ms | Opacity/border, tidak menggeser layout |
| Tile active | 150–220 ms | Scale kecil hanya bila tidak mengganggu tetangga |
| Background swap | 200–350 ms | Crossfade, hindari flicker |
| Dialog / drawer | 160–240 ms | Fade atau translate pendek |
| Data loading | Sesuai network | Skeleton stabil, tidak menunggu animasi |

Reduced motion: hilangkan movement/parallax/scale dan gunakan perubahan state langsung atau fade singkat. Tidak ada loading animation buatan untuk sekadar terasa seperti game.

---

## 4. Screen 01 — Lobby / Member Command Hub

**Tujuan:** memberi orientasi setelah login dan akses ke aktivitas terdekat, bukan menunjukkan seluruh modul sekaligus.

### 4.1 Hierarki visual

1. Header logo LX, LX NEXUS, profil dan role aktual.
2. Tujuh tile global (enam bila Command Center tidak diizinkan).
3. Hero Welcome to Luxury Elite, tagline dan panggilan nama member (opsional) dalam area aman terhadap artwork.
4. Next Match (panel terbesar, gold frame) menampilkan scrim relevan dengan pengguna, divisi, lawan, tanggal, Open Room, Start Game, CTA detail.
5. Daily Briefing: informasi resmi, agenda hari ini atau pengumuman yang benar-benar tersedia.
6. Roster Status: angka anggota yang didefinisikan dari data yang sah; link Roster.
7. Recent Activity: ringkasan aktivitas yang memang boleh dibaca member, tidak memaparkan audit admin, kontak privat atau detail sensitif.

### 4.2 Data dan state

- Jika tidak ada upcoming match: tampilkan “Belum ada scrim terjadwal” dan CTA buka kalender, bukan kartu pertandingan palsu.
- Jika belum ada sumber briefing, recent activity atau roster readiness: tampilkan empty state / sembunyikan panel dengan rapi. Jangan mengarang 24/26 atau 92% ready. Jika readiness nanti dibuat, definisikan numerator, denominator dan sumbernya.
- Profil menampilkan avatar aktual atau initial fallback, username dan role yang sebenarnya. Jangan tampilkan level 67 atau status online palsu.
- Untuk contoh pertandingan gunakan `LX vs PR1ME`, 9 Desember 2026, Open Room 20.00 WIB, Start Game 20.15 WIB, Warfare VU 20v20, Ascension, Fixed 2; beri label **DEMO / Contoh** pada setiap frame yang memuat contoh. Ini contoh jadwal yang diberikan owner, bukan bukti bahwa pertandingan ada di database atau sudah berlangsung.

### 4.3 Art / content proportions

Hero lebih ringan daripada mockup penuh layar; pada desktop 768 px tinggi, targetkan tile dan setidaknya bagian penting Next Match terlihat tanpa scroll panjang. Jangan mengunci tinggi hero sehingga panel ringkasan terpotong. CTA “Lihat Jadwal” atau “Detail Pertandingan” harus jelas, bukan hanya kartu dekoratif.

---

## 5. Screen 02 — Scrim Center Overview

**Referensi REF-02** menjadi struktur utama. Pertahankan nuansa command room, bukan menggantinya dengan dashboard kartu generik.

### 5.1 Submenu kontekstual

- Overview
- Negotiation
- Jadwal
- Hasil
- Map Library

Tampilkan aksi `+ Buat Scrim` untuk role yang berhak. Member tidak melihat tombol create/edit atau Negotiation management-private. Akses Map Library untuk member bersifat usulan read-only, harus diselaraskan dengan permission aktual.

### 5.2 Division selector

Tiga kartu horizontal dengan ikon berbeda, label dan artwork yang relevan: **Warfare hijau**, **Detonation merah**, **Operation biru**. Sediakan `Semua divisi` untuk overview/jadwal (usulan), jangan diam-diam membuang pertandingan divisi lain ketika membuka halaman. Active state memakai outline, label, dan ikon; warna sendiri tidak cukup.

Deskripsi mode singkat:

- Warfare: team fight / objective control; VU 20v20 untuk contoh LX.
- Detonation: round-based / bomb defusal.
- Operation: mission-based, format squad/placement dapat berbeda.

Jangan memaksakan semua mode ke format data atau aturan turnamen yang sama.

### 5.3 Featured match

Banner versus memuat identitas LX resmi, lawan (nama/initial atau logo sah), label status dan divisi, waktu, format, map (jika diketahui), tombol detail. Gunakan strip data yang jelas seperti REF-02. Tidak mengarang logo lawan. Jika map belum ditentukan, tampilkan TBD, bukan gambar map yang tidak sesuai.

### 5.4 Ringkasan tiga panel

- Upcoming Scrims: tanggal, lawan, jam Open Room, mode, status; tombol lihat semua.
- Recent Results: W/L/Draw atau placement sesuai mode, skor jika tersedia; tidak menampilkan hasil palsu.
- Negotiation Board: incoming/outgoing, discussion, awaiting confirmation; hitungan berasal dari kategori yang jelas dan tidak menghitung ganda. Panel ini hanya untuk pengurus.

---

## 6. Screen 03 — Negotiation Board

**Tujuan:** menampung proses penawaran scrim sebelum ada tanggal pasti. Tidak memasukkan BID tanpa jadwal ke tanggal kalender acak.

- Desktop: board dengan kolom BID, NEGOTIABLE, PENDING, CONFIRMED (ringkasan); filter divisi, arah penawaran (incoming/outgoing), tim, PIC, pencarian lawan. Sediakan list view sebagai alternatif lebih ringan dan aksesibel.
- Mobile: list berkelompok menurut status, filter chips, tombol aksi dalam drawer. Tidak memaksa kanban lebar.
- Kartu: nama lawan, mode, tim LX, status, waktu update, waktu usulan jika ada; akses detail privat untuk PIC, WhatsApp/TikTok, riwayat diskusi.
- Status lanjut: LIVE, COMPLETED, CANCELLED, DECLINED; jadwal terkonfirmasi dapat keluar dari board aktif menuju Schedule, dengan riwayat tetap tersedia.
- Transisi status eksplisit dengan alasan bila dibutuhkan, bukan drag-and-drop wajib. Drag dapat menjadi opsi tambahan, tetapi selalu sediakan menu/tombol.
- Kontak lawan bersifat management-private, tidak terlihat di Lobby member, notification preview atau link publik. Jangan memasukkan nomor pribadi ke fixture atau gambar.

---

## 7. Screen 04 — Smart Calendar / Schedule

Calendar V1 saat ini sudah memiliki month/week/agenda. Remake memperbaiki visual tanpa membuang fungsi yang ada. Scrim V2 terhubung ke kalender sebagai proyeksi jadwal, bukan dua sumber data yang dapat saling bertentangan.

### 7.1 Month view

- Judul bulan/tahun dan zona WIB. Kontrol previous/next/today; Month, Week, Agenda.
- Filter kategori (termasuk latihan/kegiatan umum), divisi, tim, status; reset filter jelas.
- Hari ini: outline gold; tanggal terpilih: surface/highlight berbeda; hari di luar bulan: muted tapi terbaca.
- Sel tanggal netral. Setiap scrim memiliki chip dengan aksen divisi, jam Open Room, lawan singkat, status bila cukup ruang.
- Desktop tampilkan 2–3 chip lalu `+N lainnya` tergantung ukuran. Tidak ada overlap tulisan atau chip menutupi nomor tanggal.
- Mobile: titik warna + hitungan; label aksesibel misalnya “3 scrim: 1 Warfare, 1 Detonation, 1 Operation”. Tap tanggal membuka agenda lengkap.

Contoh **data sintetis**, bukan jadwal riil:

| Tanggal | Isi sel | Detail ketika dipilih |
|---|---|---|
| 10 Des | Hijau + merah | Warfare 19.00; Detonation 20.00 |
| 11 Des | Biru ×2 | Dua Operation, masing-masing jam dan tim |
| 12 Des | Hijau + merah + biru | Tiga divisi pada satu tanggal |
| 13 Des | Hijau + merah + biru +2 | Lima kegiatan; seluruhnya tampil di panel agenda |

### 7.2 Week / agenda

Week: timeline WIB, event bertabrakan tampil paralel, indikator jika tim sama. Agenda: group by date, sort Open Room, filter/pagination bila banyak data. Tanggal yang dipilih mempertahankan konteks saat berpindah view.

### 7.3 Conflict & empty states

- Tim LX yang sama dan jadwal bertumpuk → warning jelas, tunjukkan match yang konflik. Jangan hanya memakai border merah.
- Tim berbeda → parallel scrim diperbolehkan.
- Tim belum ditentukan → tampilkan “Tim belum dipilih”; jangan menyatakan konflik pasti tanpa data.
- BID/NEGOTIABLE tanpa waktu pasti → ada di Negotiation Board, bukan kalender.
- Tidak ada jadwal → empty state yang tidak membingungkan dengan gagal load.
- Dropdown divisi gagal load → error state dengan retry/feedback; bedakan dari daftar divisi benar-benar kosong. Jangan membiarkan user mengisi seluruh form lalu tidak dapat submit karena opsi wajib tidak tersedia.

---

## 8. Screen 05 — Scrim Builder / Create & Edit

Desain form seperti mission setup, bukan modal hitam panjang yang menutupi seluruh layar. Desktop dapat memakai workspace penuh dengan stepper dan live preview; mobile menggunakan satu kolom dengan sticky action bar yang tidak menutupi field. Semua langkah dapat ditinjau sebelum simpan.

| Step | Isi | Validasi/UX |
|---|---|---|
| 01 Match Identity | Lawan, judul otomatis LX vs lawan, divisi, tim, PIC LX, status | Judul dapat ditinjau; mode dan tim jelas; jika belum terjadwal dapat berupa BID |
| 02 Schedule | Tanggal, Open Room, Start Game, perkiraan selesai | WIB; start otomatis +15 menit, tampilkan tanggal berikutnya jika lewat tengah malam |
| 03 Format & Map | Best-of/Fixed, jumlah game, map per game/pair, Attack/Defend | Opsi sesuai mode; validasi series, map dan side rotation |
| 04 Contacts & Notes | PIC lawan opsional, beberapa kontak, notes, room text | Label Private vs Shared; jangan tampilkan room credential kepada publik atau Discord |
| 05 Review | Ringkasan, konflik, visibility, notification preview opsional | Save draft / Simpan; tidak otomatis mengirim Discord |

### 8.1 Scheduling rules

- Open Room dan Start Game tidak sama. Default **Open Room +15 menit**. Rancangan ini memperlakukan Start Game sebagai nilai turunan yang tidak diedit bebas; kontrak lama menyebut kemungkinan override pengurus, tetapi owner sebelumnya meminta selalu +15, maka override tidak ditampilkan sampai ada persetujuan khusus.
- Contoh rollover: Open Room 23.50 WIB pada tanggal 9 → Start Game 00.05 WIB tanggal 10. Tampilkan kedua tanggal dengan jelas.
- Waktu penyimpanan internal mengikuti kontrak Calendar V1 (UTC), tetapi input/tampilan memakai Asia/Jakarta/WIB. Mockup jangan menampilkan UTC sebagai jam lokal.
- Jangan menentukan durasi pertandingan resmi jika belum disepakati. Field perkiraan selesai dibutuhkan untuk mendeteksi benturan; label dan validasi harus jelas.

### 8.2 Series & side rules

- Best-of ganjil: BO1, BO3, BO5 dan jumlah lain hanya jika supported. BO3 selesai saat satu tim mendapatkan dua kemenangan; game tidak dimainkan bukan loss.
- Fixed N: seluruh N game dijadwalkan/dimainkan sesuai aturan; Fixed 2 dapat berakhir seri 1–1. Label `BO2` pada contoh owner dinormalisasi ke `Fixed 2` dalam UI agar tidak ambigu.
- Warfare: pasangan game memakai map sama, sisi Attack/Defend bertukar. Contoh: Game 1 LX Attack / PR1ME Defend; Game 2 LX Defend / PR1ME Attack. Game decider ganjil dipilih manual.
- Detonation: skor ronde dan hasil map. Operation: placement, points atau hasil squad sesuai format yang disepakati. Jangan menyatakan mode ini memakai aturan Warfare.
- Setiap field memiliki inline error yang membantu, bukan sekadar border merah. Saat server gagal simpan, nilai input harus tetap ada. Tampilkan konfirmasi keluar jika perubahan belum disimpan.

### 8.3 Builder example (DEMO)

```text
LX vs PR1ME                 CONFIRMED (contoh)
Warfare · VU 20v20          09 Desember 2026
Open Room 20.00 WIB         Start Game 20.15 WIB
Fixed 2                    Ascension
Game 1   LX Attack          PR1ME Defend
Game 2   LX Defend          PR1ME Attack
Result: belum tersedia     Discord: belum dikirim (fixture)
```

Jangan menggambarkan hasil, screenshot atau status Discord sungguhan berdasarkan contoh tersebut. Pengumuman manual Discord sebelumnya tidak berarti record Calendar/Scrim sudah ada.

---

## 9. Screen 06 — Match Detail / Mission Briefing

- Breadcrumb `Scrim Center / Jadwal / LX vs ...`; Back yang jelas.
- Hero versus, nama tim, divisi, status, tanggal dan jam. Setelah match selesai, hero beralih ke summary hasil yang sesuai mode.
- Tab: Overview, Games, Results, Media, Activity; tab Private Notes/Contacts hanya pengurus.
- Ringkasan game dalam kartu/tabel: game number, map, side assignment, status, score/winner bila ada.
- CTA member: lihat jadwal, lihat hasil yang diizinkan, buka VOD yang diizinkan. CTA management: edit jadwal, update status, input hasil, tambah media, preview Discord (sesuai ketersediaan).
- Mode cancelled/declined: reason yang aman, tidak membuang sejarah. Mode not played: label eksplisit. Mode unknown/unverified: jangan menyatakan win/loss.
- Identitas lawan menggunakan nama/initial atau logo yang disediakan dengan izin, tidak otomatis mengambil logo dari web.

---

## 10. Screen 07 — Results & Battle Records

**Results editor (management):** game-by-game input, validasi score, result/winner, placement atau points sesuai mode. Review perubahan sebelum menyimpan, tampilkan versi terakhir dan alasan perubahan bila diperlukan. Jangan menghapus sejarah result yang telah diverifikasi.

**Battle Records (member / management):** histori pertandingan yang diizinkan dengan filter periode, divisi, tim, lawan, map, status dan format. Gunakan summary yang dapat dipindai, daftar pertandingan, chart sederhana bila data cukup.

- Metrik W/D/L, win rate, jumlah pertandingan harus memakai definisi jelas. Usulan: win rate = wins / completed matches dengan outcome W/D/L, draws tetap masuk denominator. Jangan memasukkan pertandingan batal, belum bermain, atau placement-only Operation ke perhitungan W/D/L secara diam-diam. Definisi final harus disetujui.
- Operation analytics dapat menggunakan average placement, points dan jumlah match yang benar-benar tercatat. Jangan membuat persentase dari data yang tidak tersedia.
- View mobile: kartu hasil yang memuat inti, expand detail; desktop: tabel sortable dengan header yang terbaca.
- No result yet, partial series, draw, cancelled, correction, loading dan network error harus memiliki state terpisah.
- Chart tidak boleh hanya mengandalkan warna; tampilkan legend/label dan ringkasan tekstual.

---

## 11. Screen 08 — Media Vault / VOD Center

- Gallery screenshot dan daftar YouTube VOD dikelompokkan per pertandingan dan/atau game; tab Screenshots / VOD / All.
- Card: match title, game number opsional, caption, tanggal, status visibilitas. Thumbnail placeholder jika tidak ada aset yang sah.
- Multiple screenshot dan multiple link per match/game, bisa ditambah setelah pertandingan. Owner menyebut screenshot sering dua, tetapi UI tidak membatasi visual menjadi hanya dua slot.
- Upload UI: pilih file, preview, caption, progress, error ukuran/format, retry, confirmation. Desain untuk private storage, safe image processing dan akses terotorisasi; jangan tampilkan path file internal.
- VOD: input link YouTube yang valid; title opsional, game association, open external. Jangan autoplay embed atau upload video langsung. Tidak memuat sembarang HTML dari pengguna.
- Lightbox dapat ditutup dengan Esc, fokus terjaga, menyediakan alternatif teks/caption.
- Delete media (jika diizinkan) membutuhkan konfirmasi, bukan aksi satu klik. Tidak ada akses public default atau URL yang membocorkan private storage.

---

## 12. Screen 09 — Map Library

### 12.1 Warfare VU — seed yang dikonfirmasi owner

| No. | Map | No. | Map |
|---:|---|---:|---|
| 01 | Ascension | 08 | Aftershock |
| 02 | Cracked | 09 | Zenith Port |
| 03 | Threshold | 10 | The Mog |
| 04 | Trench Lines | 11 | Coliseum |
| 05 | Trainwreck | 12 | Monument |
| 06 | Cyclone | 13 | Knife Edge |
| 07 | Fault | 14 | Shafted |

Total 14 map Warfare yang owner konfirmasi sebagai dropdown awal. Ini bukan klaim verifikasi independen bahwa seluruh map tersedia di semua platform/region atau patch mendatang. Jangan menggunakan DFNC Season 2 untuk membatasi pilihan owner saat ini. Jangan mengambil map fiktif seperti Orbital, Crossing, Outpost, Horizon atau Stronghold dari concept art sebagai data nyata.

### 12.2 Visual library & picker

- Grid kartu thumbnail, nama map, mode, active/inactive, metadata ketersediaan bila ada. Gunakan placeholder navy/tactical grid jika gambar resmi/berlisensi belum ada.
- Filter mode, platform bila metadata tersedia, active/inactive dan pencarian. Jangan menampilkan badge “verified” tanpa provenance yang jelas.
- Picker dalam Scrim Builder mengutamakan pilihan nama yang cepat, dapat diketik dan diakses keyboard. Thumbnail opsional, bukan syarat memilih map.
- Pengurus dapat merancang aksi tambah/edit/nonaktifkan map; map yang sudah dipakai tetap terlihat pada histori. Jangan menghapus pilihan historis dengan mengganti nama/ID sembarangan.
- Pool Detonation dan Operation masih memerlukan konfirmasi atau sumber yang sesuai. Desain placeholder dropdown tanpa mengarang pool final.

---

## 13. Screen 10–12 — Roster, Command Center, System

### 13.1 Roster / Squad Hub

Tampilkan divisi sebagai pilihan visual, kemudian squad/tim dan daftar anggota. Gunakan avatar asli yang boleh ditampilkan, role/rank in-community yang memang tersimpan, status yang benar dan detail profil sesuai permission. Jangan menciptakan level atau rank game. Pengurus mendapat akses edit/roster import dalam workspace Command Center; member menggunakan read-only roster.

Mockup: division selector, squad card, member list/card, pencarian, empty team, avatar fallback, profile drawer. Aksi edit yang kompleks menggunakan tabel/form, bukan desain kartu berlebihan.

### 13.2 Command Center / Administrative workspace

Ini bukan halaman Lobby dengan angka tambahan. Bentuknya **XMB-style operational modules** dengan submenu berdasarkan hak akses:

| Kelompok | Fungsi yang dipetakan dari dashboard lama |
|---|---|
| Operations | Ringkasan operasional, jadwal/scrim, rekrutmen |
| Personnel | Akun member, staff/pengurus, roster & tim, import roster |
| Content | Konten publik dan pengaturan terkait |
| Governance | Superadmin, system controls, audit log, Discord Center, sesuai izin yang ada |

Pertahankan route/fitur lama pada tahap desain. Map setiap fungsi lama ke menu baru sebelum implementasi agar tidak ada fitur yang hilang. Tabel tetap mendukung search/filter, sort jika tersedia, pagination, keyboard, empty/error states dan action menu. Jangan memaksa workflow admin melalui cinematic hero berulang.

**View As:** hanya role yang diizinkan, tampilkan banner persisten “Anda sedang melihat sebagai Management/User”, tombol keluar dari View As, dan status role efektif. Tidak menampilkan role yang ditiru sebagai izin tambahan. Mockup harus memperlihatkan keadaan normal dan keadaan View As.

### 13.3 System / Control Center

Profile, Security, Appearance; akses langsung ke pengaturan akun, password/MFA yang telah ada, tema dan reduced motion. Quick control dapat berupa panel dari header, tetapi harus memiliki halaman full detail dan tetap dapat digunakan dengan keyboard/mobile. Tindakan keamanan sensitif tetap meminta autentikasi/konfirmasi sesuai sistem LX. Jangan menggambarkan bahwa password/MFA dapat dilewati melalui desain baru.

---

## 14. Screen 13 — iZuna Manual Discord Notification

Owner menyetujui pengiriman manual sementara. Rancangan ini tidak mengaktifkan bot, scheduler, slash commands atau auto reminder.

- Dari match detail: `Preview Notification`, `Send to Discord`, `Send Reminder`, `Update Notification`, `View on Discord`.
- Preview menampilkan channel/divisi tujuan, teks, embed ringkas, role target, link detail website, status pengiriman terakhir. Text fallback harus tetap terbaca ketika embed Discord tidak dirender.
- Kirim hanya atas aksi eksplisit pengurus berizin setelah konfirmasi. Tidak mengirim ketika menyimpan/mengedit scrim biasa. Gunakan tombol yang disabled saat sedang mengirim, kemudian feedback sukses/gagal/unknown.
- Update mengubah pesan lama bila ID valid; perubahan rutin tidak otomatis ping ulang. Timeout/hasil tidak pasti → “Perlu pemeriksaan”, jangan menyediakan retry buta yang menggandakan pesan.
- Tag yang disetujui owner: allowlist Role ID `1370396812267094036`, `1374246948185313280`, `1379031974773129380`. Nama masing-masing role perlu diverifikasi; jangan mengarang nama dari angka ID. UI menampilkan nama role yang telah diverifikasi, bukan ID panjang sebagai label utama. Hindari @everyone/@here.
- Link menuju halaman match yang memerlukan autentikasi sesuai role. Tidak mengirim kontak lawan, room credential, notes privat, screenshot private atau webhook URL.
- Bot OFF / belum terkonfigurasi: tombol aman disabled dengan penjelasan. Manual notification belum berarti integrasi sudah diaktifkan di production.

Contoh preview **DEMO**:

```text
[Role yang disetujui — preview, bukan ping]
LX VS PR1ME | WARFARE
Date: 09/12/2026
Open Room: 20.00 WIB
Start Game: 20.15 WIB
Mode: VU 20v20 | Series: Fixed 2
Map: Ascension
Game 1: LX Attack | PR1ME Defend
Game 2: LX Defend | PR1ME Attack
View Match Detail: [link internal setelah tersedia]
```

---

## 15. Responsive design, accessibility dan state library

### 15.1 Viewports yang wajib dibuat

| Ukuran | Strategi |
|---|---|
| 1920×1080 | Cinematic full desktop showcase |
| 1440×900 | Desktop utama, panel dan submenu seimbang |
| 1366×768 | Laptop pendek, hero lebih padat, konten penting dekat atas |
| 1024×768 / 768×1024 | Tablet, tile strip scroll atau overflow, grid 2 kolom bila cukup |
| 390×844 dan 375×812 | Mobile game lobby, satu kolom, navigasi ringkas |

### 15.2 Mobile navigation proposal

- Header kecil: logo LX, title modul, profil/quick controls.
- Bottom nav 4–5 target: Lobby, Scrim, Roster, Records (opsional), More; More memuat Media, System dan Command Center jika berhak. Ini proposal untuk divalidasi, bukan keputusan final dari mockup desktop.
- Tab/submenu kontekstual menjadi scrollable chips atau drawer. Jangan membuat tujuh tile besar yang harus diperkecil sampai teks tidak terbaca.
- Featured match, division selector, agenda, CTA dan form mengikuti urutan penggunaan; CTA tidak menutup input atau dialog.
- Safe area bawah dan keyboard perangkat diperhitungkan. Target sentuh 44×44 px sebagai target desain; jarak antar tombol memadai.
- Jangan horizontal overflow di 375 px. Tabel kompleks boleh punya scroll region yang jelas atau card view; jangan memaksa seluruh halaman bergeser.

### 15.3 Accessibility

- Semua aksi penting mempunyai label; tooltip bukan satu-satunya cara memberi makna.
- Keyboard: Tab, Shift+Tab, Enter, Space, Escape; arrow navigation opsional dan konsisten. Focus visible di semua tema.
- Dialog focus trap dan kembali ke pemicu; field label tetap terlihat; pesan validasi terkait dengan field.
- Jangan hanya memakai warna/hover untuk status, tindakan, atau akses informasi.
- Zoom 200% harus tetap memungkinkan akses menu dan tindakan; reflow tanpa konten hilang. Jangan menggunakan gambar mockup sebagai UI sebenarnya.
- Bahasa Indonesia jelas, hindari istilah yang tidak konsisten. Gunakan satu label untuk fungsi yang sama (Jadwal/Schedule, Hasil/Results) dan glossary istilah gaming.

### 15.4 Required states — component board

| Komponen | State yang perlu divisualisasikan |
|---|---|
| Global tile | Default, hover, focus, selected, disabled, loading bila relevan |
| Division selector | All, selected, unselected, disabled/unavailable |
| Match card | BID/NEGOTIABLE, pending, confirmed, live, completed, cancelled, no match |
| Calendar | Today, selected, 0/1/3/5 events, overflow, conflict, load error |
| Input / dropdown | Default, focus, valid, error, disabled, no options, loading options |
| Button | Primary, secondary, danger, disabled, progress |
| Data table | Normal, empty, loading, filtered-empty, error, row actions |
| Dialog / drawer | Open, confirmation, error, unsaved changes |
| Media | Placeholder, uploaded, loading, error, unauthorized |
| Notification | Disabled, preview, sending, sent, failed, uncertain, update available |
| Access | Member, Management, Superadmin, View As, denied, session expired |

### 15.5 Performance guardrails (target proposal)

- Artwork dikirim sebagai aset terpisah, bukan satu screenshot yang meratakan teks dan tombol. Rencanakan format WebP/AVIF dengan fallback, responsive crop, lazy load noncritical imagery, solid-color fallback.
- Target awal hero image terkompresi sekitar 300–500 KB desktop dan lebih kecil untuk mobile, tinjau kualitas visual; angka ini anggaran desain, bukan hasil pengukuran.
- Jangan menggunakan video background untuk MVP; jika kelak dipertimbangkan harus optional, ringan, tanpa autoplay audio, reduced-motion friendly.
- Target pengalaman web yang responsif: LCP sekitar ≤2.5 s, INP ≤200 ms, CLS ≤0.1 sebagai sasaran pengukuran pada kondisi representatif, bukan klaim yang sudah tercapai.
- Jangan bergantung pada webfont/icon library baru sebelum review. No unnecessary dependency; reuse existing components bila memungkinkan.

---

## 16. Design deliverables, asset plan dan workflow

### 16.1 Output mockup yang diminta

Urutan desain yang disarankan (desain visual dahulu, tidak coding):

| Batch | Frame | Kebutuhan |
|---|---|---|
| A — foundation | Lobby desktop, Scrim Overview desktop, shared component sheet | Wajib; gunakan kedua mockup disetujui sebagai visual anchor |
| B — scrim workflow | Negotiation, Calendar month multi-event, Week/Agenda, Builder, Match Detail | Wajib; representasikan jadwal dan negosiasi dengan state yang nyata |
| C — post-match | Results editor, Battle Records, Media Vault, Map Library, Discord preview | Wajib untuk rancangan fitur lanjutan |
| D — global shell | Roster, Command Center, System/Control Center, View As | Wajib untuk memastikan fitur lama tidak hilang |
| E — responsive | Lobby mobile, Scrim Overview mobile, Calendar mobile, Builder mobile, Match Detail mobile, admin table mobile | Wajib; jangan hanya menampilkan satu mobile hero |
| F — variants | Light mode Lobby & workspace, low-effects variant, empty/error/permission frames | Wajib untuk design acceptance |

Setiap frame diberi ID, nama halaman, viewport, role, theme, dan label DEMO bila menggunakan fixture. Desain pertama fokus Batch A agar konsistensi shell dikunci sebelum puluhan layar dibuat. Bila alat desain hanya menghasilkan image, hasilnya disebut static concept; jangan mengklaim editable Figma atau prototype interaktif. Apabila ada alat desain yang mendukung komponen/interaction, siapkan artboard terpisah dan flow klik sebagai tahap selanjutnya.

### 16.2 Asset inventory

- Logo LX official (owner supply); wordmark LX NEXUS sebagai turunan desain; jangan memakai logo generatif sebagai pengganti brand resmi.
- Background original/berlisensi: lobby base, tactical room, roster hangar, archive room, control terminal; desktop dan mobile safe crop; no text embedded.
- Division imagery: 3 mode, konsisten art direction; ikon vektor asli/berlisensi, jangan menyalin ikon milik game tanpa hak.
- Map thumbnails: verified asset per map atau placeholder; simpan sumber dan status izin. Tidak menganggap visual map generatif akurat.
- Opponent logo: optional, owner-provided/authorized; fallback initials.
- UI component sheets: tiles, cards, labels, table, form, calendar chip, toast, drawer, dialog. Typography, spacing, contrast, focus.

### 16.3 Handoff and scope control

- Produksi visual tidak memodifikasi branch production atau repository secara default. Simpan brief dan gambar untuk review owner. Jangan kirim agent implementasi sebelum owner mengunci desain.
- Pembagian nanti: ChatGPT (visual shell, UX, integrasi dan merge); Hermes (backend, domain dan validation); Copilot (tugas ringan seperti catalog/fixture, review visual terfokus). Jika pekerjaan Phase 2B sudah berjalan, perubahan arah desain tidak boleh memicu konflik branch atau memaksa refactor backend tanpa review.
- Kontrak Phase 2B yang dibahas sebelumnya: `docs/01-phases/PHASE_2B_SCRIM_CENTER_V2_CONTRACT.md` pada branch `integration/lx-scrim-center-v2`, Issue #41. Ini rujukan arsitektur, bukan izin implementasi sekarang. Status branch/issue setelah pembahasan terakhir perlu diverifikasi pada handoff.
- Pisahkan hotfix dropdown divisi production dari remake visual. Pertahankan backup, deployment manual dan batas hak akses. Tidak ada auto-deployment yang diaktifkan kembali karena mockup baru.

---

## 17. MASTER PROMPT — LX NEXUS UI/UX DESIGN (copy-ready)

> Gunakan bagian ini bersama keseluruhan brief dan REF-01/REF-02. Prompt ini untuk designer/AI visual; bukan prompt implementasi coding.

### Role & objective

Anda adalah Senior Game UI/UX Designer, Art Director, Product Designer dan Accessibility-aware Interaction Designer untuk Luxury Elite. Rancang ulang authenticated member platform LX menjadi **LX NEXUS**, sebuah gaming command hub premium untuk komunitas competitive Delta Force. Owner sudah menyetujui dua static concept art yang dilampirkan. Pertahankan DNA visualnya secara konsisten, bukan membuat tema dashboard baru yang generik.

### Non-negotiable art direction

Gunakan cinematic tactical military atmosphere, deep navy/black surfaces, restrained amber-gold highlights, cyan intelligence accents, angular/chamfer menu tiles, readable data panels, subtle glow dan typography yang kuat. Referensi navigasi PlayStation 5 dan XMB boleh menginspirasi hierarchy dan contextual submenu; Delta Force menginspirasi mood dan division selectors. Semua artwork/logo harus asli atau berlisensi dan identitas tetap Luxury Elite, bukan PlayStation clone. Jangan menghasilkan desain neon berlebihan, cyberpunk ramai, sidebar admin panjang atau glassmorphism yang mengurangi keterbacaan.

### Primary references

REF-01: Lobby dengan markas sinematik, header LX NEXUS, tujuh menu besar horizontal, judul Welcome to Luxury Elite, Next Match kiri, Daily Briefing dan Roster Status kanan, Recent Activity di bawahnya.

REF-02: Scrim Center dengan header/menu global yang sama, submenu vertikal kontekstual, tiga division card (Warfare hijau, Detonation merah, Operation biru), hero versus, strip map/format/open room/start game, tiga panel Upcoming Scrims, Recent Results dan Negotiation Board. Gunakan meja holografis sebagai scenery, bukan mengorbankan area kerja.

Koreksi concept art: jangan menyalin tanggal Januari 2025, jeda Open Room–Start Game 30 menit, level 67, 92% readiness, angka roster, patch version, logo lawan generatif, map fiktif atau hasil pertandingan sebagai data real. Gunakan official logo bila tersedia dan data DEMO berlabel.

### Product architecture

Global navigation: Lobby, Scrim Center, Roster, Battle Records, Media Vault, Command Center, System. Contextual submenu hanya untuk modul aktif. Member, Management, Superadmin memiliki akses berbeda; Command Center serta kontak/negosiasi privat hanya untuk role berhak. View As memiliki banner dan exit jelas. Jangan mendesain tampilan yang menghilangkan fungsi existing dashboard. Bedakan fitur live, fitur direncanakan, dan kontrol yang belum terhubung.

### Functional requirements to visualize

1. Lobby: hero, next scheduled match, briefing, roster summary, activity; empty state bila data belum ada.
2. Scrim Overview: division selector, match hero, upcoming, results, negotiation overview dan create action management.
3. Negotiation: BID, NEGOTIABLE, PENDING, CONFIRMED; incoming/outgoing, private PIC, status history; list/board. Unscheduled bids tidak masuk kalender.
4. Calendar: month/week/agenda, WIB, per-event division color, tanggal netral, 2–3 visible chips + overflow desktop, dots/count mobile, agenda untuk tanggal terpilih, same-team overlap warning.
5. Scrim Builder: mission-style stepper, identity, time, series/map/sides, contacts/notes, review. Open Room +15 menit = Start Game, termasuk midnight. No automatic Discord send.
6. Warfare: 14 owner-confirmed maps exactly as in brief; paired fixed games same map with sides swapped. Best-of odd series stops at majority; fixed N plays all; Fixed 2 may draw. Separate Detonation round score and Operation placement/points semantics. No invented pool for other modes.
7. Match Detail: overview, games, results, media, activity and management-private contacts. Match statuses and actions accurate. No fabricated scores.
8. Battle Records: authorized history, filters, W/D/L or mode-specific data, honest metrics/empty states.
9. Media Vault: multiple screenshots and YouTube VOD links, private authorization, caption and media grouping. No video uploads or arbitrary embeds.
10. Map Library: editable map cards, search/filter, active/inactive and placeholder for unavailable licensed thumbnail. No misleading verification badges.
11. Roster/Command/System: preserve existing admin/member functionality, fast table/form workspace, settings, theme and accessibility, View As.
12. iZuna manual preview/send/reminder/update/view-on-Discord flow. Exact approved role IDs only after identity validation; no everyone/here, no auto-send, no leaked private content, uncertain send state. Text fallback plus compact embed; authenticated match detail link.

### Layout & responsive requirements

Render actual browser UI compositions rather than marketing poster. Desktop 1920×1080 and 1440×900 showcase, verify 1366×768. Tablet and mobile 390×844 and 375×812 with native-feeling responsive layout. Mobile navigation proposal: compact header, bottom nav + More, context chips/drawer, one-column content. No permanent sidebar on lobby. Avoid screen-wide horizontal overflow. Keep critical content and CTA clear in both light/dark themes. Use readable type, visible keyboard focus, accessible status labels, sufficient contrast, 44px touch target design and reduced-motion variant.

### Data fixture (DEMO)

LX vs PR1ME, 9 Desember 2026, Warfare VU20v20, Ascension, Fixed 2. Open Room 20.00 WIB; Start Game 20.15 WIB. Game 1 LX Attack / PR1ME Defend; Game 2 LX Defend / PR1ME Attack. No real result or verified opponent logo is provided. Mark as DEMO, use initials/neutral placeholder where necessary. Any additional fixtures use fictional names and explicit synthetic labels. Do not display real private contacts, credentials, user identifiers or audit information.

### Output specification

- Start with Batch A: high-fidelity Lobby desktop, Scrim Overview desktop, shared component board. Use consistent design language across frames.
- Produce subsequent frames in the batch order defined in this brief. One full artboard per primary screen; do not cram all views into a single miniature collage. Separate desktop/mobile artboards and state sheets.
- Provide screen ID, viewport, role, theme, primary CTA, secondary CTA, navigation transition and short rationale per frame.
- Provide annotated layout, visual hierarchy, spacing, color roles, typography, component states and accessibility note. Show interactive flow conceptually (not executable code).
- Deliver a design-only asset list with provenance requirements and a list of unresolved UX decisions. If artwork is generated, distinguish atmosphere art from factual map or logo reference.
- Do not implement code, write database schema, generate deployment commands, open PR, push to GitHub, modify production or activate Discord. Do not claim interactive functionality if only images are provided.

### Negative prompt / avoid

Generic corporate admin dashboard; permanent crowded global sidebar; oversized HUD ornaments; excessive gold glow; illegible tiny labels; blurry distorted text; game HUD as mandatory navigation; fake level/XP; fabricated roster count or results; fictional map names inserted into catalog; copied game UI/logo; busy imagery behind forms; random palette per screen; fake clickable controls in static preview described as working; duplicate competing primary CTA; horizontal overflow mobile; hidden focus; inaccessible color-only status; private contacts or secrets on public screens.

### Quality gate

Before presenting results, compare each frame to REF-01/REF-02 and the acceptance checklist below. If any instruction conflicts with attractive artwork, prioritize readable UI, role privacy, data accuracy and the agreed gameplay scheduling rules. Clearly label any design decision that remains a proposal. Return visual mockups and design rationale only.

---

## 18. Acceptance checklist & open decisions

### 18.1 Visual acceptance (owner review)

- [ ] Lobby terasa seperti game launcher, bukan admin dashboard lama.
- [ ] Scrim Center mempertahankan struktur dan mood REF-02.
- [ ] Tujuh menu konsisten, submenu hanya kontekstual, role gate terlihat benar.
- [ ] Identitas logo asli LX, gold/navy/cyan konsisten; efek tidak menutupi informasi.
- [ ] Semua halaman memiliki CTA jelas, hierarchy stabil, readable metadata.
- [ ] Desktop pendek dan mobile tidak terpotong/overflow; light dan reduced-motion variant dirancang.
- [ ] Tidak ada data nyata palsu atau logo/map yang tidak terverifikasi.

### 18.2 Workflow acceptance (design review, bukan hasil test runtime)

- [ ] Membuat BID tanpa jadwal lalu menjadwalkan match dapat dipahami.
- [ ] Start Game +15 menit, termasuk pergantian tanggal, terlihat benar.
- [ ] Fixed 2, BO3, side rotation, draw/not played dan mode-specific result tidak ambigu.
- [ ] Multi-event calendar: 1, 2, 3 dan 5 event pada satu tanggal; overflow dan konflik jelas.
- [ ] 14 map Warfare lengkap, dropdown punya loading/error/empty state.
- [ ] Match media dapat ditambah setelah hasil, kontak dan room info tidak bocor.
- [ ] Manual Discord: preview, confirm send, update, uncertain dan disabled states jelas.
- [ ] Seluruh fungsi dashboard lama punya lokasi baru dan View As tidak membingungkan.
- [ ] Member, Management, Superadmin, session expired, denied, empty/error states digambar.

### 18.3 Keputusan yang masih harus dikunci (tidak menghambat draft awal)

| Keputusan | Default rancangan sementara |
|---|---|
| Nama publik LX NEXUS vs nama internal | Gunakan LX NEXUS pada mockup; final branding owner review |
| Logo/asset background resmi | Gunakan placeholder/asset yang sah; owner menyediakan logo asli |
| Start Game override | Tidak ditawarkan, +15 menit tetap; butuh persetujuan eksplisit untuk override |
| Pool Detonation/Operation | Belum final; tampilkan state yang jujur |
| Mobile nav | 4–5 target + More, diuji terhadap alternatif horizontal strip |
| Visibility member untuk result/media | Internal authenticated dan sesuai izin; jangan public by default |
| Stats definitions | Usulan pada bagian 10, review sebelum implementasi |
| Role names Discord | Verifikasi tiga ID, jangan mengarang label |
| Inbox, presence, readiness, level | Tidak termasuk MVP kecuali sumber data dan fungsi disetujui |
| Light/low-effects art direction | Wajib dirancang; detail estetika perlu review |

### 18.4 Fase setelah approval mockup (rencana, bukan perintah coding)

1. Lock design tokens, navigation map, responsive rules, screen/state coverage.
2. Review mapping fitur live dan kontrak Phase 2B; audit akses/privasi, data dan workload.
3. Tentukan slice implementasi terpisah: shell/lobby terlebih dahulu; scrim workflow, results/media, admin workspace dan manual notifications sesuai dependency.
4. Prototype/implement pada branch yang disetujui, uji synthetic staging, regression dan accessibility QA.
5. Refresh official build artifact, review CI dan lakukan release melalui prosedur yang disetujui. ChatGPT tetap bertanggung jawab integrasi dan merge. Jangan menyentuh production sebelum gate terpenuhi.

**Keputusan dokumen:** konsep visual REF-01/REF-02 adalah arah desain yang diterima. Seluruh detail di atas menjadi baseline untuk mockup berikutnya; belum ada UI remake, deployment, data migration atau perubahan konfigurasi yang dilakukan oleh dokumen ini.
