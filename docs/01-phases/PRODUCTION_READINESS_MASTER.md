# Production Readiness Master — Luxury Elite (LX) New Era Website

> Dokumen ini adalah checklist produksi yang diperbarui saat pekerjaan berlangsung.
> Setiap gate memiliki status PASS/FAIL/PENDING dengan evidence aktual.
> Jangan menandai PASS tanpa bukti verifikasi.

## Checkpoint Saat Ini

| Item | Nilai |
|---|---|
| Kandidat branch | `feat/dashboard-lx-v63` |
| Kandidat aplikasi terakhir diverifikasi | `2edb966761a2503b12f24608d9e6bc30864dd0d4` (docs + CI-verified release assets; 7/7 green, dependency patch 2e46e9b applied) |
| Main baseline | `6f432eacedfbea8d1e24b2f35ec1120ca01839c3` |
| Commits ahead of main | 13 pada kandidat yang diperiksa |
| PR | [#15](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/pull/15) — open, mergeable=true, clean |
| Release revision | `4ffa1c4826ebb2ab3e1de358fce16d146ec36e89` (marker resmi; 52 file) |
| Tanggal verifikasi | 2026-12-07 |

## Phase A — Dashboard Acceptance

### Visual acceptance

| Gate | Status | Evidence |
|---|---|---|
| Superadmin dashboard | PASS | 65 screenshot QA, 3 role × 5 viewport, status 200 |
| Management dashboard | PASS | Donut chart, KPI cards, activity feed, View As controls |
| Member dashboard | PASS | Member center dengan kartu akses cepat |
| Sidebar navigation | PASS | Active state cyan pill, grouped sections |
| Floating View As controls | PASS | Top-right pill, role transition berfungsi |
| Glass panel design | PASS | Translucent dark panels, gold+cyan palette |
| Mobile navigation drawer | PASS | SidebarTrigger di header, drawer drawer berfungsi |
| Responsive 1440/1280/768/390/375 | PASS | Zero horizontal overflow di semua viewport |
| Reduced motion | PASS | GSAP skip, CSS media query |
| Keyboard navigation | PASS | Focus-visible styles, tabbable elements |

### Minor visual polish (non-blocking)

1. Card description alignment tidak konsisten di grid rows.
2. Zero-data sections (divisi placement) ditampilkan sebagai filled content, bukan empty state.
3. Touch target View As pills ~28-32px (rekomendasi 44px).
4. Mixed ID/EN language labels di beberapa kartu.

### Functional acceptance

| Gate | Status | Evidence |
|---|---|---|
| Authorization (3 roles) | PASS | Pest: 93 passed, 2 skipped, 878 assertions |
| View As transitions | PASS | QA results.json: status 200 semua role |
| Direct URL authorization | PASS | Unauthenticated /management → redirect /login |
| Public roster consent | PASS | Pest PublicPagesTest |
| Excel import | PASS | Pest OperationsTest |
| Password confirmation | PASS | Pest PasswordConfirmationTest |

## Phase B — Quality and Security

### Quality checks

| Gate | Status | Evidence |
|---|---|---|
| Prettier | PASS | `npm run format:check` — all files use Prettier code style |
| ESLint | PASS | `npm run lint:check` — no errors |
| svelte-check | PASS | 0 errors, 0 warnings |
| Pint | PASS | `php vendor/bin/pint --test` — passed |
| Pest | PASS | 93 passed, 2 skipped, 878 assertions |
| npm build | PASS | Vite build sukses, 4762 modules |
| npm audit | PASS | 0 vulnerabilities |
| composer audit | PASS | Patch 2e46e9b: 0 advisories, local exit 0 and hosted dependency audit PASS. See remediation evidence below. |

### Security review

| Gate | Status | Evidence |
|---|---|---|
| Authorization regressions | PASS | No PHP/backend changes in diff. Frontend only gates navigation; server-side middleware + policy unchanged. |
| Privilege escalation | PASS | MemberManagementPolicy::permits() enforces role boundaries. View As uses `abort_unless($target->level() < effective()->level(), 403)`. |
| CSRF protection | PASS | No backend route changes. All POST/PUT/DELETE use Inertia Link (CSRF via @csrf/middleware). |
| XSS | PASS | 0 `{@html}` occurrences in Svelte diff. All output escaped by default. |
| Input validation | PASS | No backend validation changes. AccountController::validated() has field whitelist + prohibited fields. |
| File upload validation | PASS | No upload code changes in diff. Existing avatar validation unchanged. |
| Private storage exposure | PASS | No storage route changes. LX_PRIVATE_STORAGE_PATH config unchanged. |
| Session handling | PASS | No session/View As backend changes. ViewAsController unchanged. |
| Audit integrity | PASS | No ActivityLogger changes. Audit scope enforced server-side. |
| Privacy/consent | PASS | No roster/consent code changes. publish_consent filter unchanged. |
| Mass assignment | PASS | forceFill uses validated data + explicit role. `profile`/`pathway` prohibited. |
| SQL injection | PASS | All raw queries parameterized. `$column` in FortifyServiceProvider hardcoded ('email'/'username'). |

## Phase C — Build and GitHub Delivery

| Gate | Status | Evidence |
|---|---|---|
| Source commit | PASS | `38def6c` — hanya docs + build artifacts, no source changes |
| Release bundle checksums | PASS | 52/52 files verified OK |
| CI tests | PASS | Run 47738606208 — success on 38def6c |
| CI linter | PASS | Run 47738606140 — success on 38def6c |
| PR mergeable | PASS | PR #15: mergeable=true, mergeable_state=clean |
| All 6 CI jobs | PASS | PHP 8.3 ✅ PHP 8.4 ✅ PHP 8.5 ✅ MySQL ✅ hostinger-assets ✅ linter ✅ — Run 47749589767 on `a796b08` |

## Phase D — Hostinger Development Acceptance

| Gate | Status | Evidence |
|---|---|---|
| Deployed commit | BLOCKED | No SSH/hPanel access. HTTP does not expose release revision. Need owner to add `~/.ssh/id_ed25519_hostinger_staging.pub` via hPanel SSH Access ("Tambah SSH key") to allow internal checkout hash check. |
| PHP version | BLOCKED | SSH blocked. Runbook: `/opt/alt/php83/usr/bin/php -v`. Needs internal access. |
| MySQL engine | BLOCKED | SSH blocked. Runbook: `php artisan migrate:status` + extension checks. Needs internal access. |
| Migration status | BLOCKED | SSH blocked. Needs internal access. |
| Frontend release integrity | BLOCKED | SSH blocked; cannot inspect `public/lx-build` on host. Local CI artifact verified offline. |
| APP_DEBUG disabled | PARTIAL | HTTPS enforced (301 from HTTP), cookies Secure+HttpOnly+SameSite=Lax, CSP upgrade-insecure-requests observed. Cannot confirm APP_DEBUG off without internal config access. |
| Persistent private storage | BLOCKED | SSH blocked; cannot verify external private storage path or file persistence. |
| HTTPS | PASS | HTTP → HTTPS 301, TLS accepted by client. |
| Session cookie security | PARTIAL | `laravel-session`: Secure, HttpOnly, SameSite=Lax; `XSRF-TOKEN`: Secure, SameSite=Lax. Internal cookie domain/flag config not verified. |
| Avatar persistence | BLOCKED | SSH blocked; cannot verify avatar file counts or consent-bound serving. |

> Baseline tercatat: 11 profil, 11 consent, 11 avatar path, 11 avatar file. Perlu verifikasi ulang setelah akses internal tersedia.

### HTTP read-only evidence (publik, tidak membuka body internal)

| Gate | Hasil |
|---|---|
| Public `/`, `/roster`, `/login`, `/favicon.ico` | HTTP 200 |
| `/management`, `/superadmin`, `/dashboard` tanpa login | HTTP 302 (redirect ke `/login`) |
| `/.env`, `/.git/config`, `/composer.json`, `/vendor/autoload.php`, `/storage/logs/laravel.log`, `/artisan`, `/public/.env` | HTTP 403 |
| HTTP → HTTPS | 301 ke `https://concise-aqua-wolf-03.hostingersite.com/` |
| Session cookie | `laravel-session`: Secure, HttpOnly, SameSite=Lax; `XSRF-TOKEN`: Secure, SameSite=Lax |
| Response headers | CSP `upgrade-insecure-requests` teramati; HSTS, X-Content-Type-Options, X-Frame-Options, Referrer-Policy tidak teramati |

Tidak ada pencetakan isi .env, key, atau body internal. Bukti HTTP mempersempit cakupan tetapi tidak menggantikan pemeriksaan host.

## Phase E — Backup and Disaster Recovery

| Gate | Status | Evidence |
|---|---|---|
| Database backup | BLOCKED | Butuh akses hPanel/SSH. Rencana siap dijalankan (lihat di bawah). |
| Private avatar storage backup | BLOCKED | Butuh akses hPanel/SSH. |
| Application release backup | BLOCKED | Butuh akses hPanel/SSH. |
| Restore rehearsal | BLOCKED | Butuh tujuan restore terpisah + akses. |
| Recovery procedure documented | PASS | Rencana backup dan restore rehearsal terdokumentasi di bawah, mengikuti `PRODUCTION_RELEASE_RUNBOOK.md` §3. |

### Rencana backup terverifikasi (siap dieksekusi setelah akses)

Dijalankan oleh owner di hPanel terminal atau SSH yang sah, dari root aplikasi (ada `artisan`). Jangan mencetak isi `.env`, key, password, atau DSN.

1. **Database dump** — Gunakan backup hPanel atau `mysqldump` resmi terhadap database LX yang benar. Verifikasi ukuran dan checksum dump. Simpan terenkripsi di luar document root.
2. **Private storage** — Salin root `LX_PRIVATE_STORAGE_PATH` (di luar web root) ke penyimpanan privat terenkripsi. Verifikasi jumlah file = jumlah avatar path pada database (baseline: 11). Cocokkan checksum sampel.
3. **Application release** — Catat exact SHA checkout + marker `public/lx-build/release.json`. Simpan salinan source + assets terverifikasi (CI artifact SHA256SUMS).
4. **Migration ledger** — Ekspor `php artisan migrate:status` (metadata only). Catat migration mana yang pending.
5. **Metadata** — Catat tanggal, retensi, engine/collation, jumlah row tabel kunci (users, player_profiles, activity_log), dan referensi checksum.

### Rencana restore rehearsal (terisolasi, sebelum perubahan hosting)

1. **Tujuan terpisah** — Restore ke database/disposable instance yang disetujui. Jangan pernah ke schema produksi.
2. **Restore DB + private storage** — Cocokkan migration ledger, row counts, role snapshot, semua avatar checksum dan referensi path.
3. **Aplikasi** — Deploy source + assets SHA yang sama, dengan APP_KEY kompatibel (diambil dari backup terenkripsi, jangan dicetak). Jalankan smoke ringan: `/login` 200, `/roster` 200, avatar ter-consent ter-load.
4. **Uji konsumen DB** — Jalankan audit SELECT/INSERT pada salinan; verifikasi UPDATE/DELETE/DDL ditolak sesuai grant (tanpa mengubah live grants).
5. **Rollback drill** — Uji rejection/upgrade pada engine/collation target. Verifikasi backward compatibility.
6. **Catat hasil** — Waktu, checksum match/mismatch, jumlah baris, kendala. Setelah itu siap untuk hardening acceptance (§4 runbook).

## Phase F — Production Hardening

| Gate | Status | Evidence |
|---|---|---|
| Document-root isolation | BLOCKED | Needs hosting verification |
| Database permissions | BLOCKED | Needs hosting verification |
| HTTPS certificate | BLOCKED | Needs hosting verification |
| Session/cookie security | BLOCKED | Needs hosting verification |
| MFA enrollment | PENDING | Requires owner action |
| Privacy verification | PENDING | Code-level review in progress |
| Mail delivery | BLOCKED | Needs hosting verification |
| Queue processing | BLOCKED | Needs hosting verification |
| Storage permissions | BLOCKED | Needs hosting verification |
| PHP extensions (ZIP, DOM, GD WebP) | BLOCKED | Needs hosting verification |
| Branch protection | PENDING | Needs repository governance review |

## Phase G — Independent Release Acceptance

| Gate | Status | Evidence |
|---|---|---|
| Release readiness report | IN PROGRESS | This document |
| Independent security review | PENDING | Code review reported passed; dependency patch audit passed. Host validation and independent staging sign-off remain incomplete. |
| Architecture review (code-level) | PASS | Subagent max-architect melaporkan 0 critical, 4 warning diperbaiki, 5 info. Bukan independent staging release sign-off. |
| GO / NO-GO recommendation | NO-GO | Dependency patch applied to candidate; target-host/recovery, visual approval and independent sign-off remain outstanding. |

## Phase H — Official Domain Deployment

| Gate | Status | Evidence |
|---|---|---|
| Deployment runbook | PENDING | |
| Owner production approval | BLOCKED | Requires explicit owner GO |
| DNS change | BLOCKED | Requires owner approval |
| SSL certificate | BLOCKED | Requires hosting access |
| Post-deployment verification | BLOCKED | Requires deployment completion |

## Critical Blockers

1. **No hosting SSH access** — Phase D/E/F internal checks blocked. `hostinger-staging` SSH (46.202.186.90:65002) menolak `~/.ssh/id_ed25519_hostinger_staging` (`Permission denied (publickey,password)`). Perlu owner menambahkan public key `~/.ssh/id_ed25519_hostinger_staging.pub` via hPanel → SSH Access → "Tambah SSH key".
2. **Owner visual approval** — PR #15 masih draft. Butuh persetujuan visual owner sebelum merge.
3. **Independent review** — Security review manual sudah PASS (12 kategori); independent reviewer gagal 3× (model rate limit). Arsitektur review PASS via max-architect.

## Owner Action Required

1. **SSH key** — Buka hPanel → SSH Access → "Tambah SSH key", tempel isi `~/.ssh/id_ed25519_hostinger_staging.pub` (satu baris, atau minta saya tampilkan). Ini membuka semua pemeriksaan internal Phase D/E/F.
2. **Visual approval** — Inspeksi dashboard di preview lokal `http://127.0.0.1:7367` atau screenshot QA, approve atau request changes.
3. **MFA enrollment** — Enroll superadmin dan management TOTP setelah approval.
4. **Production approval** — Explicit GO sebelum perubahan DNS/deployment.

## Next Executable Tasks (setelah SSH key ditambahkan)

1. SSH masuk, jalankan read-only script runbook §2: `git rev-parse HEAD`, PHP version, `migrate:status`, ekstensi, docroot isolation, private storage path, file/avatar counts.
2. Verifikasi deployed revision vs candidate `2edb966`.
3. Eksekusi backup terverifikasi (runbook §3) ke penyimpanan terenkripsi owner.
4. Restore rehearsal ke tujuan terpisah.
5. Laporkan hasil ke dokumen ini + form Phase 1B.3.


## Revalidasi langsung ChatGPT — 7 Desember 2026, setelah handoff Hermes

### Kandidat dan pengujian

- GitHub PR #15 draft, mergeable, 13 commit ahead, 0 behind main pada 82cd6aa; main 6f432ea belum berubah dan belum protected. [CI kandidat](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/47749924189) dan [quality](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/47749924003) lulus 6/6. Perubahan terhadap main hanya resource frontend, build dan dokumentasi; bukan audit seluruh backend.
- Laptop repository 82cd6aa, tracked source bersih, lima file owner tidak dilacak dipertahankan. `node scripts/hostinger-assets.mjs verify` lulus untuk release 4ffa1c4, 52 file. Preview worktree diperbarui ke 82cd6aa, isolasi SQLite lama diverifikasi ulang dan server loopback 7366 dijalankan. Bukti browser 65 halaman adalah kandidat source sebelumnya (86f7fc9); belum mengklaim browser rerun perubahan motion terbaru. Verifikasi keyboard/focus style tidak sama dengan uji interaksi penuh. Perlu uji final/approval owner.
- Pest SQLite in-memory: 93 passed, 2 skipped, 878 assertions; Pint 103 file PASS; Prettier PASS; ESLint PASS; Svelte 0 error/0 warning. MySQL engine terverifikasi lewat CI. npm audit lockfile penuh dan production-only masing-masing 0 vulnerability.

### Temuan baru — dependency security (BLOCKER)

Composer audit --locked mengembalikan exit 2 dan 13 advisories dilaporkan, 1 pada spomky-labs/cbor-php 3.4.2 dan 12 pada spomky-labs/pki-framework 1.6.3. Rentang advisories menunjukkan patch minimum 3.4.3 dan 1.6.4. Temuan berkaitan dengan pemrosesan CBOR/ASN.1 dan validasi sertifikat, termasuk potensi resource exhaustion. Tidak ada klaim eksploitasi pada LX; keterpaparan spesifik perlu ditelaah. Paket runtime transitif dari web-auth/webauthn-lib / cose-lib, digunakan bersama laravel/passkeys. Contoh advisory: GHSA-38w6-mw8w-m6fx dan GHSA-xmjr-hx87-4x33 (dilaporkan 5 Desember 2026).

Dry-run `composer update spomky-labs/cbor-php:3.4.3 spomky-labs/pki-framework:1.6.4 --dry-run --no-interaction --no-scripts` berhasil, hanya 2 update, 0 install/removal. Audit lockfile existing tetap FAIL karena dry-run tidak mengubah lockfile. Patch belum diterapkan sesuai batasan persetujuan dependency. Setelah owner menyetujui: lakukan update terarah di branch kandidat, telaah lockfile, audit ulang, uji WebAuthn/Fortify dan semua CI, rebuild release revision-matched karena composer.lock termasuk source fingerprint. Jangan menyatakan GO sampai remediasi atau keputusan risiko yang sah terdokumentasi.

### Pemeriksaan eksternal Hostinger development/testing

Dilakukan dari laptop terhadap https://concise-aqua-wolf-03.hostingersite.com/ dengan TLS verification aktif, tanpa mengambil isi file internal. Bukan pemeriksaan origin/CDN terpisah atau bukti physical document-root isolation.

| Gate | Hasil teramati |
|---|---|
| Public /, /roster, /login, /favicon.ico, release marker | HTTP 200 |
| /management dan /superadmin tanpa login | HTTP 302 (guest redirect) |
| /.env, /.git/config, /composer.json, /app/Models/User.php, /vendor/autoload.php, /storage/logs/laravel.log, /public/.env, /public/storage/ | HTTP 403, body discarded |
| Retired sample /images/Pengurus/Iron%20Fist.webp dan prefix /public | HTTP 410, body discarded; belum mencakup semua foto/edge |
| HTTP → HTTPS | 301 ke HTTPS, sertifikat diterima klien |
| Session cookie | laravel-session: Secure, HttpOnly, SameSite=Lax; XSRF-TOKEN: Secure, SameSite=Lax, bukan HttpOnly sesuai kebutuhan CSRF client |
| Release marker | 02e815a75f29218ff29d60a2f3bbf59633ea5a2c; source fingerprint 27e7918d4ef6090e11cb17da9b2c86b62c9db4d6ff3fd6545201f606b6bb00e3 cocok dengan main 6f432ea |
| Published assets | 51/51 SHA-256 cocok dengan marker, seluruh asset bytes diverifikasi |
| Header tambahan pada /login | CSP upgrade-insecure-requests teramati; HSTS, X-Content-Type-Options, X-Frame-Options dan Referrer-Policy tidak teramati. Review hardening dengan kompatibilitas UI sebelum konfigurasi produksi |
| Domain luxuryelite.web.id | HTTPS 200; belum diverifikasi identitas aplikasi atau konfigurasi DNS/target. Tidak ada perubahan domain |

SSH alias hostinger-staging: autentikasi ditolak (publickey,password) dalam batch mode dengan strict host-key checking. Tidak mencoba kredensial lain. Akses internal, HEAD aktual checkout, PHP/DB, grants, backup/restore, mail/queue, MFA, privacy/consent dan physical docroot tetap PENDING/BLOCKED. Bukti HTTP mempersempit blocker tetapi tidak menggantikan pemeriksaan host. Gunakan [runbook validasi dan rilis](PRODUCTION_RELEASE_RUNBOOK.md) setelah akses sah tersedia. Tidak ada perubahan main, Hostinger, database, consent atau DNS.

## Remediasi dependency keamanan

Owner menyetujui patch terbatas pada dua paket. Commit source 2e46e9b92b2a9fb13259aa78e8b962c129735ec0 mengubah hanya composer.lock (13 insertions, 24 deletions): spomky-labs/cbor-php 3.4.2 -> 3.4.3 dan spomky-labs/pki-framework 1.6.3 -> 1.6.4. Tidak ada paket lain ditambah, dihapus atau diubah versinya; composer.json tetap. Composer validate PASS, Composer audit --locked exit 0 (no security vulnerability advisories found), installed versions diperiksa. Pest SQLite in-memory: 93 passed, 2 skipped, 878 assertions. Existing authentication, password confirmation, MFA, role, and security settings tests included; actual browser passkey registration/assertion and physical authenticator flows not separately tested.

Hosted dependency audit run 47823619357 PASS. Source quality run 47823619352 PASS; PHP 8.3/8.4/8.5 passed on source. Hostinger gate rejected the previous fingerprint as expected; CI artifact lx-hostinger-frontend ID 16061587971 from run 47823619414 matches source 2e46e9b. Archive SHA256SUMS, source-commit and release fingerprint/file checksums verified, and official assets imported in this commit. Final CI to be checked on the new candidate. Historical findings above reflect pre-patch audit, not current candidate status.

Security remediation is candidate-only. Main and the Hostinger deployment remain unpatched until an approved staging merge/deploy; verify host installed vendor versions and composer audit after deployment. Preview worktree has not been upgraded to these dependencies. Target-host gates, backup/restore, actual browser passkey verification and final independent/owner approval remain pending. No database, auth implementation, live environment or DNS changes.
## Final candidate CI and patched preview

Application candidate 91f2fb547d525477d912acdf56c5b0ef12413d3f: all 7 hosted jobs passed. Tests run 47823948110 (PHP 8.3/8.4/8.5, MySQL, hostinger-assets); linter run 47823947855; dependency audit run 47823948125. The source marker is 2e46e9b. The current local main-repository worktree has both patched dependency versions. Production dependency installation remains pending until staging deployment approval.

A separate loopback preview of 91f2fb5 was created at D:\Luxury Elite\LX-dashboard-preview-91f2fb5, http://127.0.0.1:7367. Patched vendor versions checked, official assets verified, disposable SQLite migrations and synthetic three-role seed succeeded, distinct local session cookie configured. Existing port 7366 and its database/session were preserved. The new preview serves home, roster, login and release.json at 200 and redirects guests from dashboard, management and superadmin at 302. Browser public smoke: six visits (home/roster/login at 1440 and 375), zero horizontal overflow, page errors or asset errors. Screenshots and result JSON saved in qa-artifact/LX_FINAL_QA; local QA credentials and DB excluded from commits. This is not final authenticated browser acceptance.

Remaining blockers: owner visual approval and staging merge, authenticated UI interaction acceptance (including real passkey flows), authorized internal Hostinger access, target-host backup/restore and security gates, MFA/recovery, independent staging sign-off, and explicit production GO. SSH was previously denied; no credential retry or change was attempted. No live host changes or DNS changes. Continue from this checkpoint instead of rebuilding or repeating completed tests.