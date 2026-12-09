# Analisis Visual & Spesifikasi Teknis UI — REF-01 (LX NEXUS Lobby)

> **Acuan Gambar:** `REF-01` (`luxury_elite_command_hub.png` / `image_c2ae36.jpg`)  
> **Modul:** Lobby / Member Command Hub (`LX-NXS-A01`)  
> **Estetika Utama:** Cinematic Tactical Military Game Launcher (Terinspirasi PS5 Home & XMB)

---

## 1. Bedah Komposisi & Atmosfer Latar (Environmental Art Direction)

Gambar referensi menggunakan pendekatan **full-bleed cinematic backdrop** di mana antarmuka UI mengambang di atas adegan dunia (*diegetic staging*) tanpa menghilangkan keterbacaan teks:

* **Lapisan Latar Belakang (Background Layer):**
  * **Setting:** Markas militer futuristik (*Luxury Elite Command Base*) di kawasan pegunungan bersalju saat senja/malam (*dusk/night tactical blue*).
  * **Arsitektur & Properti:** Hangar beton besar di sisi kanan dengan spanduk vertikal raksasa berlogo mahkota **LX** emas, stasiun radar satelit di atap kanan atas, jendela ruang kendali berpendar *cyan* di lantai dasar dengan siluet operator, serta helikopter taktis melayang di langit tengah-atas.
  * **Pencahayaan Lingkungan:** Dominasi *cool slate blue* (`#0D1B2A` hingga `#1B3148`) yang dikontraskan dengan titik lampu sorot hangat *amber-gold* (`#E9BA59`) pada dinding hangar dan spanduk LX.
* **Lapisan Latar Depan Kiri (Foreground Framing):**
  * Siluet *tactical operator* mengenakan helm tempur, *headset* komunikasi, dan *patch* bahu emas bertuliskan **LX** berdiri menghadap ke kanan di sisi kiri layar (dari bahu hingga pinggang). Elemen ini berfungsi sebagai bingkai alami (*framing*) yang mengarahkan pandangan mata ke judul utama dan kartu **Next Match**.
* **Perlakuan Scrim / Overlay Keterbacaan:**
  * Bagian atas (di bawah *top bar*) diberi gradasi gelap vertikal (`linear-gradient` dari `rgba(5, 10, 18, 0.88)` ke transparan) agar teks navigasi tidak bertabrakan dengan langit dan pegunungan.
  * Di belakang area judul `WELCOME TO LUXURY ELITE`, awan/kabut pegunungan sengaja dibuat berdesaturasi rendah dan lebih gelap untuk menjaga kontras huruf putih dan emas.

---

## 2. Bedah Struktur Tata Letak (Spatial & Grid Architecture)

```text
+---------------------------------------------------------------------------------------------------+
| [TOP HEADER BAR - Tinggi ~64px]                                                                   |
| (Logo LX + Luxury Elite) | (LX NEXUS · Member Command Hub)          [Bell] [Mail] [Avatar·iRzell] |
+---------------------------------------------------------------------------------------------------+
| [GLOBAL PARALLELOGRAM TILE BAR - 7 Menu Sejajar Horizontal]                                       |
| / LOBBY /  / SCRIM CENTER /  / ROSTER /  / BATTLE RECORDS /  / MEDIA VAULT /  / COMMAND / /SYS/   |
+---------------------------------------------------------------------------------------------------+
|                                                                                                   |
|  WELCOME TO ///                                                                                   |
|  LUXURY ELITE  (Italic Bold Gold Metallic Display)                                                |
|  | Command Hub pribadimu di Luxury Elite — kelola aktivitas, tim, dan perjalanan kompetitifmu...   |
|                                                                                                   |
|  +------------------------------------------+  +-----------------------+  +---------------------+ |
|  | [NEXT MATCH] (Gold Frame + Chamfer)      |  | [DAILY BRIEFING]      |  | [ROSTER STATUS]     | |
|  |                                          |  | • Bullet list taktis  |  |  24 / 26  (92% Ring)| |
|  |  [LX LOGO]    VS    [PR1ME LOGO]         |  +-----------------------+  +---------------------+ |
|  |  (Blue Tint)        (Crimson Tint)       |  +------------------------------------------------+ |
|  |                                          |  | [RECENT ACTIVITY]                 Lihat Semua >| |
|  +------------------------------------------+  | • Row 1 (Icon + Text + Timestamp)              | |
|  | DATE | OPEN ROOM | START GAME | MODE     |  | • Row 2 (Icon + Text + Timestamp)              | |
|  +------------------------------------------+  | • Row 3 (Icon + Text + Timestamp)              | |
+---------------------------------------------------------------------------------------------------+
| /// LX NEXUS v2.0 | LUXURY ELITE MEMBER PLATFORM ///                                              |
+---------------------------------------------------------------------------------------------------+
```

### Rincian Proporsi Grid
1. **Top Utility Header (`64px`):**
   * **Kiri:** Emblem perisai/mahkota emas LX + teks bertumpuk `LUXURY ELITE` / `— GAMING COMMUNITY —`, dipisahkan garis vertikal tipis `1px solid rgba(255,255,255,0.18)` dengan wordmark emas `LX NEXUS` dan subjudul `MEMBER COMMAND HUB`.
   * **Kanan:** Ikon utilitas (*Notification Bell* dengan titik indikator emas, *Message Envelope*), lalu kapsul profil pengguna (`40×40px` avatar taktis berbingkai emas, nama `iRzell`, indikator status hijau `LX Member`, serta *progress bar* dan label `LV. 67` dengan panah dropdown).
2. **Global Navigation Strip (`72px`):**
   * Terdiri dari **7 tile jajaran genjang (*skewed parallelogram*)** sejajar penuh dari kiri ke kanan dengan sudut kemiringan konsisten (`skewX(-14deg)`), sementara ikon dan label di dalamnya dikembalikan tegak (`skewX(14deg)`).
   * **Tile Aktif (`LOBBY`):** Menggunakan latar gradasi hangat emas-cokelat transparan (`rgba(233, 186, 89, 0.22)`), garis tepi terang emas (`#FFE1A0` / `#E9BA59`), *outer & inner golden glow*, serta bilah aksen terang di sisi bawah.
   * **Tile Non-Aktif (`SCRIM CENTER` s.d. `SYSTEM`):** Latar *frosted dark slate* (`rgba(15, 27, 42, 0.72)` dengan `backdrop-filter: blur(10px)`), garis tepi tipis `rgba(148, 163, 184, 0.25)`, ikon monokrom putih-perak di atas label kapital *tracked-out*.
3. **Hero Headline Zone:**
   * Baris 1: `WELCOME TO` (putih bersih, sans-serif italic tegas) diikuti ornamen tiga garis miring emas `///`.
   * Baris 2: `LUXURY ELITE` (ukuran ekstra besar ~`56px–68px`, *heavy italic*, gradasi metalik emas `#FFF0C2` → `#E9BA59` → `#B8862D` dengan *drop shadow* lembut).
   * Baris 3: Garis aksen vertikal emas `2px` di kiri teks subjudul: *"Command Hub pribadimu di Luxury Elite — kelola aktivitas, tim, dan perjalanan kompetitifmu di satu tempat."*
4. **Asymmetric Command Grid (Bawah Hero):**
   * **Kolom Kiri (~44% lebar):** Kartu **NEXT MATCH** berbingkai emas (`#E9BA59`) dengan sudut bawah-kanan terpotong miring (*chamfered corner*). Terbagi atas:
     * *Header Bar:* Ikon kalender emas + judul `NEXT MATCH` dengan aksen garis miring di kanan.
     * *Visual Versus Arena:* Split latar dua sisi (kiri bernuansa biru taktis dengan siluet operator & logo **LX**, kanan bernuansa merah marun dengan siluet operator & logo **PR1ME**, dipisahkan huruf `VS` emas berpendar di tengah).
     * *Metadata Footer Strip:* 4 kolom sejajar dengan ikon *outline* emas (`DATE`, `OPEN ROOM`, `START GAME`, `MODE`) dipisahkan garis vertikal tipis.
   * **Kolom Kanan (~56% lebar):** Terbagi menjadi dua baris:
     * *Baris Atas (2 Kartu Sejajar):*
       * **DAILY BRIEFING (Kiri, ~56%):** Daftar 4 poin informasi dengan bullet wajik emas (`◆`) di atas latar bergambar ruang kendali taktis redup.
       * **ROSTER STATUS (Kanan, ~44%):** Menampilkan angka besar emas `24` `/ 26` (`Member Aktif`) di sebelah kiri dan indikator cincin melingkar *cyan* (`#44D9F2`) bertuliskan `92% READY` di sebelah kanan.
     * *Baris Bawah (1 Kartu Lebar Penuh):*
       * **RECENT ACTIVITY:** Header dengan ikon detak jantung (*pulse*), judul, dan tautan `Lihat Semua >`. Berisi 3 baris aktivitas dengan ikon emas di kiri, teks keterangan di tengah, dan waktu relatif rata kanan di atas latar siluet pasukan hangar.

---

## 3. Palet Warna & Efek Pencahayaan (Extracted Visual Tokens)

| Elemen | Kode Warna | Keterangan Penggunaan |
|---|---|---|
| **Deep Space Navy** | `#060C14` | Dasar kanvas & bayangan terdalam |
| **Tactical Slate Glass** | `rgba(13, 24, 38, 0.78)` | Latar panel kartu (`Daily Briefing`, `Roster`, `Activity`) |
| **Primary Metallic Gold** | `#E9BA59` | Bingkai `Next Match`, tile aktif, teks `LX NEXUS`, angka utama |
| **Champagne Highlight** | `#FFF0C4` | Kilau tepi atas tile aktif & puncak gradasi teks `LUXURY ELITE` |
| **Deep Bronze Gold** | `#9E7222` | Bayangan gradasi logam & border sekunder |
| **Tactical Cyan Glow** | `#38BDF8` / `#44D9F2` | Cincin progres `92% READY` & pendaran jendela markas |
| **Versus Crimson Accent** | `#DC2626` / `#7F1D1D` | Latar split sisi lawan (`PR1ME`) pada banner Versus |
| **Glass Border** | `rgba(148, 163, 184, 0.24)` | Garis tepi panel sekunder (`1px`) |

---

## 4. Audit Penyelarasan dengan Master Design Brief (Koreksi Wajib untuk Produksi)

Sesuai **Bagian 0 & 4.2 Master UI/UX Design Brief**, meskipun estetika visual `REF-01` disetujui sebagai arah utama, beberapa elemen data di dalam gambar merupakan artefak *concept art* yang **harus dikoreksi** saat diimplementasikan ke UI nyata:

| Elemen pada Gambar `REF-01` | Status di Brief | Tindakan Penyesuaian pada Kode UI |
|---|---|---|
| Tanggal `Sab, 25 Jan 2025` | **Artefak Concept Art** | Diganti ke *fixture* resmi pemilik: `Rab, 09 Des 2026` dengan badge **`DEMO`**
