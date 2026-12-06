# Phase 1B.4 — Integrasi data resmi LX

Target pengujian [Hostinger development/testing](https://concise-aqua-wolf-03.hostingersite.com/). Gerbang rilis produksi, verifikasi staging resmi, dan penegakan MFA tetap mengikuti [checklist Phase 1B.3](PHASE_1B_3_RELEASE.md). Phase 2 masih terkunci.

## Sumber arsip dan aturan publikasi

Mapping dan salinan konten berasal dari [landing lama af2e602](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/blob/af2e60244f4ebbcd81e7714835a56853ca8e21de/app/Http/Controllers/Public/HomeController.php). Semua 11 WebP diambil dari Git dan cocok SHA-256 dengan versi [8acb4bf](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/tree/8acb4bf2f6731ab19f69d88db66e9268800efd91/public/images/Pengurus). Manifest impor memuat checksum. Impor sumber sekali dan kelola sisanya melalui database. [Manifest resmi](../../database/data/lx-official-1b4.json)

| Urutan | IGN | Jabatan | Divisi organisasi | Pathway | Foto sumber |
|---:|---|---|---|---|---|
| 10 | ``IronFist`LX`` | Leader | COMMAND | Competitive | Iron Fist.webp |
| 20 | ``Ravenix`LX`` | Social Media | DIV SOCMED | Casual | Ravenix.webp |
| 30 | ``Lylith`LX`` | Social Media | DIV SOCMED | Casual | Lylith.webp |
| 40 | ``Cha`LX`` | Social Media | DIV SOCMED | Casual | Cha.webp |
| 50 | ``Rimuru`LX`` | Recruitment | DIV RECRUITMENT | Casual | Rimuru.webp |
| 60 | ``Xua`LX`` | Recruitment | DIV RECRUITMENT | Competitive | Xua.webp |
| 70 | ``iRzell`LX`` | Public Relation | DIV PUBLIC RELATION | Casual | iRzell.webp |
| 80 | ``Tuff`LX`` | Public Relation | DIV PUBLIC RELATION | Competitive | Tuff.webp |
| 90 | ``Kesi`LX`` | Ladies Management | DIV LADIES | Casual | Kesi.webp |
| 100 | ``ASBAK`LX`` | Operation Management | DIV OPERATION | Casual | Asbak.webp |
| 110 | ``Asa`LX`` | Penasihat | ADVISORY | Casual | Asa.webp |

- Profil baru tidak memiliki consent publikasi. Kunci sumber memisahkan profil organisasi dari role website, status akun, pathway, dan divisi game. Profil pengurus resmi dapat disimpan tanpa akun login. Impor membutuhkan akun owner `iRzell` yang sudah aktif dan tidak membuat akun, password, atau APP_KEY.
- Profil existing dicari lewat akun staff dan IGN. Impor mengisi metadata yang belum ada pada adopsi pertama. IGN/jabatan/pathway yang sudah diubah, consent, dan foto existing dipertahankan. Jika profil existing sudah consent tetapi belum memiliki foto, pasang foto melalui dashboard setelah persetujuan. Identitas bentrok atau foto salah checksum menghentikan impor, dan file privat yang dibuat pada upaya tersebut dibersihkan.
- Tiga entri timeline dan empat entri prestasi dipulihkan. Narasi rebrand yang sudah tercatat dan partisipasi DFNC dipublikasikan dari database. Tiga klaim prestasi TBX dengan sumber umum, narasi terkini yang menyebut jumlah divisi/kemitraan, dan arsip ELITE E-SPORT menunggu verifikasi owner sebelum publikasi. Pengaturan rekrutmen existing dipertahankan. [Catatan sumber](../02-reference/LEGACY_TBX_AND_ACHIEVEMENTS.md)
- Di `/superadmin/accounts`, owner dapat mengelola profil publiknya sendiri, pengurus dengan akun, dan pengurus tanpa akun. Formulir memisahkan status akun owner dari izin publikasi. Di `/superadmin/content`, owner dapat mengelola legacy, prestasi, dan sponsor serta menarik publikasi. Rekrutmen tetap di `/management/settings`. Mutasi tercatat di audit log dan tampil pada request publik berikutnya jika sudah disetujui.

## Impor melalui terminal hPanel

1. Pastikan artefak aplikasi cocok dengan kandidat yang lulus CI. Verifikasi document root, perlindungan path privat, dan tak adanya akses ke potret lama. Pertahankan kedua `.htaccess`, database, dan APP_KEY existing. Buat backup database dan private storage, lalu verifikasi prosedur restore sebelum apply.
2. Unggah arsip privat `LX_OFFICIAL_PORTRAITS_af2e602.tar.gz` secara privat. Ekstrak sebelas WebP langsung ke `storage/app/private/lx-official-source/` di luar document root. Jangan taruh di `public/`, direktori lama, atau storage publik. File asli juga dapat diperoleh dari commit sumber pada tabel.
3. Dari root Laravel, periksa `php artisan migrate:status`. Setelah backup dan migrasi prasyarat Phase 1B tersedia, jalankan hanya migrasi tambahan ini jika masih pending.

   ```bash
   php artisan migrate --path=database/migrations/2026_12_06_000001_add_lx_official_content.php --force
   ```

4. Jalankan dry-run, telaah daftar perubahan, lalu gunakan perintah yang sama dengan `--apply` setelah setuju. Direktori privat lain dapat ditentukan dengan `--portraits=/jalur/privat`.

   ```bash
   php artisan lx:import-official --dry-run
   php artisan lx:import-official --apply
   ```

5. Verifikasi jumlah dan audit, lalu rekam persetujuan tiap pengurus sebelum menyalakan publikasi profil. Validasi landing dan roster anonim serta pencabutan consent dari origin dan CDN. Pertahankan publikasi foto lama terblokir. Jika recovery diperlukan, gunakan perbaikan maju atau prosedur restore pada checklist rilis.

## Verifikasi kandidat

- SQLite 89 tes lulus, 812 asersi, dua tes khusus MySQL dilewati. MySQL disposable 8.4.13 meluluskan 41 tes Phase 1B (463 asersi) dan 2 tes engine (43 asersi). Regresi mencakup dry-run, re-run, rollback impor dan pembersihan foto ketika input rusak, akun nullable, guard role, consent, serta proteksi rollback migrasi.
- Impor salinan lokal dari sumber asli menghasilkan 11 foto privat, 11 profil nonpublik, 4 prestasi, 3 entri legacy, dan 1 sponsor arsip. Pengulangan tidak menambah akun, record, foto, atau log audit.
- Build Vite, Pint, Prettier, ESLint, dan pemeriksaan tipe Svelte lulus. Chromium headless memverifikasi landing, kategori roster, editor profil owner, dan editor konten di 1440, 390, serta 430 px. Screenshot sandbox memakai profil tampilan sintetis. File `landing-*.jpg`, `roster-*.jpg`, dan `owner-content-*.jpg` tersedia pada folder artefak `LX_PHASE_1B_4_VISUAL_QA`. Foto asli tetap privat pada pengujian tersebut.
- Hostinger menjawab HTTP 200 sebelum publikasi. SSH menolak koneksi dari Cloud, sehingga backup, migrasi, dan impor host belum dapat dilakukan atau diverifikasi dari sesi ini. Jalankan playbook hPanel setelah akses dan persetujuan tersedia.

## Pengaitan akun dan pemulihan dari Git hosting

Di halaman akun superadmin, pilih role management dan profil resmi yang belum terhubung saat membuat akun baru. Akun management existing tanpa profil dapat ditautkan dari formulir edit akun. Status akun/profil harus selaras; pemilihan tidak mengganti IGN, avatar, consent, atau metadata. Profil owner tidak dapat ditautkan ke akun lain. Akun resmi yang terhubung tidak boleh diturunkan menjadi user melalui editor akun.

Jika checkout hosting masih memiliki objek Git sumber, owner dapat memulihkan WebP asli tanpa mengunduh ulang arsip, tanpa token dan tanpa membuat salinan di public_html. Dari root aplikasi, jalankan pemeriksaan read-only berikut:

```bash
git cat-file -e '8acb4bf2f6731ab19f69d88db66e9268800efd91:public/images/Pengurus/Iron Fist.webp'
```

Jika sukses, setelah document root dan backup diverifikasi, buat direktori privat baru di luar document root dan ekstrak objek Git secara lokal:

```bash
(
set -eu
umask 077
source=8acb4bf2f6731ab19f69d88db66e9268800efd91
dir="$(mktemp -d "$HOME/lx-portraits.XXXXXXXX")"
for name in 'Iron Fist' Ravenix Lylith Cha Rimuru Xua iRzell Tuff Kesi Asbak Asa; do
    git show "$source:public/images/Pengurus/$name.webp" > "$dir/$name.webp"
done
php artisan lx:import-official --portraits="$dir" --dry-run
printf 'Private source directory: %s\n' "$dir"
)
```

Import command memeriksa checksum sumber. Jika objek Git tidak tersedia, hentikan dan gunakan arsip privat yang terverifikasi. Jangan menyalin foto ke document root, mengaktifkan consent secara massal, atau menjalankan apply sebelum backup dan pemeriksaan dry-run.
