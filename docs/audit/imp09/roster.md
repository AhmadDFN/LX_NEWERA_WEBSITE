# IMP-09 — Tata kelola dan roster (lokal)

PASS menilai kontrak lokal berdasarkan kode dan uji terfokus, bukan persetujuan rilis. Sisa khusus tiap ID tercantum pada kolom hasil; tanda — berarti tidak ada temuan tambahan.

| ID | Status | Bukti | Hasil dan sisa |
|---|---|---|---|
| LX-DEC-001 | PASS | `app/Services/GovernanceRules.php:30`; `tests/Feature/Phase1B/RosterQuotaTest.php:70` | Kuota tiap tim mengikuti slug divisi; dua tim independen. — |
| LX-DEC-002 | PASS | `routes/imp02.php:9`; `tests/Feature/Phase1B/GovernanceTest.php:10` | Kedua POST dilindungi Superadmin; Management ditolak. — |
| LX-DEC-003 | PASS | `app/Services/GovernanceRules.php:11`; `app/Services/RosterData.php:58` | Awal Warfare 20+5, Detonation 5+2, Operation 3+2; kode skuad hanya Warfare. — |
| LX-DEC-004 | PASS | `app/Services/RosterData.php:81`; `app/Http/Controllers/Admin/RosterImportController.php:222`; `app/Services/RosterWorkbook.php:221`; `app/Http/Controllers/Admin/RosterController.php:35` | Validator, impor, template dan UI membaca GovernanceRules. — |
| LX-DEC-005 | PASS | `app/Http/Controllers/Admin/GovernanceController.php:27`; `tests/Feature/Phase1B/GovernanceTest.php:8` | Token diverifikasi ulang berdasarkan aktor, versi dan dampak tim. — |
| LX-DEC-006 | PASS | `app/Http/Controllers/Admin/GovernanceController.php:33`; `app/Http/Controllers/Admin/GovernanceController.php:56`; `tests/Feature/Phase1B/GovernanceTest.php:35` | Versi baru dan audit satu transaksi; aturan rollback divalidasi. — |
| LX-DEC-007 | PASS | `app/Http/Controllers/Admin/GovernanceController.php:33`; `app/Http/Controllers/Admin/GovernanceController.php:37` | Penulisan hanya versi dan log, tanpa pembaruan pertandingan. — |
| LX-DEC-008 | PASS | `app/Services/RosterData.php:111`; `tests/Feature/Phase1B/RosterQuotaTest.php:24`; `resources/js/pages/admin/Roster.svelte:307` | Penempatan lama tetap; tambahan lintas slot ditolak. Management dapat mengoreksi. — |
| LX-DEC-022 | PASS | `app/Http/Controllers/Admin/RosterController.php:34`; `routes/web.php:109` | Basis kanonis roster, alias players tetap didaftarkan. — |
| LX-DEC-023 | PASS | `app/Http/Controllers/Admin/RosterImportController.php:84`; `app/Http/Controllers/Admin/RosterImportController.php:229`; `tests/Feature/Phase1B/Imp09RosterAtomicityTest.php:28` | Komit memeriksa ulang dampak slot, skuad dan kuota sebelum profil pertama. — |
| LX-DEC-027 | PASS | `app/Http/Controllers/Admin/SystemController.php:45`; `resources/js/pages/admin/Governance.svelte:118` | Lima aktivitas sistem terbaru dirender. — |
| LX-DEC-035 | PARTIAL | `app/Http/Controllers/DashboardController.php:83`; `app/Services/RosterData.php:82`; `resources/js/pages/admin/Roster.svelte:306` | P2: Kapasitas per tim dan agregat ada, tetapi dashboard hanya menghitung pemain aktif sementara validator menghitung semua penempatan. Kesiapan lineup belum terbukti. |
| LX-DEC-036 | PARTIAL | `app/Http/Controllers/DashboardController.php:94`; `app/Services/GovernanceRules.php:42` | P2: Kapasitas terpisah dari tenggat RSVP; indikator kesiapan lineup dan konfirmasi RSVP per tim belum terbukti. |
| LX-AUD-001 | PASS | `app/Services/RosterWorkbook.php:221`; `tests/Feature/Phase1B/RosterQuotaTest.php:48` | Panduan Operation mengikuti kuota, termasuk dua cadangan. — |
| LX-AUD-002 | PASS | `app/Http/Controllers/DashboardController.php:92`; `app/Services/RosterData.php:81`; `resources/js/pages/Dashboard.svelte:337` | Dashboard dan validator memakai kuota dinamis. — |
| LX-AUD-003 | PASS | `resources/js/pages/admin/Governance.svelte:39`; `routes/imp02.php:12` | Editor mengirim preview dan simpan lewat API terproteksi. — |
| LX-AUD-013 | PASS | `routes/web.php:110`; `app/Http/Controllers/Admin/RosterController.php:34` | Kedua resource menuju pengendali yang sama. — |
| LX-AUD-014 | PASS | `resources/js/pages/admin/Import.svelte:229`; `app/Http/Controllers/Admin/RosterImportController.php:230` | Rincian dampak dirender per baris. — |
| LX-AUD-018 | PASS | `app/Http/Controllers/Admin/SystemController.php:45`; `resources/js/pages/admin/Governance.svelte:118` | Ringkasan konfigurasi tersedia bersama editor. — |
| LX-AUD-024 | PASS | `app/Http/Controllers/DashboardController.php:94`; `resources/js/pages/Dashboard.svelte:347` | Penyebut per divisi adalah jumlah tim dikali kuota tiap slot. — |

## Bukti regresi

- P1 diperbaiki: saat kuota Operation berubah dari 3 menjadi 4, dua baris tetap muat tetapi dampak berbeda. Sebelum perbaikan, komit diterima tanpa pratinjau baru (RED, Imp09RosterAtomicityTest:28). Setelah perbaikan, komit ditolak tanpa profil baru; setelah pratinjau ulang kedua profil tersimpan. Validasi baris penuh tetap didahulukan.
- Pest SQLite `:memory:`: Imp09RosterAtomicityTest, RosterQuotaTest, GovernanceTest dan GovernanceContractTest lulus 7 tes/85 asersi. OperationsTest filter `workbook|import` lulus 5 tes/68 asersi. `git diff --check` pengendali impor bersih.
- Sisa: P0 tidak ditemukan. P1 verifikasi konkurensi MySQL belum dilakukan; SQLite tidak membuktikan perilaku kunci baris. P2 lihat DEC-035/036. P3 tampilan hanya diperiksa statis; tanpa browser atau build.
