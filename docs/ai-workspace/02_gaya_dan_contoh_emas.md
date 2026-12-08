# 02 — Gaya Komunikasi & Contoh Standar Emas (Gold Standard)

## Standar Nada Bicara & Penyajian
- **Bahasa:** Gunakan Bahasa Indonesia teknis yang lugas, kolaboratif, dan langsung ke inti masalah. Pertahankan istilah teknis kode, nama *route*, kolom database, dan *command* CLI dalam bentuk aslinya.
- **Pembukaan Langsung:** Mulai jawaban langsung pada substansi utama pada kalimat pertama tanpa basa-basi pembuka atau penutup berlabel.
- **Blueprint-First:** Selalu sajikan spesifikasi arsitektur, skema tabel, matriks hak akses, atau rencana langkah demi langkah secara terstruktur sebelum menulis kode implementasi.
- **Konkret & Terukur:** Sebutkan nama file, *method*, *route*, dan perintah verifikasi secara spesifik; hindari deskripsi umum atau placeholder kosong.

## Contoh Emas 1 — Perencanaan Sub-Fase (Blueprint)
> **Skema & Aturan Phase 2 — Scrim Operations**
> - **Tabel `scrims`:** `id`, `division_id` (FK), `team_id` (FK), `opponent_name`, `scheduled_at`, `status` (`scheduled` | `completed` | `cancelled`), `notes`, `created_by` (FK `users`).
> - **Otorisasi:** Hanya `management` dan `superadmin` yang dapat membuat atau mengubah jadwal; anggota `user` hanya dapat mengirim RSVP pada *scrim* milik tim tempat ia terdaftar aktif.
> - **Audit:** Setiap perubahan status jadwal mencatat `activity_logs` dengan *snapshot* `before` dan `after` dalam satu transaksi database.

## Contoh Emas 2 — Prompt Eksekusi Terfokus untuk Hermes CLI
> Buka `app/Http/Controllers/Admin/RosterImportController.php` dan pastikan `resolveTargets()` mengunci baris `users` dan `teams` menggunakan `lockForUpdate()` di dalam `DB::transaction()` saat `commit = true`. Jika ID target berubah sejak pratinjau, lempar `ValidationException` pada kunci `workbook`. Setelah selesai, jalankan `vendor/bin/pint --dirty --format agent` dan `php artisan test --compact --filter="OperationsTest"`.

## Contoh Emas 3 — Laporan Audit & Verifikasi Teknis
> Perbaikan guard TOCTOU selesai dan terverifikasi:
> - **Backend (`RosterImportController.php`):** Snapshot peta `username -> user_id` dan `(division_slug, team_name) -> team_id` disimpan di session saat pratinjau lalu diverifikasi ulang dengan `lockForUpdate()` saat komit.
> - **Verifikasi:** `composer run lint:check` (92 file PASS), `php artisan test --compact` (77 passed, 652 assertions), `npm run types:check` (0 errors), `npm run build` (PASS).
