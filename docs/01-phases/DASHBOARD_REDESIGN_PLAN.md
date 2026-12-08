# LX Dashboard Redesign — usulan Phase 1B.5

Status: owner menyetujui implementasi seluruh dashboard dalam satu branch kandidat, tanpa merge main sebelum QA Hermes dan CI. Pilot tahap 1 menjadi baseline; tahap 2–3 source candidate, tahap 4–5 pending. Referensi owner: video Dashboard V63 (SETTIGATION_video_no_watermark.mp4, durasi 5,7 detik). Tidak menyalin aset, source code, logo atau data bisnis referensi. Video tidak tersedia untuk inspeksi ulang di sesi implementasi ini; gunakan catatan observasi sebelumnya.

## Observasi referensi

- Shell desktop dengan sidebar tetap, panel transparan dan menu aktif berbentuk pill.
- Background soft-focus, frosted-glass cards, radius konsisten, hierarchy tipografi, bento grid.
- Overview: hero/status card besar, panel ringkas di sebelahnya, beberapa KPI card.
- Analytics: KPI cards, bar chart; Clients: horizontal bars dan donut chart.
- Pergantian halaman dan entry cards bertahap, blur visual selama transisi, animasi angka dan grafik.
- Video menampilkan warna rose/burgundy dan contoh bisnis. LX tidak mengambil angka, kalender/jadwal atau fungsi bisnis dari video.

## Arah visual LX — Luxury Glass Command Center

- Adaptasi komposisi, layering dan motion V63, dengan identitas LX yang sudah ada di STACK_AND_DESIGN.md: canvas #020612, surface #090b10/#111625, cyan #22d3ee, gold #D4AF37; rose/burgundy tidak menjadi palet default.
- Gunakan ambient gradient statis, panel translucent yang terbaca, hairline borders dan radius konsisten; blur backdrop dibatasi agar ringan. Hindari efek neon berlebihan dan gambar latar yang mengganggu tabel.
- Heading/body Instrument Sans; label pendek/statistik JetBrains Mono sesuai token existing. Kontras teks dan focus ring jelas, status tidak dibedakan dengan warna saja.
- Satu persistent authenticated shell: sidebar bertingkat berdasarkan effectiveRole, active state, menu profil, header/breadcrumb, role preview banner tetap terlihat. Sidebar dapat collapse dan menjadi drawer mobile; semua fungsi dapat dicapai keyboard.
- Bento overview responsif: greeting/hero + panel status operasional, KPI cards, bar/donut chart, audit activity dan quick actions yang relevan. Grid turun menjadi satu kolom pada HP; tabel/form tetap terbaca dan dapat digunakan.
- Motion menggunakan GSAP yang telah terpasang, gsap.context() + revert, animasi transform/opacity/clip-path; blur statis atau crossfade, jangan animasikan filter/layout berat. Stagger 40–70 ms, transisi sekitar 200–350 ms sebagai target desain. Hormati prefers-reduced-motion; tidak menahan navigasi, fokus atau informasi saat animasi.

## Data dan navigasi per role

| Role | Overview dan modul |
|---|---|
| Superadmin | System Governance, akun dan pengurus, diagnostik, feature flags, konten publik, audit, akses Management. Tampilkan hanya data diagnostik/summary yang benar-benar tersedia dan aman. |
| Management | Command Overview, KPI roster aktif berdasarkan pathway, chart divisi/penempatan, status rekrutmen, aktivitas terbaru; pengurus, roster/tim, impor Excel, akun member, rekrutmen dan log. Existing CommandOverviewController menyediakan pathways, divisions, recruitmentOpen, recent. Penempatan lintas divisi tidak dijumlahkan sebagai jumlah orang unik. |
| Member | Member Center dengan greeting dan akses roster, portal, pengaturan akun. Informasi profil sendiri hanya bila payload sah tersedia; jangan tampilkan statistik admin atau fitur scrim/RSVP yang masih terkunci. |

Chart menggunakan data aktual, skala dan label jujur, empty state jika tidak ada data; tidak membuat data historis/tren fiktif. Grafik ringkas dapat menggunakan CSS/SVG dan GSAP existing tanpa dependency baru. Kalender bisnis pada referensi tidak perlu ditiru karena fitur jadwal masih terkunci. Jangan membuka privasi, permission, atau menambah endpoint tanpa scope terpisah.

## Tahapan pengerjaan (satu tahap per persetujuan)

1. Dashboard design system dan authenticated shell: audit AppLayout, AppSidebarLayout, AppSidebar, AppSidebarHeader, AppShell, NavMain/NavUser dan CSS tokens. Definisikan reusable panel, KPI, chart, status, page header, empty state; menu sesuai role. Mulai dari Command Overview sebagai pilot, screenshot desktop/mobile untuk approval.
2. Setelah pilot disetujui, adaptasi System Governance dan Member Center. Jangan tambahkan fungsionalitas Phase 2/3.
3. Poles halaman existing: StaffProfiles, Accounts, Roster, Import, Settings, Logs, Content, System. List/tabel pengurus yang dapat dicari, status publikasi, editor yang ergonomis; preview avatar hanya melalui jalur yang telah diotorisasi, tanpa membuka private disk. Jangan mengubah policy consent dan field allowlist.
4. QA seluruh role dan viewport, focus/keyboard, reduced motion, mobile performance, loading/error/empty states, browser authenticated smoke test, save/validation/audit, 403 direct URL denial, serta foto tetap tersedia pasca-deploy.
5. Build revision-matched public/lx-build dengan pipeline PR #10; CI PHP/MySQL, quality, hostinger-assets hijau sebelum merge. Buktikan Hostinger testing bekerja. Update handoff setelah setiap tahap.

## Batasan

UI redesign tidak menggantikan release gate Phase 1B.3. Jangan ubah database, APP_KEY, .env, persistent storage, routing proteksi, auth, privilege atau publikasi data. Backend existing dipertahankan; jika perlu data baru, minta persetujuan scope tersendiri dan batasi proyeksi server-side. Tidak mengubah dependencies tanpa persetujuan. Phase 2/3 terkunci. Domain resmi luxuryelite.web.id tetap menunggu QA, backup/restore, isolasi document root, privacy dan persetujuan rilis owner.

## Kriteria penerimaan pilot

- Komposisi dan motion terasa seperti V63, namun brand LX, bukan clone.
- Menu berdasarkan role dan View As tetap benar. Tidak ada dead link.
- KPI/chart sesuai props server, tidak ada dummy live data; tampil baik pada data kosong.
- Desktop dan mobile usable, tanpa horizontal overflow; motion berkurang bila preferensi OS aktif.
- Existing form, auth, privacy dan audit tidak mengalami regresi.
- Screenshot pilot untuk review owner sebelum menerapkan ke semua halaman.

## Kandidat tahap 1

Shell authenticated memakai sidebar existing dengan palet LX dan tautan modul berdasarkan effectiveRole. Pilot Command Overview menggunakan props controller yang sudah ada, KPI pathway, donut SVG, chart penempatan, rekrutmen, quick actions dan aktivitas aktual. GSAP entry dan bar memakai context/revert dan reduced motion. Superadmin/member belum di-redesign selain shared shell. Tidak ada perubahan backend, dependency atau storage. Build release, lint, CI dan screenshot desktop/mobile masih menjadi gate sebelum merge/approval pilot.

## Verifikasi tahap 1 (Hermes, 6 Desember 2026)

Quality checks lokal (branch `feat/dashboard-glass-pilot`):
- Pest: 93 lulus, 2 skipped, 878 assertions.
- Pint: passed.
- Prettier: 5 file diformat ulang (app.css, AppSidebar.svelte, CommandOverview.svelte, NavMain.svelte, Overview.svelte) — semua lulus setelah fix.
- ESLint: 3 error padding-line-between-statements diperbaiki (NavMain.svelte, CommandOverview.svelte) — semua lulus.
- svelte-check: 0 error, 0 warning.

Browser preview (desktop 1280px, mobile 375px):
- Desktop: glass panel, hero card, KPI grid 4 kolom, donut SVG pathway, bar chart divisi, quick actions 2x3, activity feed — semua tampil dengan data aktual.
- Mobile: tidak ada horizontal overflow (scrollWidth === innerWidth). Kartu menumpuk satu kolom; KPI grid 2 kolom; donut chart terpusat.
- Sidebar: semua tautan modul management dan superadmin tampil berdasarkan role. Active state benar — "Command Overview" = `data-active="true"`. `aria-current="page"` terpasang.
- View As: tombol "View As: Management" dan "View As: User" hadir sebagai elemen `<button>` Inertia.
- Activity feed: menampilkan log management terbaru (filter `actor_role != 'superadmin'` benar); empty state saat tidak ada log management.
- Reduced-motion: GSAP `onMount` return early, kartu pada opacity 1 tanpa transform. CSS `@media (prefers-reduced-motion: reduce)` meng-nol-kan transition/animation.
- Aksesibilitas: `aria-labelledby` pada section, `aria-label` pada nav quick actions dan container View As, `aria-hidden` pada SVG/dekorasi, `alt=""` pada logo dekoratif, status rekrutmen menggunakan teks+warna.

Tidak ditemukan defect responsif, overflow, atau aksesibilitas yang memerlukan perubahan kode di luar formatting Prettier dan fix ESLint. Backend, RBAC, View As, auth, persistent storage, dan audit log tidak mengalami regresi.

## Kandidat dashboard lengkap (branch feat/dashboard-lx-v63)

Persetujuan owner: lanjutkan seluruh implementasi UI/UX dan integrasi dengan backend existing dalam satu branch, lalu serahkan satu QA/build handoff ke Hermes. Main baseline 6f432eacedfbea8d1e24b2f35ec1120ca01839c3. Jangan merge sebelum QA, bundle release baru dan CI lulus.

- Shared Workspace dan WorkspaceAction: header, panel glass, ambient gradient, kartu aksi, fokus keyboard, responsive grid, tema terang/gelap, GSAP entry terisolasi dengan revert dan reduced motion. Public portal dan autentikasi tidak diubah.
- Member Center dan System Governance: bento hero, akses efektif, modul dan View As sesuai role. Tidak membuat statistik sistem fiktif; diagnostik tetap pada endpoint yang telah ada. Command Overview mempertahankan pilot KPI/bar/donut dan feed aktual.
- Sidebar: kelompok Member Center, Command Center dan System Governance berdasarkan effectiveRole. Route existing dipertahankan.
- Accounts, StaffProfiles, Roster/Teams: workspace panels, hitungan dari props, pencarian sisi client (accounts/roster hanya halaman pagination saat ini), consent label untuk profil terdelegasi. Filter menyembunyikan elemen tanpa menghapus form dari DOM.
- Import: aturan workbook, preview, hasil validasi dan apply existing. Logs: scope, tab/filter, detail before/after dan pagination existing. Content: jumlah record dan publikasi dari props; editor existing. Recruitment dan System: status dari props dan kontrol existing. Settings Layout: navigasi profil, keamanan, appearance dengan shared workspace.
- Tidak ada perubahan backend, database, permission, auth, consent, private storage, dependency, migration, public page atau .htaccess. Build tracked public/lx-build sengaja belum diperbarui; Hermes harus menghasilkan pasangan source/build terverifikasi sebelum merge.

### Gate QA/Hermes

1. Checkout branch, pastikan working tree bersih; review diff dari baseline. Jangan gunakan database/file nyata untuk tes mutasi. Jalankan Pint, Prettier, ESLint, Svelte check, Pest, MySQL dan build sesuai workflow. Format source dengan tool repository, bukan menonaktifkan aturan.
2. Uji setiap role asli dan View As. Desktop 1440/1280, mobile 390/375, keyboard, drawer, navigasi aktif, light/dark/system dan reduced motion. Cek scrollWidth, focus, error states, empty states, filter dan pagination. Uji profile/account creation/link, roster dan tim, preview/commit XLSX, audit scopes, consent, konten, feature flags serta pengaturan; gunakan fixture sintetis di database disposable. Uji direct URL 403 dan validasi. Jangan ubah data host.
3. Perbaiki defect hanya di branch kandidat. Catat hasil dengan screenshot desktop/mobile sanitized untuk setiap dashboard dan modul. Pastikan data aktual tidak diganti mock angka. Jangan mengubah policy backend tanpa scope.
4. Bangun ulang public/lx-build memakai script/pipeline Hostinger existing; verifikasi source fingerprint, checksum dan manifest. Commit source fixes sebelum build dan commit bundel setelahnya. Laporkan SHA final, job CI, artifact dan blocker. Jangan merge sendiri; ChatGPT melakukan review final dan merge setelah gate hijau.
5. Production release, MFA enforcement dan Phase 2/3 tetap terkunci. Tidak ada perubahan domain/DNS, credential atau hosting sampai review final.

Status kandidat: source telah ditulis dan didorong ke branch; belum menjalankan browser/local testing atau build release pada sesi ini. Desktop Commander offline, video V63 asli tidak tersedia; detail visual mengikuti catatan pilot. CI dan bukti QA terbaru masih pending.

## QA lokal dan revisi View As — 7 Desember 2026

Source candidate 86f7fc9ea4ca2caac7cba2225a5e9bedcb58da09. Owner meminta kontrol View As mengambang tetap di kanan atas. Kontrol dipusatkan di authenticated layout; duplikasi pada System Governance dan Command Overview dihapus. Superadmin dapat memilih Management/User, Management hanya User, dan mode preview memiliki aksi Keluar. Endpoint, audit, role asli dan batas akses backend tidak berubah. Banner exit portal publik tetap seperti sebelumnya.

- Preview Windows/PHP 8.3.31 menggunakan worktree terpisah, database SQLite sintetis dan server loopback; database lokal existing dan Hostinger tidak digunakan. Build lokal Node 24 hanya untuk preview. Rilis deploy memakai artefak CI resmi dari source 86f7fc9.
- Prettier dan ESLint lima file perubahan lulus; Svelte check 0 error/0 warning. Pest Phase1B: 44 passed, 523 assertions, SQLite in-memory.
- Browser Playwright/Chrome headless: 15 kombinasi role/viewport (superadmin, management, user × 1440, 1280, 768, 390, 375). 65 kunjungan halaman HTTP 200; 0 horizontal overflow, 0 page errors, 65 screenshot. Semua modul utama diperiksa pada 1440 dan 375, overview role pada tiga ukuran lain. Mode gelap, reduced motion. Uji login biasa dengan akun sintetis, pembatasan direct URL 403, View As turun dan exit ke role asli lulus. Posisi panel tetap saat scroll dan berada dalam viewport. Screenshot dan results.json tersimpan lokal, tidak di-commit. Owner telah membuka preview; approval visual akhir belum dicatat.
- CI source: PHP 8.3/8.4/8.5, MySQL dan quality lulus; hostinger-assets menolak bundel lama sebagaimana dirancang. Artefak lx-hostinger-frontend dari run 47738283280, ID 16023838836, diverifikasi source-commit, SHA256SUMS, release fingerprint, manifest dan checksum file. Bundel resmi diimpor dalam commit berikut.
- Masih perlu: uji interaksi browser semua form, drawer/keyboard, light/system, password confirmation, dan smoke pada bundel final; pemeriksaan CI kandidat final. Jangan mengklaim release production. PR #15 tetap draft sampai review; Phase 2/3 dan release gate 1B.3 tidak berubah.