---
project: Luxury Elite (LX) — New Era Website
repo: github.com/AhmadDFN/LX_NEWERA_WEBSITE
stack: Laravel 13, PHP 8.3+, Inertia.js, Svelte 5 (Runes), Tailwind CSS v4, GSAP, Lenis
hosting: Business Web Hosting (PHP + MySQL + Static Vite Build)
---

# AGENTS.md — Instruksi Kerja AI

## Mulai dari `staging`, bukan `main` (baca pertama)
- `main` adalah aplikasi final dan sumber rilis untuk `luxuryelite.web.id`. `staging` adalah tempat kerja dimulai dan tampil di `uji.luxuryelite.web.id`.
- Jika Anda membaca berkas ini di branch `main`, jangan mulai bekerja atau membuat branch dari sini. Jalankan `git fetch origin staging`, lalu mulai dari `origin/staging` dan ikuti `AGENTS.md` di sana.
- Perubahan hanya mengalir `staging` → `main`. Jangan commit langsung ke `main` kecuali owner memintanya secara eksplisit.

## Guardrail
- Untuk UI publik utama (`MainLayout`, `Home`, `Roster`, dan sub-komponennya), wajib baca skill `astra-core-ui` di `.agents/skills/astra-core-ui/SKILL.md` dan jalankan satu tahap per perintah user.
- Ikuti `superpowers`: `brainstorming` → `writing-plans` → `executing-plans`. Jangan menulis kode sebelum rencana sub-fase disetujui user.
- Untuk tugas proyek, baca `docs/00-core/*` dan dokumen fase aktif di `docs/01-phases/`; baca kode terkait bila diperlukan.
- Ikuti konvensi lokal dan versi dependency terpasang; jangan mengubah dependency tanpa persetujuan.
- Svelte wajib memakai Runes (`$state`, `$derived`, `$effect`, `$props`); jangan mencampur sintaks Svelte 4.
- Bungkus animasi GSAP komponen dalam `gsap.context()` pada `onMount`; panggil `revert()` saat unmount dan hormati `prefers-reduced-motion`.
- Aset frontend harus lolos `npm run build`; produksi tidak bergantung pada Node SSR daemon.
- Ikuti konvensi Laravel/Pest; verifikasi API berdasarkan versi terpasang sebelum implementasi.
- Lindungi data roster sesuai `docs/00-core/DOMAIN_RULES.md`; jangan membuat data contoh fiktif.

## Alur branch

- Gunakan `origin/staging` sebagai baseline stabil. Fetch lalu buat branch fitur, perbaikan, atau dokumentasi dari commit terbaru `origin/staging` di worktree terpisah.
- Ajukan PR dari branch kerja ke `staging`. Gabungkan perubahan setelah pemeriksaan CI dan persetujuan yang berlaku terpenuhi.
- Promosikan versi `staging` yang sudah diverifikasi ke `main` melalui PR terpisah. Deploy produksi mengikuti persetujuan dan verifikasi rilis tersendiri.
- Untuk pekerjaan berbasis `staging`, baca juga `git show origin/staging:docs/LX_PROJECT_STATE.md` agar pembacaan register mencakup perubahan yang belum dipromosikan ke `main`.

## Project Control — wajib dibaca setiap sesi
- Baca [LX Project Control](docs/LX_PROJECT_STATE.md) sebagai satu register kanonis untuk status aktual, task ID, penanggung jawab, worktree, branch, PR, bukti rilis, dan langkah berikutnya. Sebelum PR dokumentasi ini merged, baca versi branch `docs/lx-project-control` dengan `git fetch origin refs/heads/docs/lx-project-control:refs/remotes/origin/docs/lx-project-control` lalu `git show origin/docs/lx-project-control:docs/LX_PROJECT_STATE.md`. Setelah merged, baca `git show origin/main:docs/LX_PROJECT_STATE.md` sesudah fetch main. Jangan membuat salinan register yang bersaing.
- Handoff bertanggal, roadmap lama, dan issue lama merupakan riwayat, bukan daftar tugas saat ini. Guardrail, domain rules, persetujuan subfase, dan release gate tetap berlaku. Verifikasi bukti terbaru; jangan menyamakan main dengan production.
- Awali sesi dengan worktree/branch/HEAD/upstream/status/operasi merge aktif dan task ID. Jangan reset, clean, stash, atau checkout worktree agent lain; jangan mengulang tugas selesai. Perbarui register melalui PR dokumentasi yang terkontrol setelah perubahan signifikan.

## Graphify — local code navigation only
- Gunakan Graphify resmi (PyPI `graphifyy`), CLI bersama versi 0.9.130 yang sudah diverifikasi pada iRzellA. Jangan install ulang, mengubah model/9Router, atau memasang hook/Cloud. Baca kebijakan dan status pada [LX Project Control](docs/LX_PROJECT_STATE.md), bagian Graphify.
- Graphify hanya alat bantu navigasi kode, bukan pengganti register, source, tests, atau persetujuan owner. Gunakan `GRAPHIFY_BACKEND=none`, `extract --code-only` atas snapshot source yang sudah direview dan di-allowlist, dan query dengan `--graph` yang menunjuk repository LX serta SHA tepat. Jangan memindai root repo, worktree aktif, dokumen, data pribadi, database, kredensial atau .env. Jangan menggabungkan graph lintas proyek. Jika graph belum ada/stale, lanjutkan scoped source review tanpa menjadikan Graphify blocker.

## Status Fase (checkpoint historis; status saat ini ada di LX Project Control)
- [x] **Phase 1A (Selesai):** Public Portal (Persistent HUD Layout, Landing Page, Roster 6 Kategori) — `docs/01-phases/PHASE_1_PUBLIC_AND_ROSTER.md`
- [x] **Phase 1B.1 (Fondasi terimplementasi):** Skema inti, Fortify Username/Email, RBAC 3 level, sesi aktif, View As, akun dan audit.
- [x] **Phase 1B.2 (Implementasi lokal):** CRUD akun/staf/profil dan tim, rekrutmen, impor XLSX atomik, dan portal publik berbasis persetujuan. Review browser terautentikasi dan smoke test database deploy masih terpisah.
- [ ] **Phase 1B.3 (Stabilisasi):** [Checklist rilis, verifikasi, dan rollback](docs/01-phases/PHASE_1B_3_RELEASE.md). Persetujuan rilis dan verifikasi host terpisah.
- [ ] **Phase 1B.4 (Implementasi merged; smoke test host sebagian lulus):** [Integrasi data resmi](docs/01-phases/PHASE_1B_4_OFFICIAL_DATA.md), akun pengurus dan build deployment.
- [ ] **Phase 2A (Owner-approved candidate):** [LX Calendar — TimeTree replacement](docs/01-phases/PHASE_2A_LX_CALENDAR.md). Discord sync and import pending; Phase 2B availability/RSVP and later operations locked.
- [ ] **Phase 3 (Locked):** Rekrutmen Baru & Jalur Casual → Trial → Competitive

## Verifikasi
- Jalankan `npm run build`; tangani error/warning kompilasi Svelte dan Tailwind.
- Jalankan `php artisan test` untuk rute, otorisasi, dan privasi data.
- Setelah mengubah PHP, jalankan `vendor/bin/pint --dirty --format agent`.
- Dokumentasikan jika verifikasi terhalang prasyarat lingkungan.

## LX NEXUS — instruksi remake dashboard bersyarat
- Jika owner secara eksplisit meminta remake dashboard LX, realisasi LX NEXUS, atau mockup REF tertentu, **wajib baca [MASTER-PROMPT.md](docs/design/lx-nexus/MASTER-PROMPT.md)** sebelum merencanakan, generate, atau coding. Ikuti dokumen wajib dan mode PLAN/MOCKUP/IMPLEMENT di dalamnya.
- Status saat ini HOLD. Instruksi ini tidak mengaktifkan pekerjaan otomatis, tidak menggantikan guardrail di atas, dan tidak mengizinkan deployment. Bug rutin/backend/public portal tidak boleh diperluas menjadi remake. Mockup dan rencana implementasi perlu persetujuan sesuai scope.
- Jika dokumen belum ada pada branch kerja, baca dari `integration/lx-scrim-center-v2` tanpa mengubah worktree agent lain. Jangan mengganti spesifikasi yang disetujui dengan draft baru tanpa review owner.
