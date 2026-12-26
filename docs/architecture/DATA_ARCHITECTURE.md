# Relasi dan alur data — kandidat, bukan skema produksi

|Entitas|Penulis|Pembaca|Bukti|
|---|---|---|---|
|Akun, profil opsional, akun game, penempatan per divisi, tim|Accounts, Roster, XLSX|Login, roster dan readiness|database/migrations/2026_12_05_000002_create_lx_foundation.php:17-67; app/Services/RosterData.php:77-105|
|Scrim, game dan event opsional unik|Builder, Calendar|Scrim dan dashboard|database/migrations/2026_12_11_000001_create_scrim_domain_tables.php:11-51|
|Revisi hasil per versi|ScrimResults|Battle Records|app/Services/ScrimResults.php:14-56; app/Http/Controllers/DashboardController.php:78-120|
|RSVP unik pengguna dan pertandingan|Anggota berizin, upsert|Overview|app/Http/Controllers/ScrimRsvpController.php:17-40; app/Http/Controllers/ScrimOverviewController.php:106-111|
|Media per pertandingan|Vault|Pengurus|app/Services/ScrimMediaVault.php:22-40; app/Http/Controllers/Admin/ScrimMediaController.php:18-72|
|Log aktivitas|Proses bisnis|Logs sesuai role|app/Http/Controllers/Admin/ActivityLogController.php:15-56|

```mermaid
flowchart TD
 Builder --> BID
 Builder --> NEGOTIABLE
 Builder --> PENDING
 Builder --> CONFIRMED
 PENDING --> Schedule
 CONFIRMED --> Schedule
 Schedule --> Results
 Results --> LIVE
 Results --> COMPLETED
 LIVE --> COMPLETED
 Schedule --> CANCELLED
 LIVE --> CANCELLED
```

Jalur ringkas, bukan semua transisi bebas. Builder menolak edit sesudah tertaut kalender; pembatalan terjadwal juga membatalkan event. Hasil selesai tidak boleh menjadi belum lengkap. Bukti: app/Services/ScrimBuilder.php:22,126-131; app/Services/CalendarProjectionEngine.php:25-49,164-178; app/Services/ScrimResults.php:26-53. RSVP IN/TENTATIVE/OUT untuk pertandingan dan event confirmed sebelum Open Room. Finalisasi eksplisit dan deadline configurable adalah target baru.
