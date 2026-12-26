# IMP-09 — Jadwal dan publikasi

Pest lokal: 39 lulus, 246 asersi. SQLite memori, HTTP disimulasikan atau diblokir untuk penyedia. Berkas uji di bawah relatif terhadap `tests/Feature/`. Tidak ada cacat aplikasi baru yang terkonfirmasi. Kegagalan awal tabel divisions berasal dari fixture baru tanpa RefreshDatabase.

|ID|Status|Bukti dan sisa|
|---|---|---|
|LX-DEC-016|PARTIAL|app/Services/GovernanceRules.php:14, Phase2B/Imp04ScheduleTest.php:30 — 15 dan 25 menit; P2 belum uji penyimpanan melalui Superadmin.|
|LX-DEC-017|PASS|Phase2B/Imp04ScheduleTest.php:19 — alasan wajib dan log override.|
|LX-DEC-018|PARTIAL|Imp09SchedulingTest.php:23 — override 00:02 dipakai ringkasan dan RSVP. app/Services/FonnteAgendaPublisher.php:110 menampilkan rentang acara; P2 belum membuktikan Start Game di semua tampilan dan pesan.|
|LX-DEC-028|PARTIAL|Phase2A/DiscordHoldTest.php:22 — rute 404; P2 visibilitas menu belum diuji di browser.|
|LX-DEC-031|PASS|resources/js/pages/Scrim/Overview.svelte:74 — polling 15000 ms, pemeriksaan statis.|
|LX-DEC-037|PASS|app/Services/CalendarProjectionEngine.php:56 dan app/Services/ScrimTiming.php:37 — tolak sebelum buka atau saat/setelah akhir.|
|LX-DEC-038|PASS|app/Services/ScrimTiming.php:31 dan Phase2B/Imp04ScheduleTest.php:39 — bawaan Open Room; konfigurasi Start Game diuji di Imp09SchedulingTest.php:24.|
|LX-DEC-039|PASS|Phase2B/Imp04ScheduleTest.php:39 — versi, alasan tercatat, tutup tepat Start Game.|
|LX-DEC-049|PASS|app/Http/Controllers/ScrimRsvpController.php:17 dan ScrimRsvpTest.php:25 — cek kolom dan indeks unik.|
|LX-DEC-052|PASS|Phase2A/FonnteAgendaTest.php:111 dan app/Services/FonnteAgendaPublisher.php:82 — manual, queued bukan bukti terkirim; hasil ambigu review.|
|LX-DEC-053|PASS|Phase2A/FonnteAmbiguousAcknowledgementTest.php:29 — dua publikasi, satu permintaan.|
|LX-DEC-054|PARTIAL|Phase2A/DiscordHoldTest.php:30 dan routes/console.php:12 — perintah dan scheduler ditahan; P2 cek UI seperti DEC-028.|
|LX-AUD-010|PARTIAL|resources/js/pages/admin/ScrimBuilder.svelte:150 — interval dari builder, bukan konstanta; P2 belum uji pratinjau override di browser.|
|LX-AUD-019|PASS|Phase2A/DiscordHoldTest.php:22 — interaksi, pusat dan publikasi diblokir pada konfigurasi uji.|
|LX-AUD-025|PASS|Phase2B/Imp04ScheduleTest.php:19 — otomatis tepat akhir ditolak.|
|LX-AUD-026|PASS|Phase2B/Imp04ScheduleTest.php:39 — perpanjangan melewati tengah malam.|
|LX-AUD-031|PASS|app/Http/Controllers/ScrimOverviewController.php:107 dan app/Http/Controllers/ScrimRsvpController.php:30 — pemeriksaan skema bersama.|
|LX-AUD-033|PASS|Phase2A/FonnteAgendaTest.php:132 — hanya queued, bukan delivered.|
|LX-AUD-034|PASS|Phase2A/DiscordHoldTest.php:32 — perintah tidak masuk daftar scheduler saat hold.|

Sisa P2 di tabel; tidak ada P0, P1 atau P3 baru yang terkonfirmasi. Bukan bukti pengiriman nyata, konfigurasi produksi atau MySQL. Discord tetap ditahan.
