# Analisis Visual & Spesifikasi Teknis UI — REF-01 (LX NEXUS Lobby)

> **Acuan Gambar:** `REF-01` (`Desain Mockup Dashboard.jpg` / `luxury_elite_command_hub.png`)  
> **Modul:** Lobby / Member Command Hub (`LX-NXS-A01`)  
> **Estetika Utama:** Cinematic Tactical Military Game Launcher (Terinspirasi PS5 Home, XMB & Modern AAA FPS Command Hub)  
> **Resolusi Acuan:** `1920×1080` (16:9 Desktop Full-Bleed)

---

## 1. Bedah Komposisi & Atmosfer Latar (Environmental Art Direction)

Desain menggunakan pendekatan **full-bleed cinematic diegetic staging**, di mana seluruh antarmuka HUD (*Heads-Up Display*) melayang di atas adegan markas militer 3D yang hidup, namun tetap menjaga kontras keterbacaan teks melalui teknik *depth-of-field* dan *localized scrim*.

* **Lapisan Latar Belakang (Background & Midground Layer):**
  * **Setting:** Markas militer futuristik (**LUXURY ELITE COMMAND BASE**) di lembah pegunungan bersalju yang terjal pada waktu malam/senja berkabut (*tactical night-blue*).
  * **Arsitektur & Properti Detail:**
    * **Hangar Utama (Kanan-Tengah):** Struktur beton masif bertingkat dengan spanduk vertikal raksasa berwarna hitam-emas berlogo sayap & mahkota **LX** yang disorot lampu hangat (*amber floodlight*) dari bawah.
    * **Gedung Kendali (Kanan Bawah):** Fasad beton miring dengan papan nama bercahaya emas **`LUXURY ELITE`** dan sub-teks **`COMMAND BASE ///`**. Di lantai dasarnya terdapat jendela kaca panoramik berpendar *tactical cyan* (`#38BDF8`) yang memperlihatkan siluet beberapa operator di depan layar monitor.
    * **Atap & Perimeter:** Antena parabola satelit besar di sudut kanan atas, menara komunikasi dengan lampu peringatan aviasi merah kecil, serta deretan bendera vertikal kecil berlogo **LX** di sepanjang tembok perimeter.
    * **Elemen Langit:** Satu unit helikopter taktis melayang di area langit tengah-atas di antara awan gelap dan puncak gunung bersalju.
  * **Pencahayaan Lingkungan:** Dominasi *cool slate blue* (`#0A1522` hingga `#1B3148`) yang dikontraskan secara dramatis oleh pendaran *amber-gold* (`#E9BA59`) pada hangar/spanduk dan *cyan glow* (`#44D9F2`) pada ruang kendali.
* **Lapisan Latar Depan (Foreground Framing & Depth):**
  * **Sisi Kiri:** Sosok *tactical operator* skala *medium close-up* mengenakan helm tempur, *tactical headset*, rompi tempur, dan *patch* bahu persegi berbingkai emas bertuliskan **`LX`** berdiri menghadap ke kanan. Posisinya membingkai sisi kiri layar dan tumpang-tindih tipis di belakang tepi kiri kartu **Next Match**.
  * **Sudut Kanan Bawah:** Peti perlengkapan taktis (*tactical crate*) dalam kondisi *out-of-focus* (*bokeh foreground*) untuk menambah kedalaman ruang 3D.
* **Perlakuan Scrim / Overlay Keterbacaan:**
  * **Top Scrim:** Gradasi gelap vertikal dari `rgba(4, 9, 16, 0.94)` pada tinggi `0–140px` menuju transparan agar *Top Header* dan *Navigation Strip* memiliki kontras maksimal.
  * **Hero Backdrop Dimming:** Area langit dan kabut di belakang teks `WELCOME TO LUXURY ELITE` dibuat lebih gelap dan rendah saturasi.

---

## 2. Bedah Struktur Tata Letak (Spatial & Grid Architecture)

```text
+----------------------------------------------------------------------------------------------------------+
| [TOP HEADER BAR - Tinggi ~64px]                                                                          |
| [Emblem LX] LUXURY ELITE       | LX NEXUS                       [Bell•] [Mail] | [Ava] iRzell    LV. 67  |
|             — GAMING COMMUNITY — MEMBER COMMAND HUB                            |       ● LX Member [===]▼|
+----------------------------------------------------------------------------------------------------------+
| [GLOBAL PARALLELOGRAM TILE BAR - 7 Menu Sejajar Horizontal, Tinggi ~74px, skewX(-12deg)]                 |
| /[🏠 LOBBY]/ /[⚔️ SCRIM CENTER]/ /[👥 ROSTER]/ /[📊 BATTLE RECORDS]/ /[▶ MEDIA VAULT]/ /[◈ COMMAND CENTER]/ /[⚙ SYSTEM]/ |
+----------------------------------------------------------------------------------------------------------+
|                                                                                                          |
|       WELCOME TO ///                                                                                     |
|       LUXURY ELITE  (Extra-Bold Italic Gold Metallic Display)                                            |
|       / Command Hub pribadimu di Luxury Elite — kelola aktivitas, tim, dan perjalanan kompetitifmu...     |
|                                                                                                          |
|   +--------------------------------------------+  +--------------------------+  +----------------------+ |
|   | [📅 NEXT MATCH]                         ///|  | [📋 DAILY BRIEFING]   ///|  | [👥 ROSTER STATUS]///| |
|   |--------------------------------------------|  | ◇ Scrim internal: 1...   |  |                      | |
|   |  (Blue Tint)        VS       (Crimson Tint)|  | ◇ Konfirmasi roster...   |  |  24 / 26    ( 92% )  | |
|   |  [Operator]  [LX]  /  \  [P]   [Operator]  |  | ◇ Update patch game...   |  |  Member Aktif READY  | |
|   |              LX          PR1ME             |  | ◇ Briefing taktik...     |  +----------------------+ |
|   |         LUXURY ELITE                       |  +--------------------------+                           |
|   |--------------------------------------------|  +----------------------------------------------------+ |
|   | 📅 DATE         | 🕒 OPEN ROOM | ▶ START | ⌖ MODE |  | [📈 RECENT ACTIVITY]                Lihat Semua >| |
|   | Sab, 25 Jan 2025| 19:30 WIB   | 20:00 WIB| Warfare|  | 🏆 Jadwal match vs PR1ME telah...   5 menit lalu | |
|   +--------------------------------------------+  | 👥 Fayennn bergabung ke roster...  42 menit lalu | |
|                                                   | ▶  Highlight Scrim vs VORTEX...       1 jam lalu | |
|                                                   +----------------------------------------------------+ |
+----------------------------------------------------------------------------------------------------------+
| /// LX NEXUS  v2.0  |  LUXURY ELITE MEMBER PLATFORM ///                                                  |
+----------------------------------------------------------------------------------------------------------+
```

---

## 3. Spesifikasi Komponen & Detail Mikro (Extreme Pixel Breakdown)

### 3.1. Top Utility Header Bar (`height: 64px`, `padding: 0 32px`)
* **Cluster Kiri (Brand & Platform Identity):**
  * **Logo Utama:** Emblem sayap & mahkota emas dengan huruf **`LX`** di tengah (`~42×42px`).
  * **Wordmark Komunitas:**
    * Baris 1: `LUXURY ELITE` (Uppercase, *geometric sans-serif*, `font-weight: 500`, `letter-spacing: 0.14em`, putih `#F8FAFC`).
    * Baris 2: `— GAMING COMMUNITY —` (Ukuran mikro `9px`, `letter-spacing: 0.22em`, abu-abu `#94A3B8`, diapit garis tipis).
  * **Divider Vertikal:** Garis tipis `1px` tinggi `32px` warna `rgba(255, 255, 255, 0.22)`.
  * **Wordmark Platform:**
    * Baris 1: `LX NEXUS` (*Bold Italic*, gradasi emas metalik `#FFF0C2` → `#E9BA59`, `letter-spacing: 0.08em`).
    * Baris 2: `MEMBER COMMAND HUB` (`9.5px`, `letter-spacing: 0.28em`, abu-abu terang `#CBD5E1`).
* **Cluster Kanan (Utility & User Profile Capsule):**
  * **Ikon Notifikasi:** Lonceng (*outline* putih tipis) dengan titik indikator emas bercahaya (`6px`) di sudut kanan atas.
  * **Ikon Pesan:** Amplop (*outline* putih tipis).
  * **Divider Vertikal:** Garis tipis `1px` (`rgba(255, 255, 255, 0.18)`).
  * **Kapsul Profil:**
    * **Avatar:** Foto operator taktis `40×40px`, sudut sedikit membulat (`4px`), bingkai emas `1.5px solid #E9BA59`.
    * **Identitas:** Nama `iRzell` (`14px`, *semi-bold*, putih) di atas status `● LX Member` (titik hijau `#22C55E` + teks `11px` abu-abu terang).
    * **Indikator Level:** Label `LV. 67` (`11px`, *bold*, emas `#E9BA59`) rata kanan di atas *progress bar* horizontal tipis (`height: 4px`, lebar `~72px`, terisi ~80% gradasi emas bercahaya di atas trek gelap).
    * **Dropdown:** Ikon panah bawah segitiga kecil (`▼`) di ujung paling kanan.

### 3.2. Global Navigation Strip (7 Parallelogram Tiles, `height: 74px`)
* **Geometri:** 7 buah jajar genjang penuh dari kiri ke kanan dengan kemiringan seragam `transform: skewX(-12deg)` dan jarak antar-tile (`gap: 10px`). Konten di dalam (ikon + teks) dikembalikan tegak menggunakan `transform: skewX(12deg)`.
* **Daftar Menu & Ikonografi (Kiri ke Kanan):**
  1. **`LOBBY`** *(Active State)* — Ikon Rumah (*solid*).
  2. **`SCRIM CENTER`** — Ikon Pedang Bersilang (*crossed swords*).
  3. **`ROSTER`** — Ikon Grup 3 Orang (*users*).
  4. **`BATTLE RECORDS`** — Ikon Grafik Batang (*bar chart*).
  5. **`MEDIA VAULT`** — Ikon Tombol Play di dalam layar persegi (*video play*).
  6. **`COMMAND CENTER`** — Ikon Lapisan Bertumpuk (*layers/diamonds*).
  7. **`SYSTEM`** — Ikon Roda Gigi (*cog/gear*).
* **Styling State Aktif (`LOBBY`):**
  * **Latar:** Gradasi hangat emas-gelap transparan (`linear-gradient(180deg, rgba(233,186,89,0.28) 0%, rgba(166,117,33,0.18) 65%, rgba(233,186,89,0.45) 100%)`) dengan kilau diagonal halus.
  * **Border & Glow:** Bingkai terang `#FFE6A3` (`1.5px`) dengan *outer glow* `0 0 18px rgba(233, 186, 89, 0.45)`, *inner glow* halus, serta bilah aksen terang tebal (`3px`) di tepi bawah.
* **Styling State Non-Aktif:**
  * **Latar:** *Frosted dark slate glass* (`rgba(11, 21, 34, 0.72)` + `backdrop-filter: blur(10px)`).
  * **Border:** `1px solid rgba(148, 163, 184, 0.28)` dengan *inner top highlight* sangat tipis.
  * **Konten:** Ikon monokrom perak-putih (`22px`) di atas label kapital `11px` (`letter-spacing: 0.08em`, *semi-bold*).

### 3.3. Hero Headline Zone
* **Baris 1:** `WELCOME TO` (`24px–28px`, *bold italic*, putih bersih `#FFFFFF`, *tracking* lebar) diikuti 3 garis miring emas **`///`** (`#E9BA59`).
* **Baris 2:** `LUXURY ELITE` (`58px–68px`, *extra-bold italic*, *all-caps*, gradasi logam vertikal `#FFF3C4` → `#E9BA59` → `#B58124`, dengan `drop-shadow(0 6px 18px rgba(0,0,0,0.65))`).
* **Baris 3 (Subjudul):** Diawali garis miring/aksen tipis emas `/` (`#E9BA59`), diikuti teks:
  > *"Command Hub pribadimu di Luxury Elite — kelola aktivitas, tim, dan perjalanan kompetitifmu di satu tempat."* (`13px–14px`, `#E2E8F0`).

### 3.4. Asymmetric Command Grid (Main Dashboard Panels)
Seluruh kartu menggunakan estetika **tactical chamfered corners** (sudut terpotong miring 45° menggunakan `clip-path` pada sudut kiri-atas dan kanan-bawah).

#### A. Kartu Kiri (~45% lebar): `NEXT MATCH` (Hero Spotlight Card)
* **Bingkai:** Border emas metalik penuh (`1.5px solid #E9BA59`) dengan *outer amber glow* lembut dan aksen sudut terang di tepi bawah.
* **Header Bar (`height: 44px`):** Latar gelap transparan dengan ikon kalender emas + teks **`NEXT MATCH`** (*bold italic*, emas terang) di kiri, serta ornamen 3 garis miring **`///`** di kanan.
* **Visual Versus Arena (Tengah):**
  * **Split Kiri (Tim LX):** Nuansa warna *tactical steel blue*, menampilkan siluet samping (*side profile*) operator taktis menghadap ke kanan, ditimpa emblem sayap & mahkota emas **LX**, teks **`LX`** (putih tebal), dan sub-teks **`LUXURY ELITE`** (emas/putih kecil berjarak).
  * **Tengah (Clash Divider):** Teks **`VS`** (*bold italic*, emas bercahaya) yang dibelah efek kilatan energi vertikal tipis.
  * **Split Kanan (Tim Lawan):** Nuansa warna *crimson/maroon gelap*, menampilkan siluet samping operator taktis menghadap ke kiri, ditimpa logo geometris huruf **P** putih beraksen merah dan teks **`PR1ME`** (putih tebal).
* **Metadata Footer Strip (Bawah Kartu):**
  * Bar gelap (`rgba(6, 12, 20, 0.88)`) terbagi menjadi **4 kolom sejajar** dengan pemisah vertikal tipis `1px solid rgba(255,255,255,0.12)`:
    1. Ikon Kalender emas | `DATE` (label kecil abu-abu) → **`Sab, 25 Jan 2025`** (putih tebal)
    2. Ikon Jam emas | `OPEN ROOM` → **`19:30 WIB`**
    3. Ikon Play segitiga emas | `START GAME` → **`20:00 WIB`**
    4. Ikon Crosshair/Target emas | `MODE` → **`Warfare`**

#### B. Kartu Kanan Atas-Kiri (~56% dari kolom kanan): `DAILY BRIEFING`
* **Latar & Tekstur:** Panel kaca gelap (`rgba(10, 19, 31, 0.82)`) dengan *background image* redup ruang kendali taktis & peta holografis biru di sisi kanan kartu.
* **Header:** Ikon *clipboard* emas + **`DAILY BRIEFING`** (putih *bold uppercase*) + aksen **`///`** emas di kanan, dipisahkan garis tipis horizontal.
* **Konten (4 Poin dengan Bullet Wajik Emas Berongga `◇`):**
  1. `Scrim internal: 1 slot tersisa (malam ini)`
  2. `Konfirmasi roster untuk match vs PR1ME`
  3. `Update patch game: v1.8.4 (Warfare)`
  4. `Briefing taktik akan dibagikan di Command Center`

#### C. Kartu Kanan Atas-Kanan (~44% dari kolom kanan): `ROSTER STATUS`
* **Latar:** Panel kaca gelap seragam dengan `DAILY BRIEFING` dan border `1px solid rgba(148, 163, 184, 0.28)`.
* **Header:** Ikon grup emas + **`ROSTER STATUS`** (putih *bold uppercase*) + aksen **`///`** emas di kanan.
* **Konten (2 Kolom Flex):**
  * **Kiri:** Angka metrik utama **`24`** (`36px`, *bold italic*, emas `#E9BA59`) berdampingan dengan **`/ 26`** (`18px`, abu-abu terang `#94A3B8`), dan label **`Member Aktif`** (`12px`, `#CBD5E1`) di bawahnya.
  * **Kanan:** Cincin progres melingkar (*radial progress ring*, diameter `~78px`, ketebalan `6px`) berwarna *tactical cyan* bercahaya (`#38BDF8` / `#44D9F2`) terisi `92%` di atas trek gelap. Di tengah cincin terdapat teks **`92%`** (putih tebal) di atas **`READY`** (`9.5px`, *cyan* kapital).

#### D. Kartu Kanan Bawah (100% dari kolom kanan): `RECENT ACTIVITY`
* **Latar & Tekstur:** Panel kaca gelap dengan *background image* redup siluet pasukan operator berdiri di dalam hangar menghadap spanduk **LX** bercahaya.
* **Header:** Ikon detak jantung (*pulse/activity*) emas + **`RECENT ACTIVITY`** di kiri, dan tautan **`Lihat Semua >`** (`11px`, putih-emas dengan ikon chevron) di kanan.
* **Konten (3 Baris Aktivitas dengan Divider Tipis `rgba(255,255,255,0.08)`):**
  1. Ikon Piala emas (`🏆`) | `Jadwal match vs PR1ME telah dipublikasikan.` | **`5 menit lalu`** (rata kanan, abu-abu redup)
  2. Ikon Grup/Member emas (`👥`) | `Fayennn bergabung ke roster Luxury Elite.` | **`42 menit lalu`**
  3. Ikon Play segitiga emas (`▶`) | `Highlight Scrim vs VORTEX telah diunggah di Media Vault.` | **`1 jam lalu`**

### 3.5. Bottom Footer Bar
* Teks tipis rata kiri di bagian paling bawah layar:
  `/// LX NEXUS  v2.0  |  LUXURY ELITE MEMBER PLATFORM ///` (`10px`, `letter-spacing: 0.16em`, abu-abu `#64748B`).

---

## 4. Palet Warna & Token Desain (Extracted Visual Tokens)

| Token / Elemen | Nilai Warna / CSS | Penggunaan Spesifik |
|---|---|---|
| `--bg-canvas` | `#060C14` | Dasar kanvas & bayangan terdalam |
| `--surface-glass` | `rgba(10, 19, 31, 0.80)` | Latar panel kartu (`Daily Briefing`, `Roster`, `Activity`) |
| `--surface-nav-idle` | `rgba(11, 21, 34, 0.72)` | Latar tile navigasi non-aktif + `blur(10px)` |
| `--gold-primary` | `#E9BA59` | Bingkai `Next Match`, ikon kartu, angka `24`, `LX NEXUS` |
| `--gold-highlight` | `#FFF3C4` | Puncak gradasi teks `LUXURY ELITE` & kilau border tile aktif |
| `--gold-deep` | `#A67521` | Dasar gradasi logam & bayangan aksen emas |
| `--cyan-tactical` | `#38BDF8` / `#44D9F2` | Cincin progres `92% READY` & pendaran jendela markas |
| `--crimson-versus` | `#991B1B` / `#DC2626` | Nuansa split sisi lawan (`PR1ME`) pada banner Versus |
| `--status-online` | `#22C55E` | Titik status hijau pada profil `● LX Member` |
| `--border-glass` | `rgba(148, 163, 184, 0.28)` | Garis tepi panel sekunder & tile navigasi non-aktif (`1px`) |

---

## 5. Audit Penyelarasan dengan Master Design Brief (Koreksi Wajib untuk Produksi)

Sesuai **Bagian 0 & 4.2 Master UI/UX Design Brief**, meskipun estetika visual `REF-01` disetujui sebagai acuan utama *pixel-perfect*, beberapa elemen data statis pada gambar merupakan artefak *concept art* yang **wajib dikoreksi** saat implementasi ke kode produksi:

| Elemen pada Gambar `REF-01` | Status di Brief | Tindakan Penyesuaian pada Kode UI Produksi |
|---|---|---|
| Tanggal `Sab, 25 Jan 2025` pada kartu `NEXT MATCH` | **Artefak Concept Art** | Wajib diganti ke *fixture* resmi pemilik: **`Rab, 09 Des 2026`** serta menambahkan lencana/badge **`DEMO`** di pojok kanan atas header kartu `NEXT MATCH`. |