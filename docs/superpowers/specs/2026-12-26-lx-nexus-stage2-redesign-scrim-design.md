# LX Nexus Tahap 2: Desain Ulang, Scrim Center, dan Battle Records — Design

Status: tampilan dan alur mockup disetujui owner 26 Desember 2026 ("oke saya setuju"). Bagian "Penyesuaian setelah memeriksa kode" di bawah menunggu persetujuan bersama rencana kerja. Belum ada kode.

## Intent

Owner menilai tampilan Tahap 1 terlalu jauh dari `docs/design/lx-nexus-preview.html` dan meminta desain ulang yang sesuai referensi, tanpa unslop. Alur, menu, hak akses, dan data tetap mengikuti web app. Pengurus mendapat satu alur scrim tanpa halaman yang berulang.

Acuan tampilan: mockup `.omc/nexus-redesign/index.html`, yang disalin ke `docs/design/lx-nexus-stage2-mockup/` pada PR ini.

## Goals

- Kerangka, Lobby, Scrim Center, halaman match, dan Battle Records terlihat seperti mockup.
- Setiap match punya satu halaman kerja. Setiap match yang belum selesai berada di tepat satu daftar.
- Delapan modul, alamat menu, dan hak akses tidak berubah.

## Non-goals

- Susunan isi Jadwal LX, Roster, Akun, Konten Publik, dan Sistem. Halaman itu hanya ikut berubah lewat kerangka dan token bersama.
- Fitur lineup per match, win streak, MVP, catatan VOD bermenit, galeri media lintas match.
- Discord, pengiriman Fonnte otomatis, dependency baru, migrasi, website publik.

## Anti-goals

- Data contoh di produk. Nama dan angka mockup hanya untuk peragaan.
- WR untuk Operation.
- Data khusus pengurus terlihat oleh anggota.

## Approaches

1. **Pakai ulang endpoint dan komponen yang ada, susun ulang halamannya (dipilih).** Aturan bisnis yang sudah teruji tidak disentuh. Halaman lama menjadi pengalihan.
2. Tulis ulang modul Scrim. Lebih bersih, tetapi aturan jadwal, RSVP, dan hasil harus dibuktikan dari awal.
3. Hanya ganti warna. Cepat, tetapi empat halaman yang tumpang tindih tetap ada.

## Gaya bersama

- **Token gelap:** kanvas `#020612`, panel `#090b10`, terangkat `#111625`, garis `rgb(148 163 184 / 14%)`, cyan `#22d3ee`, emas `#d4af37`, hijau `#10b981`, merah `#ef4444`, amber `#f59e0b`. Kartu 10px, tombol 8px.
- **Token terang:** kanvas `#f1f5f9`, panel `#ffffff`, terangkat `#f8fafc`. Teks cyan dan emas memakai `#086b83` dan `#76500f` yang ada sekarang, karena warna terang referensi kurang kontras untuk teks kecil.
- **Latar:** kisi cyan 40px pada 3,8% dan dua cahaya radial; cahaya hanya pada mode gelap.
- **Kartu HUD:** sudut cyan kiri atas dan emas kanan bawah, 10px, garis 2px.
- **Label:** JetBrains Mono, kapital, renggang, minimal 11px. Judul Instrument Sans tebal. Eyebrow berpola `[01] // LOBBY & COMMAND HUB`.
- **Tombol:** emas untuk membuat scrim, cyan untuk tindakan utama, garis untuk tindakan lain, merah untuk menutup atau membatalkan.
- Target sentuh 44px di bawah 768px dan 36px pada desktop. Fokus keyboard terlihat. Animasi mati pada `prefers-reduced-motion`.
- Semua token dan kelas tetap dibatasi ke `.lx-nexus-shell`.

## Kerangka

| No | Modul | Grup | Role |
|---|---|---|---|
| 01 | Lobby & Command Hub | Core Hub | semua |
| 02 | Scrim Center & RSVP | Operations | semua |
| 03 | Jadwal LX (WIB) | Operations | semua |
| 04 | Battle Records & WR | Operations | semua |
| 05 | Roster & Tim | People & Roster | semua |
| 06 | Akun & Pengurus | People & Roster | admin |
| 07 | Konten Publik | Public & Governance | admin |
| 08 | Sistem | Public & Governance | admin |

- Id modul, alamat, tab, dan pencocokan alamat lama tidak berubah. Hanya nomor, label, dan nama grup yang berubah.
- Header: logo LX asli dalam bingkai emas, "LX // NEXUS", empat tautan cepat (Lobby, Scrim, Jadwal LX, Roster), tema, View As, akun. Rail bawah memuat role dan "Developed by iRzell".
- Bilah divisi tampil pada `/dashboard`, `/scrims`, dan `/battle-records`. Pilihannya disimpan di parameter `division` dan terbawa di antara ketiganya. Filter divisi di dalam halaman dihapus. Angka seperti (20+5) diambil dari kuota sistem.
- HP: navigasi bawah yang ada dipertahankan dengan gaya baru. Mockup hanya memperlihatkan tombol menu.

## Lobby

- Panel match, kartu divisi, Perlu Ditindak, Agenda, Hasil Terbaru, dan Roster sesuai mockup.
- **RSVP:** tombol IN / TENTATIVE / OUT dengan jumlahnya. IN berwarna cyan sampai pengguna menjawab. Aturan tampil tidak berubah.
- **Kesiapan hadir:** jumlah IN dibanding kuota starter dan cadangan satu tim di divisi itu. Bila RSVP tidak tampil atau kuota nol, bar tidak ditampilkan.
- **Perlu Ditindak (admin):** Belum dijadwalkan, Hasil belum final, Pemain belum berdivisi. Angka sama dengan daftar yang dibuka. Item bernilai nol tidak ditampilkan; semuanya nol menampilkan "Tidak ada tugas menunggu".
- **Untuk Anda (member):** tim saya, RSVP belum dijawab untuk match berikutnya, dan agenda 7 hari.
- **Divisi dipilih:** match, kartu, hasil, agenda (agenda umum tetap tampil), dan dua tugas scrim mengikuti divisi. Roster tidak ikut berubah.

## Scrim Center

`/scrims?tab=` dengan satu halaman untuk semua role.

| Tab | Isi | Role |
|---|---|---|
| Mendatang & RSVP (`next`) | terjadwal dan belum selesai: CONFIRMED, LIVE; admin juga melihat PENDING | semua |
| Belum Dijadwalkan (`plan`) | belum ada jadwal: BID, NEGOTIABLE, PENDING, CONFIRMED, LIVE | admin |
| Perlu Hasil (`result`) | jadwal sudah lewat tetapi belum COMPLETED, atau COMPLETED dan revisi terakhir belum final | admin |
| Semua Match (`all`) | semua status, cari lawan, filter status | admin |

- 20 match per halaman. Tab admin untuk pengguna tanpa izin kembali ke `next`.
- Alasan pada Perlu Hasil: "Belum dikonfirmasi", "Skor belum lengkap", atau "Belum final".
- **Tutup Negosiasi:** untuk match belum terjadwal berstatus BID, NEGOTIABLE, PENDING, atau CONFIRMED. Alasan wajib, maksimal 200 karakter. Status menjadi DECLINED, tercatat di log, dan match tetap dapat dicari di Semua Match.

## Halaman match (admin)

`/management/scrims/{match}?step=` dengan empat langkah. Match baru memakai `/management/scrims/builder`.

| Langkah | Isi | Asal |
|---|---|---|
| Kesepakatan (`agreement`) | lawan, divisi, tim, status, format, map, sisi, kontak PIC, catatan | formulir builder |
| Jadwal (`schedule`) | Open Room, selesai, Start Game, konfirmasi, batalkan | `Schedule`, endpoint cancel |
| Hasil (`result`) | skor, simpan, finalisasi, koreksi, riwayat revisi | `Results` |
| Media (`media`) | unggah, VOD, visibilitas | `MediaVault` |

- Tanpa `step`, halaman membuka langkah yang perlu dikerjakan.
- Setelah dijadwalkan, Kesepakatan hanya bisa dibaca, sama seperti aturan server sekarang.
- Match CANCELLED dan DECLINED hanya bisa dibaca.
- Anggota tidak punya akses. Tombol mereka membuka Jadwal LX.

## Battle Records

- Kartu WR Warfare + Detonation, Warfare, Detonation, dan poin Operation; filter hasil dan pencarian lawan; tabel di desktop dan kartu di HP.
- Kolom baru: Tim LX dan jumlah media yang boleh dilihat anggota.
- Admin mendapat tautan "Kelola" ke halaman match.
- Perhitungan, syarat final, dan halaman 20 baris tidak berubah.

## Penyesuaian setelah memeriksa kode

1. **Lineup dihapus dari langkah Jadwal.** Web belum punya fitur lineup per match, jadi tombol "Ubah Lineup" di mockup tidak dibuat.
2. **RSVP hanya untuk match CONFIRMED.** Mockup memperlihatkan RSVP pada match PENDING; aturan sekarang tidak mengizinkannya dan tetap berlaku. Pengurus melihat "Menunggu konfirmasi" di kartu itu.
3. **Tombol baru "Konfirmasi Match".** Saat ini match PENDING yang sudah dijadwalkan tidak dapat diubah menjadi CONFIRMED: builder menolak match terjadwal dan penjadwalan ulang tidak mengubah status. Satu-satunya jalan adalah membatalkan. Tombol ini mengubah match dan agendanya menjadi confirmed, lalu mencatatnya di log.
4. **Pengurus tanpa 2FA.** `/battle-records` saat ini berakhir 403. Halaman akan menampilkan petunjuk mengaktifkan 2FA dengan tautan ke Pengaturan Keamanan. Data tetap tidak dikirim.

## Alamat lama

| Alamat | Tujuan |
|---|---|
| `/management/scrims` | `/scrims?tab=plan` |
| `/management/scrims/records?tab=matches` | `/scrims?tab=all` |
| `/management/scrims/records` | `/scrims?tab=result` |
| `/management/scrims/records?match=ID` | `/management/scrims/ID?step=result`, atau `step=schedule` bila `tab=matches` |
| `/management/scrims/ID/builder` | `/management/scrims/ID?step=agreement` |

`division` dan `q` ikut terbawa. Pemeriksaan role dan 2FA berjalan sebelum pengalihan.

## Verifikasi

- Pest untuk setiap daftar, perpindahan status, pengalihan, privasi, dan role; tes frontend untuk peta modul.
- QA browser tiga role; gelap dan terang; 390, 768, 1024, 1440px; keyboard; tanpa geser horizontal.
- Tangkapan layar hasil bangun disandingkan dengan mockup dan diperlihatkan kepada owner sebelum meminta merge.
- Merge dan deploy masing-masing memerlukan persetujuan baru.
