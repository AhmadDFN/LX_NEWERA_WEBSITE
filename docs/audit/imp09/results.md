# IMP-09 — Hasil, statistik dan media lokal

Pest terfokus SQLite `:memory:`: 16 tes, 188 asersi lulus (BattleRecordsTest, ScrimResultsTest, ScrimMediaTest, Imp09ResultsMediaTest). PASS mencakup pemeriksaan kode lokal; tampilan Svelte hanya ditelusuri statis. Tidak ada cacat terkonfirmasi yang memerlukan perubahan aplikasi.

|ID|Status|Bukti|Sisa|
|---|---|---|---|
|LX-DEC-019|PASS|Filter jenis, visibilitas dan gim per scrim sebelum paginasi. `app/Http/Controllers/Admin/ScrimMediaController.php:70`; `resources/js/components/scrims/MediaVault.svelte:129`|P3 cek browser|
|LX-DEC-020|PASS|Persetujuan diperiksa ulang saat unduh. `app/Http/Controllers/Admin/ScrimMediaController.php:35`; `tests/Feature/Phase2B/ScrimMediaTest.php:54`|—|
|LX-DEC-021|PASS|Map dan format terpisah. `resources/js/pages/BattleRecords/Index.svelte:225`; `app/Http/Controllers/DashboardController.php:168`|P3 cek browser|
|LX-DEC-040|PASS|Satu kenaikan played per seri. `app/Http/Controllers/DashboardController.php:144`; `tests/Feature/BattleRecordsTest.php:28`|—|
|LX-DEC-041|PASS|Seri imbang ikut penyebut. `app/Http/Controllers/DashboardController.php:144`; `resources/js/lib/battlePerformance.ts:2`|P3 cek browser|
|LX-DEC-042|PASS|Satu desimal maksimum atau —. `resources/js/lib/battlePerformance.ts:2`; `resources/js/pages/BattleRecords/Index.svelte:166`|P3 cek browser|
|LX-DEC-043|PASS|Jumlah menang dibagi jumlah seri non-Operation. `resources/js/pages/BattleRecords/Index.svelte:68`; `resources/js/lib/battlePerformance.ts:2`|P3 cek browser|
|LX-DEC-044|PASS|Poin dan peringkat tanpa WR. `app/Http/Controllers/DashboardController.php:145`; `resources/js/pages/BattleRecords/Index.svelte:166`|P3 cek browser|
|LX-DEC-045|PASS|Operation masuk riwayat. `app/Http/Controllers/DashboardController.php:157`; `tests/Feature/BattleRecordsTest.php:58`|—|
|LX-DEC-046|PASS|Filter server sebelum batas 20. `app/Http/Controllers/DashboardController.php:141`; `tests/Feature/BattleRecordsTest.php:61`|—|
|LX-DEC-047|PASS|Hanya revisi final; anggota ditolak. `app/Http/Controllers/DashboardController.php:106`; `tests/Feature/Phase2B/ScrimResultsTest.php:37`|—|
|LX-DEC-048|PASS|Alasan koreksi wajib dan riwayat tersimpan. `app/Services/ScrimResults.php:80`; `tests/Feature/Phase2B/ScrimResultsTest.php:21`|—|
|LX-DEC-050|PASS|Default PRIVATE, persetujuan bisa dicabut atau diarsipkan. `database/migrations/2026_12_30_000006_add_visibility_to_scrim_media.php:12`; `app/Http/Controllers/Admin/ScrimMediaController.php:46`|—|
|LX-DEC-051|PASS|Finalisasi tidak menerbitkan VOD. `app/Services/ScrimResults.php:63`; `tests/Feature/Imp09ResultsMediaTest.php:23`|—|
|LX-AUD-011|PASS|Filter VOD per scrim. `app/Http/Controllers/Admin/ScrimMediaController.php:76`; `tests/Feature/Phase2B/ScrimMediaTest.php:54`|—|
|LX-AUD-012|PASS|Map di samping format. `resources/js/pages/BattleRecords/Index.svelte:225`; `resources/js/pages/BattleRecords/Index.svelte:226`|P3 cek browser|
|LX-AUD-027|PASS|Helper WR sama. `resources/js/pages/Dashboard.svelte:322`; `resources/js/pages/BattleRecords/Index.svelte:166`|P3 cek browser|
|LX-AUD-028|PASS|Operation tidak dilewati. `app/Http/Controllers/DashboardController.php:132`; `tests/Feature/BattleRecordsTest.php:58`|—|
|LX-AUD-029|PASS|Tanpa batas awal 100. `app/Http/Controllers/DashboardController.php:151`; `tests/Feature/BattleRecordsTest.php:61`|—|
|LX-AUD-030|PASS|Finalisasi eksplisit. `app/Services/ScrimResults.php:40`; `app/Http/Controllers/DashboardController.php:106`|—|
|LX-AUD-032|PASS|Kolom publikasi per item. `database/migrations/2026_12_30_000006_add_visibility_to_scrim_media.php:12`; `app/Http/Controllers/Admin/ScrimMediaController.php:47`|—|

P0–P2: tidak ditemukan pada cakupan ini. P3: cek tampilan dan interaksi filter di browser. Build, suite penuh dan produksi tidak diuji.
