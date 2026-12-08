# 05 — Kesalahan Umum vs. Perbaikan Wajib

## 1. Race Condition File Sementara XLSX di Windows
- **Salah:** Menggunakan `tempnam(storage_path('framework'), 'roster-')` lalu membuka arsip dengan `ZipArchive::OVERWRITE`. Di Windows, file 0-byte buatan `tempnam()` sering terkunci sehingga `ZipArchive::close()` gagal dengan `Permission denied`.
- **Benar:** Buat jalur file acak unik secara eksplisit (`storage_path('framework/roster-'.bin2hex(random_bytes(12)).'.xlsx')`) dan buka dengan `ZipArchive::CREATE`, lalu hapus di blok `finally` dengan `if (is_file($path)) { @unlink($path); }`.

## 2. Celah TOCTOU pada Impor Dua Langkah (Preview → Commit)
- **Salah:** Hanya memvalidasi hash file XLSX saat konfirmasi impor tanpa mengunci target `user_id` dan `team_id` yang telah dipratinjau.
- **Benar:** Simpan peta target (`username -> user_id` dan `(division_slug, team_name) -> team_id`) di session saat pratinjau, lalu kunci baris dengan `lockForUpdate()` di dalam `DB::transaction()` saat `commit = true` dan batalkan transaksi jika terjadi perubahan target atau kapasitas.

## 3. Sintaks Svelte & Rute Publik
- **Salah:** Menggunakan pola store Svelte 4 `$page.url` atau memanggil helper Ziggy `route()` di halaman publik Svelte.
- **Benar:** Gunakan Svelte 5 Runes (`$state`, `$derived`, `$effect`, `$props`), baca URL dari objek reaktif `page.url` (`@inertiajs/svelte` v3), dan gunakan path statis (`/`, `/roster`) pada rute publik.

## 4. Prompt Eksekusi Hermes yang Terlalu Luas
- **Salah:** Meminta Hermes membaca seluruh direktori atau menjalankan banyak perubahan sekaligus dalam satu instruksi sehingga menyentuh batas token (`token limit hit`) sebelum verifikasi dan commit selesai.
- **Benar:** Pecah tugas menjadi instruksi atomik yang langsung menunjuk file spesifik, metode target, dan perintah verifikasi tunggal.

## 5. Pencampuran Instruksi Perilaku & Data Fiktif
- **Salah:** Menambahkan data pengurus, jadwal *scrim*, atau prestasi dummy ke seeder/komponen demi mengisi tampilan kosong.
- **Benar:** Selalu tampilkan *empty state* yang rapi ketika data di database belum tersedia, serta jaga pemisahan antara aturan perilaku (System Instructions) dan fakta (file referensi).
