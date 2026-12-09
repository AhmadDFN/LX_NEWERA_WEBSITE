# Analisis Visual & Spesifikasi Teknis UI — REF-02 (LX NEXUS Scrim Center)

> **Acuan Gambar:** `REF-02` (`luxury_elite_scrim_command_center.png`)  
> **Modul:** Scrim Center — Tactical Operations Command Room (`LX-NXS-A02`)  
> **Estetika Utama:** Futuristic Tactical War Room (XMB Vertical Submenu + Mode Selector Cards)

---

## 1. Bedah Komposisi & Atmosfer Ruang Komando (Environmental Art Direction)

Berbeda dengan *Lobby* (`REF-01`) yang berlatar luar ruangan hangar pegunungan, `REF-02` memindahkan pengguna ke dalam ruang kendali taktis (*Tactical Command Room*):

* **Lapisan Latar Belakang (Background Layer):**
  * **Setting:** Ruang operasi militer berteknologi tinggi dengan meja peta holografis di bagian tengah-bawah, layar intelijen melengkung di dinding belakang, serta pencahayaan ambien perpaduan *deep tactical navy* (`#070E18`), pendaran *cyan* holografis (`#44D9F2`), dan lampu sorot *amber-gold* (`#E9BA59`).
  * **Perlakuan Kontras:** Latar ruangan diberi lapisan *radial vignette* dan *dark glass overlay* (78–86%) di belakang area kerja utama sehingga garis-garis meja holografis tetap terasa sebagai kedalaman atmosfer tanpa mengganggu keterbacaan teks maupun angka pertandingan.
* **Konsistensi Shell Global:**
  * *Top Utility Header* (`64px`) dan *Global Parallelogram Tile Bar* (`72px`) dipertahankan 100% identik dengan `REF-01` untuk menjaga orientasi spasial pengguna; perbedaannya hanya pada perpindahan *active gold state* ke tile **`SCRIM CENTER`**.

---

## 2. Bedah Struktur Tata Letak (XMB Submenu + Tactical Workspace)

```text
+---------------------------------------------------------------------------------------------------+
| [TOP HEADER BAR - 64px] (Identik dengan REF-01)                                                   |
+---------------------------------------------------------------------------------------------------+
| [GLOBAL PARALLELOGRAM TILE BAR - 7 Menu, SCRIM CENTER Aktif Emas]                                 |
+----------------------+----------------------------------------------------------------------------+
| [XMB LEFT SUBMENU]   | [DIVISION SELECTOR CARDS - 4 Kartu Sejajar]                                |
| (~220px)             | [SEMUA DIVISI]   [WARFARE (Hijau)]   [DETONATION (Merah)]  [OPERATION (Biru)]|
|                      +----------------------------------------------------------------------------+
| [+ BUAT SCRIM (Gold)]| [FEATURED MATCH HERO BANNER - Gold Frame + Chamfer]                        |
|                      |                                                                            |
| > OVERVIEW (Active)  |       [LX LOGO]        VS        [PR1ME MONOGRAM]                          |
|   NEGOTIATION        |       [WARFARE · VU 20V20]  [CONFIRMED]                                    |
|   JADWAL             +----------------------------------------------------------------------------+
|   HASIL              | DATE: 09 DES 2026 | OPEN ROOM: 20:00 | START: 20:15 | ASCENSION | FIXED 2  |
|   MAP LIBRARY        +-------------------------+--------------------------+-----------------------+
|                      | [UPCOMING SCRIMS]       | [RECENT RESULTS]         | [NEGOTIATION BOARD]   |
|                      | • 09 Des · LX vs PR1ME  | • Honest Empty State     | • BID: 1 · NEGO: 1    |
|                      |   Lihat Semua Jadwal >  |   Lihat Semua Hasil >    |   Buka Board >        |
+----------------------+-------------------------+--------------------------+-----------------------+
```

### Rincian Komponen & Proporsi

1. **Submenu Vertikal Kontekstual Kiri (`220px–240px`):**
   * Terinspirasi dari kolom vertikal **XrossMediaBar (XMB)** yang hanya muncul ketika modul `Scrim Center` aktif.
   * **Primary Action (`+ BUAT SCRIM`):** Tombol emas solid di puncak kolom kiri (khusus role `management` dan `superadmin`; otomatis disembunyikan pada mode `Member`).
   * **5 Tab Submenu:** `OVERVIEW`, `NEGOTIATION` (tersembunyi untuk member biasa), `JADWAL`, `HASIL`, dan `MAP LIBRARY` (*read-only* bagi member). Item aktif memiliki *left accent bar* emas 3 px, teks terang, dan pendaran lembut.
2. **Division Selector Bar (4 Kartu Horizontal):**
   * Ditempatkan di bagian atas area kerja kanan untuk memfilter konteks operasi tanpa menyembunyikan divisi lain secara diam-diam saat pertama dibuka (`SEMUA DIVISI` sebagai *default*).
   * **Warfare (`#22C55E`):** Aksen hijau taktis, ikon perisai/pertempuran skala besar, sublabel `VU 20v20`.
   * **Detonation (`#EF4444`):** Aksen merah taktis, ikon *defusal/explosive*, sublabel `5v5 Bomb Defusal`.
   * **Operation (`#3B82F6`):** Aksen biru taktis, ikon *crosshair/recon*, sublabel `3v3 Hazard Ops`.
   * **Pemisahan Semantik:** Warna pada kartu ini murni menandai **divisi**, sedangkan status pertandingan (`CONFIRMED`, `NEGOTIABLE`, `PENDING`) tetap menggunakan lencana status tersendiri agar tidak terjadi kebingungan arti.
3. **Hero Versus Banner & Metadata Strip:**
   * Bingkai emas berpotongan sudut (*chamfered*) menampilkan identitas resmi **LX** di sisi biru dan monogram lawan **PR1ME** di sisi merah dengan huruf `VS` emas metalik di tengah.
   * **Metadata Strip Terintegrasi:** Tepat di bawah visual *versus*, bilah data 5 kolom menampilkan: `DATE` (`Rab, 09 Des 2026`), `OPEN ROOM` (`20:00 WIB`), `START GAME` (`20:15 WIB` — aturan `+15 menit`), `MAP` (`Ascension`), dan `SERIES` (`Fixed 2`), dilengkapi tombol CTA `DETAIL MATCH →`.
4. **Tiga Panel Ringkasan Operasional (Bottom 3-Column Grid):**
   * **Panel 1 — UPCOMING SCRIMS:** Daftar jadwal pertandingan terdekat dengan titik indikator warna divisi dan jam Open Room WIB.
   * **Panel 2 — RECENT RESULTS:** Menampilkan *honest empty state* (`"Belum ada hasil tercatat"`) ketika pertandingan belum berlangsung, sesuai aturan anti-fabrikasi skor.
   * **Panel 3 — NEGOTIATION BOARD:** Ringkasan jumlah antrean penawaran (`BID`, `NEGOTIABLE`, `PENDING`) yang hanya ditampilkan kepada pengurus (`management`/`superadmin`).

---

## 3. Audit Penyelarasan dengan Master Design Brief

| Elemen pada `REF-02` | Aturan Master Brief | Implementasi pada Prototipe |
|---|---|---|
| **Default Filter Divisi** | Jangan membuang jadwal divisi lain secara diam-diam saat membuka halaman. | `SEMUA DIVISI` aktif sebagai *default*; klik kartu divisi memfilter *Hero Banner* dan panel bawah secara langsung. |
| **Aturan Waktu WIB** | `Start Game = Open Room + 15 menit` (termasuk lintas tengah malam). | `20:00 WIB` Open Room otomatis terkunci dengan `20:15 WIB` Start Game. |
| **Normalisasi Seri** | Hindari label ambigu `BO2` untuk seri tetap 2 game. | Menggunakan label eksplisit **`FIXED 2`** pada metadata *banner*. |
| **Kontrol Role-Gated** | Member biasa tidak melihat `+ Buat Scrim` maupun kontak/negosiasi privat. | Tombol simulasi `Mode: Management / Member` di header menguji penyembunyian elemen privat secara langsung. |
