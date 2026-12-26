# IMP-09 — keamanan lokal

Worktree `feat/astra-shell` pada `5bd5a03` dengan perubahan lokal. PASS berlaku untuk cakupan uji, bukan izin rilis.

| ID | Status | Bukti dan batas | Sisa |
|---|---|---|---|
| LX-DEC-029 | PASS | `app/Http/Middleware/EnsurePrivilegedAuthentication.php:22-42` dan `tests/Feature/Phase1B/StabilizationTest.php:46-77`: saat enforcement aktif, bukti sesi dan faktor terkonfirmasi wajib; email opsional. | — |
| LX-AUD-020 | PASS | `resources/js/pages/auth/Login.svelte:42-44`, `resources/js/pages/settings/Security.svelte:118`, `tests/Frontend/imp01-auth-guidance.test.mjs:6`: panduan passkey dan login ulang. | — |
| LX-DEC-033 | PASS | `bootstrap/app.php:25`, `app/Http/Middleware/EnsureViewAsReadOnly.php:15-21`, `app/Http/Middleware/EnsureRole.php:14`: grup web memakai pembatasan preview, akses berdasarkan role efektif; keluar dan logout tetap tersedia. | — |
| LX-AUD-022 | PASS | `tests/Feature/ViewAsReadOnlyTest.php:9-54`: mutasi ditolak sebelum validasi, termasuk penanganan khusus verifikasi email serta pengaturan 2FA pada metode baca. | — |
| LX-DEC-034 | PASS | `app/Http/Controllers/Settings/ProfileController.php:33-52`, `app/Http/Middleware/HandleInertiaRequests.php:30-46,79`, `tests/Feature/Imp09SecurityTest.php:12-26`: identitas profil dan pesan validasi nama pengguna/email disaring saat preview. | — |
| LX-AUD-023 | PASS | `app/Http/Controllers/Settings/PersonalRosterController.php:42-49`, `tests/Feature/RosterPrivacyTest.php:69-77`: avatar pribadi 200 normal, 403 saat preview. | — |
| LX-DEC-055 | PARTIAL | `docs/architecture/SECURITY_AND_PRIVACY.md:5` mendefinisikan PUBLIC, MEMBER, MANAGEMENT, PRIVATE. `app/Http/Middleware/HandleInertiaRequests.php:22-46`, `tests/Feature/RosterPrivacyTest.php:20-50,79-95`: consent dan filter error roster. | P2: lengkapi verifikasi payload agenda, media dan ekspor per role di luar uji ini. |

Regresi lokal: dua kasus gagal pada asersi sebelum perbaikan karena pesan email dan username dari sesi masih muncul dalam hasil resolver. Uji menyuntikkan pesan langsung; tidak membuktikan kejadian pada pengguna nyata. Setelah perbaikan, Pest `tests/Feature/{Imp09SecurityTest,ViewAsReadOnlyTest,RosterPrivacyTest,Phase1B/StabilizationTest,Auth/TwoFactorChallengeTest}.php`: 32 lulus, 201 asersi (testing, SQLite memori, DB_URL kosong, kunci sementara). `node --test tests/Frontend/imp01-auth-guidance.test.mjs`: 2 lulus. Tidak ada P0/P1/P3 terkonfirmasi tersisa dalam cakupan ini.
