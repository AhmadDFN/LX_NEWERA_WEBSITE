# IMP-09 — Publik (lokal)

| ID | Status | Bukti dan batas | Sisa |
|---|---|---|---|
| LX-DEC-025 | PARTIAL | `resources/js/lib/workspaceNavigation.ts:74-89` mengelompokkan Konten Publik, Rekrutmen, LX Alliance. | P2: cek tampilan desktop dan seluler. |
| LX-AUD-016 | PARTIAL | `resources/js/lib/workspaceNavigation.ts:76-86` tujuan terpisah dalam satu grup sesuai keputusan. | P2: cek navigasi visual per peran. |
| LX-DEC-026 | PASS | `app/Services/Recruitment.php:12-29`, `app/Http/Controllers/Public/RecruitmentController.php:13-17`, `resources/js/pages/Recruitment.svelte:19-35`; tautan formulir hanya saat terbuka dan valid. | Tidak ada pada kontrak. |
| LX-AUD-017 | PASS | `routes/web.php:37`, `resources/js/components/public/HeroSection.svelte:444-446`, `tests/Feature/Phase1B/RecruitmentTest.php:7-31`; GET status terbuka dan tertutup. | Tidak ada. |
| LX-DEC-030 | PASS | `resources/js/pages/Home.svelte:43`, `resources/js/components/public/HeroSection.svelte:391`, `resources/js/components/public/HeroAlliance.svelte:140`, `routes/web.php:49-51`; satu sumber kampanye unggulan tanpa cache. | Tidak ada pada kontrak. |
| LX-AUD-021 | PASS | `app/Http/Controllers/Public/HomeController.php:46-53` mengirim daftar sponsor, bukan duplikat kampanye; `app/Services/AllianceCampaigns.php:14-62`, `tests/Feature/Phase1B/AllianceCampaignTest.php:55-87` memeriksa kelayakan. | Tidak ada. |

Persetujuan PASS: `app/Services/PublicStaff.php:15-24`, `app/Http/Controllers/Public/HomeController.php:31-33`, `app/Http/Controllers/Public/RosterController.php:68-69,118-120` mensyaratkan aktif dan izin publikasi. P2 ditutup: `tests/Feature/Imp09PublicStaffSchemaTest.php:7-38` mereproduksi HTTP 500 saat `profiles.id` atau `users.id` hilang. Pemeriksaan kolom di `app/Http/Controllers/Public/HomeController.php:60` dan `app/Http/Controllers/Public/RosterController.php:35` mengembalikan daftar pengurus kosong.

Pest SQLite memori: 35 tes lulus, 571 asersi (Imp09PublicStaffSchema, PublicPages, RecruitmentSchema, HomeLandingContract, Phase1B/Recruitment dan Phase1B/AllianceCampaign). Tidak ada P0/P1/P3 terkonfirmasi tersisa. Tanpa browser, build, suite penuh atau pemeriksaan produksi.
