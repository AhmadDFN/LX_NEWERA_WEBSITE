# LX Dashboard Redesign — usulan Phase 1B.5

Status: tahap 1 disetujui owner melalui 'next'; kandidat pilot shell dan Command Overview dalam review, belum deployed. Tahap 2–5 belum disetujui untuk editing source. Referensi yang diberikan owner: video Dashboard V63 (SETTIGATION_video_no_watermark.mp4, durasi 5,7 detik). Tidak menyalin aset, source code, logo, atau data bisnis referensi. Video hanya memperlihatkan sebagian UI desktop; mobile dan interaksi lain adalah usulan adaptasi LX.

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
