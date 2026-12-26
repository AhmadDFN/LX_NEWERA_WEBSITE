# Stack & Design System — Luxury Elite (LX)

## 1. Arsitektur Teknis
- **Backend:** Laravel 13 (PHP 8.3+), MySQL/MariaDB, Inertia.js server-side adapter.
- **Frontend:** Svelte 5 + Vite + Tailwind CSS v4 (`@theme` tokens di `resources/css/app.css`, **dilarang** memakai Tailwind CDN).
- **Motion Engine:** `gsap` (dengan `ScrollTrigger`) + `lenis` yang disinkronkan melalui `gsap.ticker`.

## 2. Token Visual (Luxury Dark-Gold & Tactical HUD)
Definisikan token berikut di `@theme` pada `resources/css/app.css`:
- **Canvas Utama:** `#020612` (`--color-lx-canvas`)
- **Surface Panel:** `#090b10` (`--color-lx-surface`) dan `#111625` (`--color-lx-elevated`)
- **Aksen Primer (Interaksi & Navigasi):** Cyan (`#22d3ee` / `cyan-400` – `cyan-600`)
- **Aksen Prestise (Identitas LX, Trophy, Kompetitif):** Gold (`#D4AF37` / `yellow-400` – `yellow-500`)
- **Status Semantik:** Emerald `#10B981` (Win/Open), Crimson `#EF4444` (Defeat/Closed), Amber `#F59E0B` (Trial/Tentative).
- **Tipografi:** `Instrument Sans` untuk heading dan body; `JetBrains Mono` / monospace khusus untuk label HUD pendek, kode divisi, dan statistik.

## 3. Sistem Gerak (Signature Motion: Tactical Impact)
- **Global Scroll:** Inisialisasi Lenis (`lerp: 0.09`, `smoothWheel: !reduced`) pada `MainLayout.svelte` (Inertia Persistent Layout) yang terhubung ke `ScrollTrigger.update` dan `gsap.ticker`.
- **Signature Entrance (`Tactical Impact`):** Elemen kunci (logo/kartu hero) masuk tegas dari bawah (`y: 44, scale: 0.82, opacity: 0`) dengan sedikit *overshoot* (`back.out(1.4)`) lalu mengunci presisi pada posisi akhir.
- **Scroll Reveal:** Gunakan `clip-path` visor sweep (`inset(0 100% 0 0)` -> `inset(0 0% 0 0)`) dan `stagger` ringan (`0.06s`) untuk grid roster dan kartu prestasi.
- **Performa:** Hanya animasikan `transform`, `opacity`, dan `clip-path`. Hormati `prefers-reduced-motion`.

## 4. Konvensi Implementasi Part 1A
- `SfxToggle` memakai Web Audio API native dan default `OFF`; audio hanya dimulai setelah interaksi pengguna dan ditutup saat komponen dihancurkan.
- Perubahan kategori Roster memakai `gsap/Flip`; `TiltCard` menggunakan `gsap.quickTo()` di dalam `gsap.context()` dan me-revert saat unmount.
- Dengan `@inertiajs/svelte`, baca URL dari objek reaktif `page.url` langsung; jangan gunakan pola store `$page`.
- Rute publik menggunakan path statis `/` dan `/roster`; jangan memanggil helper Ziggy `route()` dari Svelte.
- URL foto potret publik harus berakhiran `.webp`; potret lama perlu dipetakan dan diunggah ke penyimpanan privat setelah persetujuan. Emblem memakai `/images/logo-lx.png`.
