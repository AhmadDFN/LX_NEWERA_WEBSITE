# IMP-01 — bukti kandidat lokal, 26 Desember 2026

Branch `feat/astra-shell`, basis `5bd5a03` + working tree. Persetujuan lanjutan setelah IMP-00 hanya untuk IMP-01 dan uji lokal. [Rencana](MASTER_IMPLEMENTATION_PLAN.md). Bukan bukti CI, commit, migrasi produksi atau rilis.

|Perilaku|Bukti|
|---|---|
|View As menolak perubahan web kecuali keluar dan logout. Verifikasi email dan halaman keamanan yang bisa mengubah data juga ditolak.|app/Http/Middleware/EnsureViewAsReadOnly.php:13–24; tests/Feature/ViewAsReadOnlyTest.php; tests/Feature/Phase1B/PublicContentDelegationTest.php:38–66|
|Masking identitas dan penolakan avatar operator; penyaringan error privat.|tests/Feature/RosterPrivacyTest.php|
|Menu dan publikasi Discord disembunyikan. Hold backend terpisah dari konfigurasi lingkungan, scheduler tidak didaftarkan ketika diblokir.|app/Services/DiscordPolicy.php; tests/Feature/Phase2A/DiscordHoldTest.php; tests/Frontend/imp01.test.mjs|
|RSVP disembunyikan dan tulis 503 bila skema tidak siap.|tests/Feature/ScrimRsvpTest.php|
|Panduan 2FA dan passkey untuk pengurus, tanpa mengubah aturan autentikasi.|tests/Frontend/imp01-auth-guidance.test.mjs|

Pint PASS melalui Composer PHAR. Pest SQLite :memory: 294 lulus, 3 dilewati, 2.988 asersi. Sebelumnya tes delegasi konten mengharapkan penulisan selama preview; sekarang memeriksa penolakan tanpa perubahan dan catatan audit sesudah keluar. Node 5/5. Svelte 0 error, 0 warning. Build public/build berhasil (peringatan logo diselesaikan saat runtime dan fontaine opsional). git diff --check bersih. Belum diverifikasi: browser desktop/mobile, tiga tes dilewati, integrasi nyata, produksi. IMP-02 belum diizinkan.
