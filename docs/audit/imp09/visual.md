# IMP-09 — visual dan keyboard lokal

`feat/astra-shell` 5bd5a03 dengan perubahan lokal. `python tests/Browser/imp07_qa.py` memakai Chromium loopback, `public/build` yang sudah ada, bukan kompilasi sumber terbaru. SQLite sementara, APP_ENV testing, DB_URL kosong dan kunci sekali pakai (`tests/Browser/imp07_qa.py:163–164,209`). Probe 200. Terukur 98/98 kombinasi (7 halaman × 7 lebar × 2 tema); tidak ada kegagalan overflow akar, Tab ke elemen terlihat, tema atau animasi tak terbatas. **Exit 1** karena dua kegagalan interaksi tambahan di 360 px. Bukan sertifikasi WCAG atau kesetaraan piksel.

| ID | Status | Bukti dan sisa |
|---|---|---|
| LX-DEC-013 | PARTIAL | `resources/js/layouts/public/MainLayout.svelte:177`, `tests/Browser/imp07_qa.py:35–49`. P2: periksa transisi sekali jalan dan animasi JS saat preferensi berubah. |
| LX-DEC-015 | PARTIAL | `resources/js/components/dashboard/CommandOverview.svelte:382`, `resources/js/pages/admin/Logs.svelte:43–81,203–220`. Enter pada baris seed membuka detail yang cocok, Escape menghapus selected dan memulihkan fokus di 360/1366 dua tema (`tests/Browser/imp07_router.php:48–53`, `tests/Browser/imp07_qa.py:73–88`). P2: klik langsung dari ringkasan Management belum diuji. |
| LX-DEC-024 | PASS | Akun dan impor punya tujuan dan handler terpisah: `resources/js/lib/workspaceNavigation.ts:59–71`, `routes/web.php:103–105,130`. Lingkup struktur, bukan submit. |
| LX-DEC-032 | FAIL | `resources/js/lib/workspaceNavigation.ts:36–40,74,93–95,132,146–163`, `resources/js/layouts/app/AppNexusLayout.svelte:159,315–348,367`. P1: menu modal masih menutupi kontrol keluar sesudah View As User di 360 px kedua tema. P2: uji semua rute turunan dan role Management saat preview. |
| LX-AUD-008 | PASS | `docs/00-core/STACK_AND_DESIGN.md:18` dan `resources/js/layouts/public/MainLayout.svelte:177` sama-sama memakai `smoothWheel: !reduced`. |
| LX-AUD-009 | PASS | Tautan bukan JSON (`resources/js/components/dashboard/CommandOverview.svelte:382`); JSON diambil oleh drawer (`resources/js/pages/admin/Logs.svelte:78–89`, `app/Http/Controllers/Admin/ActivityLogController.php:40–46`). Sisa lintas halaman tercatat di DEC-015. |
| LX-AUD-015 | PASS | People bersama untuk Management dan Superadmin (`resources/js/lib/workspaceNavigation.ts:34–40,59–71`); hak akses khusus tetap di Governance (`:93–112`). |

## Selisih referensi dan regresi

`docs/design/LX_DESIGN_DECISIONS.md:3–7` mengutamakan keputusan pemilik. Dibanding `docs/design/LX_NEXUS_DESIGN_HANDOFF.md:51–52` dan `docs/design/lx-nexus-preview.html:143–147,193–197,215`, shell memakai tombol turun role dan keluar, bukan pemilih bebas (`resources/js/components/ViewAsBanner.svelte:24–57`); filter divisi kontekstual, tema dan navigasi bawah lima kolom (`resources/js/layouts/app/AppNexusLayout.svelte:63–76,217–223,315–343`). P3: indikator preset handoff tidak ditemukan di shell; konfirmasi kebutuhan. Referensi dibaca lokal tanpa CDN. Kontras dan warna banner belum diukur.

`tests/Browser/imp07_qa.py:89–116`: Menu Enter/Escape berhasil. Pada 360 px sesudah masuk preview, dialog tetap terbuka; keluar baru berhasil setelah Escape tambahan. Di 1366 px keluar langsung berhasil. Regresi tetap dihitung gagal walau pemulihan berhasil. Perbaikan sumber menutup dialog saat preview aktif (`resources/js/layouts/app/AppNexusLayout.svelte:80–84`); validasi Svelte generate:false tanpa peringatan, PHP router lolos sintaks. P1 tetap terbuka sampai tes hijau pada bundel baru yang diizinkan. Tidak ditemukan P0 dalam cakupan ini.
