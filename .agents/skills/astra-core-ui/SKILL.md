---
name: astra-core-ui
description: Protokol 3-tahap hemat token untuk membangun dan memoles UI Game AAA (Svelte 5 Runes + Tailwind v4 + GSAP + Lenis) di LX_NEWERA_WEBSITE
---

# [ASTRA-CORE]

Pakai setiap membangun atau merombak `MainLayout`, `Home`, `Roster`, `IntroOverlay`, `HeroSection`, `ManagementSection`, atau `LegacyTimeline`. Jangan pakai untuk halaman admin/CRUD fungsional biasa. Ikuti persetujuan rencana sub-fase di `AGENTS.md`.

Sebelum Tahap 1, audit dua referensi berikut secara **read-only**; catat temuan yang diperlukan untuk handoff:

- `D:\Luxury Elite\LX_WEB_NEW2026\_main_app\resources\views\layouts\app.blade.php`
- `D:\Luxury Elite\LX_WEB_NEW2026\_main_app\resources\views\home.blade.php`

Pertahankan atmosfer `#020612`, Cyan, Gold `#D4AF37`, `.gold-shimmer`, serta struktur pengurus dan linimasa asli. Jangan salin data fiktif atau bypass aturan publikasi dan persetujuan roster di `docs/00-core/DOMAIN_RULES.md`. Pecah halaman kompleks menjadi sub-komponen Svelte 5 sekitar 80–150 baris per file.

## 1. Fondasi HUD & Penanda — Medium Model

- Bangun struktur Svelte 5 Runes (`$state`, `$derived`, `$props`) responsif dengan Tailwind v4: border presisi, glow cyan/gold, telemetri monospace, dan micro-interaction CSS ringan.
- Jangan menulis koreografi GSAP rumit, `ScrollTrigger`, `Flip`, atau pointer tracking. Tandai wrapper/kelas target dan tulis komentar di blok `<script>` komponen, misalnya `// TODO [ASTRA-CORE]: .hero-mark — setelah intro ditutup, masuk dari y:44 dengan overshoot ringan.`
- Catat file berpenanda untuk Tahap 2.

## 2. Koreografi AAA — Top-Tier Model

- Cari penanda `// TODO [ASTRA-CORE]`; baca hanya file komponen yang memuatnya. Jangan ubah struktur layout dasar atau kelas tampilan dari Tahap 1.
- Eksekusi koreografi sesuai penanda: GSAP Timeline, `ScrollTrigger`, `quickTo`, atau Web Animations API untuk handoff. Gunakan anticipation/overshoot (`back.out`) sesuai kebutuhan. Gunakan Lenis yang sudah ada untuk sinkronisasi scroll.
- Buat `gsap.context()` di dalam `onMount`, panggil `context.revert()` saat unmount, dan bersihkan animasi Web Animations API serta listener yang dibuat. Hormati `prefers-reduced-motion` dan pastikan konten tetap terlihat.
- Hapus penanda yang selesai dan catat file yang perlu diaudit pada Tahap 3.

## 3. Optimasi Mobile & Audit Tipe — Medium Model

- Audit komponen dari Tahap 2. Rapikan breakpoint; gunakan `gsap.matchMedia()` untuk mematikan atau menyederhanakan efek berat pada layar `< 768px` tanpa mengubah logika inti animasi desktop. Bersihkan kondisi media saat unmount. Targetkan 60 fps; jangan klaim tercapai tanpa pengukuran.
- Jalankan `npm run types:check` dan `npm run build` sampai bebas warning/error. Laporkan kendala yang belum bisa diselesaikan; jangan anggap verifikasi lulus jika masih ada warning/error.

**Gerbang setiap tahap:** Jalankan hanya tahap yang diminta. Setelah tahap selesai, laporkan file, hasil verifikasi, dan handoff singkat; **berhenti**. Jangan mulai tahap berikutnya atau mengganti model tanpa perintah baru dari user, meskipun pekerjaan sisanya sudah jelas.
