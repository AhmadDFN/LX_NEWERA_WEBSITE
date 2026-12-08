# Phase 1B.4 — Integrasi data resmi LX

**Pembaruan 2026-12-08:** lihat [handoff terbaru](HANDOFF_2026-12-06.md) dan bagian status host di bawah. Catatan pengujian sandbox di bawah adalah bukti historis, bukan status host terkini.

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
- Catatan 2026-12-06 tentang SSH yang ditolak berasal dari sesi Cloud dan merupakan bukti historis. Pada 2026-12-08, production diinisialisasi pada MariaDB 12.3.4: database sebelumnya 0 tabel, 10 migrasi selesai, dan schema memiliki 21 tabel. Import resmi diterapkan setelah dry-run: 11 profil Management unpublished, 4 achievement, 3 entri legacy, dan 1 sponsor arsip. Dry-run berikutnya menunjukkan semua item `Keep`; HEAD `/`, `/login`, dan `/roster` merespons 200. Ini bukan bukti backup/restore, authenticated QA, atau sign-off production.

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

## Deployment frontend Hostinger melalui Git

Job `hostinger-assets` membangun paket dari lockfile dengan PHP 8.3 dan Node 22. Paket publik berisi bundel Vite, manifest, font, revisi source dan SHA-256. CI membandingkan file yang akan dideploy dengan hasil rebuild dan menolak manifest tidak lengkap, aset rusak, atau source yang sudah berubah. Laravel memakai `public/lx-build` setelah marker rilis tersedia. Aset lama di `public/build` tidak perlu dihapus dari hosting. Hostinger Git auto-deploy menggunakan `main`; PHP dan aset frontend dikirim bersama oleh checkout tersebut. Node dan perubahan kredensial tidak diperlukan pada hosting.

Setelah perubahan source, maintainer harus mengambil artefak terbaru sebelum merge. Pastikan checkout lokal berada di revisi sumber yang sama dengan run dan working tree bersih. Dari root repo:

```bash
bundle="$(mktemp -d)"
gh run download RUN_ID --name lx-hostinger-frontend --dir "$bundle"
(
    set -eu
    cd "$bundle"
    sha256sum -c SHA256SUMS
)
test "$(git rev-parse HEAD)" = "$(cat "$bundle/source-commit.txt")" &&
    tar -xzf "$bundle/lx-build.tar.gz" -C "$bundle" &&
    node scripts/hostinger-assets.mjs verify "$bundle/lx-build"
```

Setelah verifikasi lulus, ganti isi `public/lx-build` dengan direktori `lx-build` dari paket, commit aset, dan tunggu seluruh pemeriksaan kandidat lulus. Jika web belum beralih setelah merge, gunakan **Deploy** pada integrasi Git hPanel untuk checkout ulang commit `main` yang sama. Periksa `/lx-build/release.json`, checksum aset, dan field `Username or Email` di `/login`. Gunakan revert Git atas pasangan perubahan source dan build atau forward fix tervalidasi jika rilis aplikasi perlu dipulihkan. Pemulihan aset tidak membutuhkan reset database.

### Dry-run official data pada host

Setelah frontend live terverifikasi, periksa backup database dan private storage serta status migrasi. Perintah berikut siap dijalankan dari root Laravel di hPanel:

```bash
(
    set -eu
    php83=/opt/alt/php83/usr/bin/php
    portraits=/home/u925451093/lx-portraits.g4V7wYzN
    test -f artisan
    test -d "$portraits"
    "$php83" artisan migrate:status
    "$php83" artisan lx:import-official --portraits="$portraits" --dry-run
)
```

Dry-run memeriksa checksum setiap foto terhadap manifest resmi. Setelah backup database dan private storage dapat dipulihkan, migrasi prasyarat dan data dasar sudah terverifikasi, serta hasil dry-run ditelaah, jalankan:

```bash
/opt/alt/php83/usr/bin/php artisan lx:import-official --portraits=/home/u925451093/lx-portraits.g4V7wYzN --apply
```

Periksa audit log dan editor profil/konten superadmin setelah apply. Setujui publikasi per profil sesuai persetujuan yang tercatat.

## Host recovery status — 2026-12-06

PR #13 (e194e46) introduced persistent private disk configuration and recovery of missing original avatars. Owner terminal screenshots confirm all 11 files restored to the external local disk after dry-run validation; no profile reimport was required. See [host deployment and post-redeploy acceptance](HOSTINGER_TEST_DEPLOYMENT.md). Owner subsequently reported the docs-only redeploy test was safe; independent HTTP and post-deploy evidence and production gates remain pending. Official target domain: luxuryelite.web.id.
