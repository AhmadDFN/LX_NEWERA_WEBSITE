# Temuan pada baseline sebelum IMP-00
B = keputusan bisnis. Paket adalah tujuan penanganan, bukan status selesai. Bukti relatif terhadap root.
|ID|Prioritas|Paket|Observasi|Bukti|
|---|---|---|---|---|
|LX-AUD-001|P1|IMP-03|Template Operation 3+1 vs validator 3+2|app/Services/RosterWorkbook.php:252 app/Services/RosterData.php:105|
|LX-AUD-002|P1|IMP-02|Kuota diduplikasi|app/Services/RosterData.php:103-105 resources/js/pages/Dashboard.svelte:107-111|
|LX-AUD-003|P1|IMP-02|Editor kuota belum ditemukan|routes/web.php:121-124|
|LX-AUD-004|P1|IMP-00|Build normal belum tentu dipilih|vite.config.ts:19-23 app/Providers/AppServiceProvider.php:33-34|
|LX-AUD-005|P2|IMP-00|main lokal tertinggal; jangan reset|Git main 5588dcf vs HEAD 5bd5a03|
|LX-AUD-006|P2|IMP-00|Marker lokal berbeda dari README|README.md:61 public/lx-build/release.json:2|
|LX-AUD-007|P2|IMP-00|Referensi desain sebelumnya di worktree terpisah|Git status sebelum IMP-00; lihat manifest|
|LX-AUD-008|P3|IMP-00|Dokumen smoothWheel berbeda dari kode|resources/js/layouts/public/MainLayout.svelte:175-187|
|LX-AUD-009|P1|IMP-07|Tautan aktivitas menuju JSON|resources/js/components/dashboard/CommandOverview.svelte:379-385 app/Http/Controllers/Admin/ActivityLogController.php:47-50|
|LX-AUD-010|P1|IMP-04|Builder +15 vs override kalender|resources/js/pages/admin/ScrimBuilder.svelte:329-332 app/Models/ScrimMatch.php:30-32|
|LX-AUD-011|P1|IMP-06|Arsip VOD belum terfilter|resources/js/pages/admin/ScrimRecords.svelte:90-149|
|LX-AUD-012|P2|IMP-05|Format tanpa map|resources/js/pages/BattleRecords/Index.svelte:115-143|
|LX-AUD-013|P2|IMP-03|Dua route roster, bukan bukti kode mati|routes/web.php:107-109|
|LX-AUD-014|P1|IMP-03|Preview impor tanpa detail slot|resources/js/pages/admin/Import.svelte:204-224|
|LX-AUD-015|P2|IMP-07|Akun dan impor terpisah, kelompokkan navigasi|routes/web.php:101-103,128|
|LX-AUD-016|P2|IMP-08|Konten dan rekrutmen terpisah|routes/web.php:112-113,126-127|
|LX-AUD-017|P2|IMP-08|Route recruitment publik tidak ditemukan|routes/web.php:35-59|
|LX-AUD-018|P2|IMP-02|Ringkasan perubahan belum tersedia|resources/js/pages/admin/System.svelte:83-103|
|LX-AUD-019|P1|IMP-01|Jalur Discord tetap terdaftar, aktivitas belum terbukti|routes/web.php:99,120 routes/api.php:6|
|LX-AUD-020|P2|IMP-01|Passkey belum menjelaskan syarat pengurus|resources/js/pages/auth/Login.svelte:40 app/Http/Middleware/EnsurePrivilegedAuthentication.php:53-56|
|LX-AUD-021|P3|IMP-08|Potensi redundansi data Alliance|resources/js/pages/Home.svelte:33,57|
|LX-AUD-022|P1|IMP-01|View As menolak sebagian operasi, bukan global|routes/web.php:77-99 app/Http/Controllers/ScrimRsvpController.php:17|
|LX-AUD-023|P2|IMP-01|Avatar operator saat preview tidak konsisten|app/Http/Controllers/Settings/PersonalRosterController.php:42-54|
|LX-AUD-024|P1|IMP-03|Jumlah divisi dibanding kuota satu tim|app/Http/Controllers/DashboardController.php:63-75 resources/js/pages/Dashboard.svelte:349-359|
|LX-AUD-025|P1|IMP-04|Waktu otomatis berpotensi melewati akhir|app/Services/CalendarProjectionEngine.php:28-38,51-61|
|LX-AUD-026|B|IMP-04|RSVP tutup Open Room|app/Http/Controllers/ScrimRsvpController.php:17-40|
|LX-AUD-027|P2|IMP-05|Pembulatan WR berbeda|resources/js/pages/Dashboard.svelte:123-124 resources/js/pages/BattleRecords/Index.svelte:46-61|
|LX-AUD-028|P1|IMP-05|Operation dilewati|app/Http/Controllers/DashboardController.php:92-95|
|LX-AUD-029|P1|IMP-05|Maksimum 100 sebelum filter|app/Http/Controllers/DashboardController.php:109-120 resources/js/pages/BattleRecords/Index.svelte:43-45|
|LX-AUD-030|B|IMP-05|Finalisasi eksplisit belum ditemukan di agregasi|app/Http/Controllers/DashboardController.php:78-111|
|LX-AUD-031|P1|IMP-01|Kesiapan skema RSVP baca vs tulis|app/Http/Controllers/ScrimOverviewController.php:106-111 app/Http/Controllers/ScrimRsvpController.php:21-40|
|LX-AUD-032|P1|IMP-06|Skema belum mendukung publikasi per item|database/migrations/2026_12_28_000007_create_scrim_media_table.php:11-23|
|LX-AUD-033|P2|IMP-04|Queued bukan bukti sampai|app/Services/FonnteAgendaPublisher.php:75-93|
|LX-AUD-034|P2|IMP-01|Scheduler Discord terdaftar|routes/console.php:11|
|LX-AUD-035|P2|IMP-00|Status historis vs kemampuan kandidat|docs/LX_PROJECT_STATE.md:11-13 app/Services/ScrimResults.php:21-56|
