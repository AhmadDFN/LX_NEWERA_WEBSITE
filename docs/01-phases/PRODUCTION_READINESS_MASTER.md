# Production Readiness Master — Luxury Elite (LX) New Era Website

> Dokumen ini adalah checklist produksi yang diperbarui saat pekerjaan berlangsung.
> Setiap gate memiliki status PASS/FAIL/PENDING dengan evidence aktual.
> Jangan menandai PASS tanpa bukti verifikasi.

## Checkpoint Saat Ini

| Item | Nilai |
|---|---|
| Kandidat branch | `feat/dashboard-lx-v63` |
| Kandidat terakhir diverifikasi | `e069356fb0475432a4268137aeb6bfd8094e9e02` — 7/7 PASS; app candidate 91f2fb5, patch 2e46e9b |
| Main baseline | `6f432eacedfbea8d1e24b2f35ec1120ca01839c3` |
| Commits ahead of main | 23 pada checkpoint e069356, 0 behind |
| PR | [#15](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/pull/15) — open, mergeable=true, clean |
| Release revision | `2e46e9b92b2a9fb13259aa78e8b962c129735ec0` (52 file) |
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
| Source commit | PASS | Security patch 2e46e9b; app bundle 91f2fb5; docs-only checkpoint 9d15464 |
| Release bundle checksums | PASS | 52/52 files verified OK |
| CI tests | PASS | Run 47866521072, bc54254 |
| CI linter | PASS | Run 47866520946, bc54254 |
| PR mergeable | PASS | PR #15: mergeable=true, mergeable_state=clean |
| Hosted workflows | PASS | Tests, linter and dependency audit (47866521167) at bc54254; 7/7 jobs previously verified on 9d15464 |

## Phase D — Hostinger Development Acceptance

| Gate | Status | Evidence |
|---|---|---|
| Deployed commit | PASS | `.git/HEAD` = `6f432ea` (main); packed-refs origin/main = `6f432ea`; release marker `02e815a` cocok main. Kandidat 91f2fb5/2edb966 BELUM dideploy. |
| PHP version | PASS | Web and CLI PHP 8.3.37 verified on development host. |
| PHP extensions (ZIP, DOM, GD) | PASS | Web settings and CLI extension checks including WebP verified. |
| MySQL engine/version/collation | PASS (inventory) | MariaDB 12.3.4, utf8mb4_unicode_ci; exact-engine rehearsal pending. |
| Migration status | PASS (main) | 9/9 Ran on 6f432ea. Candidate upgrade not yet deployed. |
| APP_DEBUG disabled | PASS | Effective Laravel config false on development host. |
| Frontend release integrity | PASS (main) | Release marker + 51/51 asset checksum cocok main 6f432ea (verifikasi sebelumnya). |
| HTTPS | PASS | 301 HTTP→HTTPS; TLS ok. |
| Session cookie security | PARTIAL | Secure+HttpOnly+SameSite=Lax (laravel-session), Secure+SameSite=Lax (XSRF). |
| Persistent private storage | PASS (current main) | Actual local disk outside checkout, mode 0700, 11 files; post-candidate deployment persistence pending. |
| Avatar persistence | PASS (current main) | 11 profiles, 11 consents, 11 avatar references, 11 existing files; post-deploy recheck required. |
| Database permissions | FAIL (broad grants) | Effective runtime SHOW GRANTS confirms ALL PRIVILEGES on LX database; append-only gate remains unsatisfied. |
| Mail | PENDING | Effective driver log, no actual delivery tested. |
| Queue | PARTIAL | Database driver, zero jobs/failed jobs, no LX worker observed. Processing not verified. |
| Backup availability | PASS (development archive) | Encrypted off-host copy verified; database restore and separate official legacy backup pending. |
| Document-root isolation | FAIL | Software isolation via .htaccess; file fisik Laravel masih di public_html. Remediation plan siap. |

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
| Database backup | PASS (archive) | MariaDB single-transaction logical dump, checksum verified, encrypted local copy. Restore not yet tested. |
| Private avatar storage backup | PASS (archive) | All 11 private files verified against before/after SHA-256 manifest. |
| Application release backup | PASS (development archive) | Full development checkout, vendor, config and compatible assets included in encrypted archive. |
| Restore rehearsal | PENDING | Separate target MariaDB 12.3.4 needed; archive validation does not equal database restore. |
| Recovery procedure documented | PASS | Rencana backup dan restore rehearsal terdokumentasi di bawah, mengikuti `PRODUCTION_RELEASE_RUNBOOK.md` §3. |

### Prosedur backup terverifikasi (referensi untuk pengulangan)

Dijalankan oleh owner di hPanel terminal atau SSH yang sah, dari root aplikasi (ada `artisan`). Jangan mencetak isi `.env`, key, password, atau DSN.

1. **Database dump** — Gunakan backup hPanel atau `mysqldump` resmi terhadap database LX yang benar. Verifikasi ukuran dan checksum dump. Simpan terenkripsi di luar document root.
2. **Private storage** — Salin root `LX_PRIVATE_STORAGE_PATH` (di luar web root) ke penyimpanan privat terenkripsi. Verifikasi jumlah file = jumlah avatar path pada database (baseline: 11). Cocokkan checksum sampel.
3. **Application release** — Catat exact SHA checkout + marker `public/lx-build/release.json`. Simpan salinan source + assets terverifikasi (CI artifact SHA256SUMS).
4. **Migration ledger** — Ekspor `php artisan migrate:status` (metadata only). Catat migration mana yang pending.
5. **Metadata** — Catat tanggal, retensi, engine/collation, jumlah row tabel kunci (users, player_profiles, activity_logs), dan referensi checksum.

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
| Document-root isolation | FAIL | MCP confirms Laravel app, config, storage, .env and composer files within registered public_html root; HTTP denial is not physical isolation. Remediation plan ready. |
| Database permissions | FAIL | Authorized SSH handoff confirms actual runtime identity and schema-wide ALL PRIVILEGES. Least-privilege and append-only audit remediation pending. |
| Remote DB access | FAIL (legacy) | `u925451093_luxury_app` allows host `%` (any host). `u925451093_lx_newera` has no remote rule (good). Legacy DB exposure must be reported to owner; do not change without approval. |
| HTTPS certificate | PASS (configuration) | Both sites active SSL, HTTPS redirect enabled; official expiry 2027-02-24. |
| Session/cookie security | PARTIAL | Runtime secure flag null (not explicitly true); HTTP-only true, SameSite lax. Previous HTTPS cookies observed Secure. Verify explicit configuration and proxy handling before production. |
| MFA enrollment | PENDING | Requires owner action |
| Privacy verification | PENDING | Code-level review in progress |
| Mail delivery | PENDING | Driver log; real delivery untested. |
| Queue processing | PENDING | Database driver; zero pending/failed jobs; no worker observed. |
| Storage permissions | PASS (development) | Actual private root mode 0700; no symlinks observed. |
| PHP extensions (ZIP, DOM, GD WebP) | PASS (CLI) | pdo_mysql, zip, dom, gd, openssl, mbstring, fileinfo, gmp, bcmath and imagewebp verified. |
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
| Deployment runbook | PASS (draft) | PRODUCTION_RELEASE_RUNBOOK.md exists; exact cutover steps pending target verification. |
| Owner production approval | BLOCKED | Requires explicit owner GO |
| DNS change | BLOCKED | Requires owner approval |
| SSL certificate | BLOCKED | Requires hosting access |
| Post-deployment verification | BLOCKED | Requires deployment completion |

## Critical Blockers — current after authorized SSH backup

1. **Restore rehearsal** — encrypted development archive verified, but no database restore to an isolated MariaDB 12.3.4 target has been demonstrated. Confirm an owner-approved target before decrypting or importing; never restore into live LX or legacy databases.
2. **Host hardening** — schema-wide ALL PRIVILEGES confirmed for runtime; physical document-root isolation remains FAIL. Plan and test least privilege, append-only audit grants and public-only document root on an isolated target before separately approved host changes.
3. **Owner visual approval and final browser smoke** — PR #15 remains draft. Earlier browser evidence is not a rerun of the final security-patched candidate.
4. **Independent review and remaining runtime checks** — mail delivery, queue processing, secure cookie configuration, MFA/recovery, branch protection and independent staging sign-off remain open.
5. **Official cutover** — separate legacy application backup and explicit owner GO remain mandatory.

SSH access and encrypted development backup creation are no longer blocked, according to the authorized SSH handoff below. Archive verification is not proof of restore.

## Owner Action Required

1. Confirm an isolated restore destination (prefer a disposable MariaDB 12.3.4 instance, with no public access or live DB credentials). Keep recovery material local and restricted; approve any new host/database resource separately.
2. Review the final dashboard preview and approve or request changes.
3. Review the proposed least-privilege, physical isolation, MFA and branch protection changes before execution.
4. Explicit GO before official cutover or DNS change.

## Next Executable Tasks

1. Locate the approved encrypted backup and confirm availability of the isolated target; verify archive integrity without displaying keys, credentials or personal data.
2. Rehearse restore of database, private storage and compatible application release on the isolated target per runbook §3. Verify counts, migration ledger, role/audit scope, avatar checksums, smoke and rollback safeguards. Record evidence or blocker.
3. Test runtime grants and physical public-root isolation on disposable infrastructure; do not alter live grants or hosting configuration.
4. Complete final authenticated browser acceptance on candidate 91f2fb5 (security patch 2e46e9b), then independent review and owner visual approval.
5. Recheck branch HEAD and all CI jobs before any approved staging merge; verify installed vendor versions and host smoke after deployment. Production remains NO-GO.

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

## Hostinger MCP read-only acceptance — 7 Desember 2026

Hostinger MCP connection confirmed by successful authenticated API reads for both LX domains only. No tokens or credential contents retrieved. Both sites are enabled, same shared hosting account/order, separate registered public_html directories. Development has one assigned database (3 MB of 3072 MB quota); official domain has zero assigned databases in the API. This does not prove no existing application database use. Do not create/attach/repoint a database without verifying live dependencies and cutover plan.

- Both web PHP configurations 8.3.37; zip, dom, gd, mbstring, fileinfo, intl, gmp and bcmath enabled; OpenSSL built-in. PDO MySQL not explicitly listed; sodium disabled; actual CLI and GD WebP capability require runtime check. PHP display_errors default Off and log_errors On; this is not proof of Laravel APP_DEBUG=false.
- Development SSL active, HTTPS redirect true, CDN enabled, server cache enabled, cacheless false. Official SSL active/lifetime (provider hssl, expires 2027-02-24 UTC), HTTPS redirect true, CDN enabled, server cache disabled. No settings changed. Origin and CDN consent/cache verification remains pending.
- Development root file metadata confirms .env, composer files, app/, config/, storage/, public/ in registered public_html. Physical public-only isolation gate FAIL; existing .htaccess/403 checks protect sampled routes but do not replace separation. No .env contents requested. Official root has a pre-existing different layout (_main_app, _subdomains, docs and .htaccess). Do not overwrite or repurpose without approved inventory, verified backup and rollback.
- Development assigned DB permissions include SELECT/INSERT plus UPDATE/DELETE, ALTER/DROP/CREATE and TRIGGER. This does not establish the active Laravel runtime identity or effective table-level grants, but does not meet documented least-privilege audit gate. Verify actual runtime grants before designing a scoped remedy; no permission changes performed.
- Account cron list empty; queue, scheduler and mail runtime checks pending. Website Git repository list empty for both; endpoint explicitly excludes GitHub/GitLab auto-deployments, so absence is not evidence that auto-deploy is disabled. Public marker evidence remains historical until terminal check. File content request for public release marker returned no usable result; do not infer server HEAD from it.
- API supports PHP configuration, SSL/CDN/cache settings, document-root file listing, DB inventory, Git repository management and DNS; no applicable shared-host shell, incoming SSH authorization or database/private-storage backup/restore operation discovered. Git deployment public key is outgoing Git access, not laptop SSH access. Do not use cron or file upload as an alternate terminal. Use authorized hPanel terminal or dedicated LX SSH instead.

Next: complete read-only runtime checks, verify backup inventory and separate restore target, then plan isolation/grant changes with owner approval. Final visual/authenticated acceptance, independent sign-off, staging merge and official GO remain separate. No hosting writes, DNS, deployment, database, account or settings changes were performed. CI 7/7 confirmed at 9d15464; docs-only update follows.

## Hostinger MCP file/git/database evidence — 7 Desember 2026 (putaran kedua)

Menggunakan endpoint baca-saja yang sama; tidak ada perubahan hosting.

### Deployed Git HEAD — PASS

- `.git/HEAD` → `6f432eacedfbea8d1e24b2f35ec1120ca01839c3` (main baseline).
- `.git/packed-refs` → hanya `refs/remotes/origin/main` = `6f432ea`; `.git/shallow` menandai shallow clone.
- Kesimpulan: development site menjalankan main 6f432ea, bukan kandidat 91f2fb5/2edb966. Release marker `02e815a` cocok dengan main. Kandidat belum dideploy; jangan asumsikan sebaliknya.

### PHP runtime — PASS (web configuration)

- `hosting_php_get`: PHP 8.3.37. Ekstensi enabled: zip, dom, gd, mbstring, fileinfo, intl, gmp, bcmath, pdo, nd_pdo_mysql, mysqlnd, imagick, opcache, imap, soap, sockets, xmlreader/writer/xsl, posix, sysv*.
- PDO MySQL driver hadir (`nd_pdo_mysql` enabled). `sodium` disabled — tidak dipakai aplikasi. CLI path belum terverifikasi (butuh shell).
- `display_errors` default Off, `log_errors` On — bukan bukti APP_DEBUG Laravel off.

### Database — engine/version/collation PENDING; grants verified

- Database yang di-assign ke development site: `u925451093_lx_newera`, user `u925451093_lx_admin`, host `srv1865.hstgr.io:3306`, 3 MB dari 3072 MB kuota, dibuat 2026-12-05.
- Seven databases total on the account; only `u925451093_lx_newera` is assigned to the development domain. `luxuryelite.web.id` has zero assigned databases.
- Permissions (hosting API, schema-wide): Alter, Create routine/view, Drop, Index, Lock tables, Select, Trigger, Create, Create temporary tables, Delete, Execute, Insert, References, Show view, Update, Alter routine, Event — semua `1`. Broad grants terkonfirmasi; belum least-privilege.
- Engine/versi/collation MySQL: tidak tersedia via API — butuh shell/owner.
- Remote access: hanya `u925451093_luxury_app` mengizinkan host `%` (any host). `u925451093_lx_newera` tidak punya remote rule — good. Temuan keamanan terpisah: DB legacy `luxury_app` memiliki aturan remote `%` yang mengizinkan sumber koneksi apa pun menurut panel; tidak membuktikan database bisa diakses tanpa autentikasi atau dari seluruh internet. Inventarisasi klien sah dan cek keterpaparan sebelum perubahan, lapor owner, jangan ubah sendiri.

### Private storage dan avatar — BLOCKED (findings)

- `storage/app/private` di development root hanya berisi `.gitignore` (0 file avatar). Baseline 11 avatar belum ada di path default.
- LX_PRIVATE_STORAGE_PATH eksternal (di luar web root) tidak bisa dibaca via MCP (file list terbatas document root). Perlu shell/owner atau cek konfigurasi `.env` (tidak dibaca).

### Document-root isolation — FAIL (fallback .htaccess, bukan fisik)

- Root `.htaccess` melarang dotfiles, app/bootstrap/config/database/docs/resources/routes/storage/vendor/tests/node_modules, dan melayani hanya `public/index.php` + fallback. Semua HTTP 403 sampling sesuai.
- Ini software-level isolation. File fisik Laravel tetap di dalam `public_html` (MCP listing mengonfirmasi .env, app/, config/, storage/, vendor/, artisan ada). Physical isolation gate tetap FAIL.

### Official domain (luxuryelite.web.id) inventory — BUKAN overwrite target

- Root `public_html` berisi: `_main_app/` (Laravel legacy TBX, punya composer.json, artisan, app/, storage/, public/), `_subdomains/test/`, `docs/`, `.vscode/`, `.htaccess`, `BRAINSTORM_TBX_TO_LX.md`, `VISI_PLATFORM.md`, `TODO_PLATFORM.md`, `MANAGEMENT_SPEC.md`, `REFERENCE_SCP_ALLIANCE.md`, `MANAGEMENT_DOCS.md`, `REVIEW_LEGACY_TBX.md`.
- `_main_app/public/`: `build/`, `images/Pengurus/`, `irzell.png`, `irzell.jpeg`, `Jersey.jpeg`, `favicon*`, `index.php`, `.htaccess`, `storage/players/`. Ini aplikasi lama TBX, terpisah dari aplikasi LX baru.
- Perintah owner: JANGAN menghapus/menimpa `_main_app`, `_subdomains`, atau file lama. Gunakan direktori baru untuk LX produksi.

### Mail dan queue — BLOCKED

- Cron account list kosong (0 job). Tidak ada bukti queue worker.
- Konfigurasi mail runtime (.env) tidak bisa dibaca tanpa membuka secret; tidak dibaca.

### Backup inventory — BLOCKED

- API hosting tidak menyediakan endpoint backup/restore untuk shared hosting. Backup hanya bisa dijalankan lewat hPanel UI oleh owner atau via shell.

### Remediation plan — Database permissions (proposal, tidak dieksekusi)

Setelah akses shell/owner tersedia dan tanpa mengubah live grants tanpa approval:

1. Inventarisasi: `SHOW GRANTS FOR CURRENT_USER();` dari aplikasi untuk mengonfirmasi runtime identity (`u925451093_lx_admin`).
2. Jika host mendukung, gunakan akun runtime terpisah dengan grants eksplisit per tabel operasional sesuai kebutuhan aplikasi. Jangan beri schema-wide UPDATE/DELETE atau global grants yang mencakup activity_logs; jangan beri DDL/INDEX/ALTER/DROP/TRIGGER/EVENT. Verifikasi kebutuhan privilege tambahan, bukan mengasumsikannya.
3. Buat akun migration terpisah (ALTER, CREATE, DROP, INDEX, REFERENCES, SELECT, INSERT, UPDATE, DELETE) hanya dipakai saat deploy.
4. Untuk `activity_logs`: grant SELECT dan INSERT saja. Grants MySQL bersifat aditif: grant tabel yang sempit tidak membatalkan UPDATE/DELETE pada schema atau global. Pastikan tidak ada grants luas melalui akun maupun role aktif. Jangan mengandalkan column-level revoke untuk meniadakan schema grant. Bila shared hosting tidak menyediakan grants per tabel / identitas terpisah, record keterbatasan sebagai gate FAIL dan ajukan keputusan owner sesuai Phase 1B.3; jangan memperlemah aturan secara diam-diam.
5. Uji: SELECT/INSERT audit sukses; UPDATE/DELETE/ALTER audit ditolak; FK database-managed actor nulling tetap bekerja. Rehearse pada disposable copy dulu, bukan live.

### Remediation plan — Physical document-root isolation (proposal, tidak dieksekusi)

Setelah owner approval dan backup verified:

1. Siapkan direktori release baru di luar `public_html`, misal `/home/u925451093/lx-releases/<sha>/` berisi full app (app/, config/, database/, resources/, routes/, vendor/, artisan, .env).
2. `public_html` untuk LX baru hanya berisi isi `public/` (index.php, .htaccess, build/, lx-build/, favicon*, robots.txt) dengan `index.php` yang menunjuk ke `../lx-releases/<sha>/vendor/autoload.php` dan `../lx-releases/<sha>/bootstrap/app.php` via symlink atau rel path.
3. Jangan pakai symlink jika hPanel menonaktifkan `FollowSymLinks`; alternatif: copy `index.php` dengan path relatif yang benar.
4. Set `LX_PRIVATE_STORAGE_PATH` ke `/home/u925451093/lx-private/` (di luar document root), 0750, bukan symlink ke public.
5. Verifikasi: `/`, `/roster`, `/login` 200; `/.env`, `/.git/config`, `/.git/HEAD`, `/vendor/autoload.php`, `/storage/logs/laravel.log`, `/artisan`, `/app/Models/User.php` 404/403 dari origin dan CDN; retired `/images/Pengurus/*` tetap 410.
6. Old `public_html` fallback .htaccess dihapus atau direduksi menjadi redirect-only; verifikasi tidak ada leakage.
7. Rollback harus mengembalikan pasangan source/vendor/assets yang kompatibel, seluruh isi public root dan entrypoint yang telah diverifikasi, konfigurasi vhost/routing dan path private storage yang sesuai. Kembalikan .htaccess saja tidak cukup. Rehearse switch dan reversal pada staging setelah backup terverifikasi; jangan melakukan rollback migrasi LX. Pertahankan APP_KEY dan data; bila perlu restore, gunakan tujuan terpisah dan rekonsiliasi writes sesuai Phase 1B.3.


## Review koreksi rencana sebelum eksekusi — ChatGPT

Checkpoint bc54254 verified via GitHub, three workflows completed successfully. Hermes' server HEAD evidence is recorded, not an independently repeated terminal check. API assigned DB user and permission metadata are not proof of the actual authenticated application runtime identity or effective grants; Phase D/F permission gate remains FAIL until verified. Remote '%' on legacy DB is a separate risk finding, not proof of breach or internet reachability. Identify authorized dependent clients before proposing a narrow replacement rule. Do not alter unrelated application databases.

Use only a dedicated owner-approved LX SSH key; the existing id_ed25519_hostinger_staging.pub has a PPDBM-labelled comment observed on the laptop. Do not treat it as LX-specific. Key authorization and live configuration changes require explicit owner approval. For APP_DEBUG, inspect effective Laravel config without dumping secrets; grep -c only counts matching lines, not the effective boolean. Validate actual disk root/file references without printing personal data. Preserve existing official application and backups, including its public roots, subdomain routes, configs and associated data/storage, separately from LX. Cutover and rollback must preserve both applications until an approved transition. Final acceptance, backup restore, runtime grants, physical isolation, MFA and independent review still outstanding. No hosting changes made in this documentation review.


## LX dedicated SSH access checkpoint

Owner approved continuation and dedicated LX key preparation. Existing local key pair named `id_ed25519_lx_hostinger` with comment `lx-hostinger-staging` was found and preserved; no new key generated and no existing key overwritten. Private file ACL inheritance disabled; local user, SYSTEM and Administrators only observed. Public-key fingerprint `SHA256:OAM9T/2+NWrtiWwsbC3QjBGjM50oyz+mDVZiQGwlfCw`. A single normal authentication attempt using this identity only, BatchMode and strict host-key checking, to the established staging SSH endpoint returned Permission denied (publickey,password), exit 255. Incoming authorization remains BLOCKED until the owner adds the dedicated public key in hPanel. Do not try alternative credentials or modify access controls as a workaround. No private key contents or other secrets retrieved.

Local branch synchronized at 67e04b4 and revision-matched release verified. The application preview at 127.0.0.1:7367 was restarted in the existing isolated worktree at 91f2fb5 after its SQLite isolation check; public /, /roster, /login returned 200 and unauthenticated /dashboard, /management, /superadmin returned 302. Release marker 2e46e9b. Authenticated browser acceptance still pending. CI at 67e04b4: audit success; mysql success; ci (8.5) success; ci (8.3) success; hostinger-assets success; ci (8.4) success; quality success.

Next executable action: owner authorizes the dedicated public key via normal hPanel SSH Access. Then verify connection using only that key, check LX staging runtime and backup inventory per runbook, and perform isolated restore rehearsal before any hosting changes. The owner's broad continuation approval does not replace visual acceptance, backup evidence, independent review, or a final GO for the specific cutover plan. PR #15 remains draft; no changes to Hostinger, live data, DNS, main or credentials.


## Authorized SSH runtime and encrypted backup — 7 December 2026, 23:47 WIB

Owner authorized the dedicated LX SSH public key. Normal SSH authentication succeeded (exit 0), strict host-key checking; the earlier access blocker is resolved. Read-only inspection confirmed actual HEAD 6f432ea and PHP CLI 8.3.37, nine migrations Ran, MariaDB 12.3.4-MariaDB-log and utf8mb4_unicode_ci. All required listed extensions plus imagewebp present. Laravel app environment production, debug OFF, key configured (not disclosed), config uncached. Actual runtime DB identity matches the assigned LX admin account; SHOW GRANTS confirms schema-wide ALL PRIVILEGES. Security gate FAIL. Session database driver, secure flag null, HttpOnly true, SameSite lax. Mail log, queue database, 0 jobs, 0 failed jobs, no LX queue/schedule process observed. Installed vendor packages still cbor-php 3.4.2 and pki-framework 1.6.3 (main baseline), pending candidate deployment and composer installation. Private disk resolves outside checkout with mode 0700; 11 profiles, 11 consents, 11 avatar paths, 11 existing files (452286 bytes, no symlinks), 1 user, 51 audit records, 9 migration rows. These are point-in-time development counts, not mandated future counts.

Development backup created via authorized SSH and encrypted on the owner laptop (AES-256-GCM) at UTC timestamp 20261207T164720Z. Included transactional logical dump (21 base tables), all private files, full development checkout/vendor/compatible assets and config recovery material. Temporary server backup directory cleaned on exit. Archive has 14830 entries; all 11 private-file checksums matched and nonvolatile row counts stable before/after. Verified encrypted archive decryption in memory, dump checksum, file checksums and required members. Ciphertext size 19409232 bytes; SHA-256 0f4687d59251491f884c65b38bf228ca9ba9dafe1d0459e79acdf5fcf85dd909. Backup is in owner-restricted LX-Secure-Backups folder; key in separate owner-restricted LX-Backup-Keys folder on same laptop. No archive, key, credentials or personal records committed. Store a second protected copy and recovery key separately; this backup is not yet a successful database restore, proof of fully quiesced cross-store snapshot, or backup of the existing official-domain application.

Owner plans to handle deployment using Git auto-deploy. Preserve the existing development target/main mapping; feature branch stays draft until acceptance, backup/restore and release prerequisites satisfied. Do not configure official domain to follow development commits; legacy application must be preserved and official cutover explicitly approved. Git sync alone cannot install PHP dependencies, check effective permissions, prove migration success or isolate physical document root. After any owner-triggered deployment verify actual HEAD, release marker, installed package versions, database and private files, debug/cookies and guest/authenticated smoke. No main merge, host deployment, live DB grant change, DNS or production write performed in this handoff. CI 7/7 confirmed at f30305e. Remaining: separate restore rehearsal on target engine, runtime grants and docroot hardening, owner visual/authenticated acceptance, mail/queue, MFA, independent sign-off and official GO.

## GitHub review — 8 December 2026

At e069356, all seven hosted jobs passed: tests 47871300196, linter 47871300164, dependency audit 47871300133. Release marker 2e46e9b and 52 recorded files; main remains 6f432ea. Earlier SSH/backup evidence is reported by the authorized handoff, not independently repeated in this review. Desktop Commander reported the owner laptop online but its read-only terminal request remained pending; no restore, host mutation or new deployment was performed. Next gate is an approved isolated restore target and final browser acceptance. PR #15 remains draft; production NO-GO.

## Static backend review — 8 December 2026

[Security source audit](SECURITY_SOURCE_AUDIT_2026-12-08.md) records credential/session lifecycle, email reauthentication, consent confirmation consistency, rate/resource limits and audit coverage findings. Previous code-level PASS findings remain scoped observations, not blanket approval. New findings require regression tests and owner-approved remediation plan; no source, dependency or host changes in this audit. Independent acceptance and production remain pending/NO-GO.

## Security Patch A candidate — 8 December 2026

Owner approved SEC-01/02/06 implementation. CredentialSecurity binds real sessions and pending factor challenges to a server-side HMAC of account credentials, rotates remember tokens, revokes database sessions and reset tokens on sensitive changes. Self-service password/email changes preserve only the reauthenticated current browser with a new session ID and remove old privileged proof. Email changes require current password; reset requires verified email and token revalidation under user lock. Audit records safe action metadata, not credentials. Existing sessions without the new proof must sign in again after deployment. No migration, dependency or live changes. Other status-only paths still rely on existing active-user middleware; in-flight request races, separate session connections and full multi-browser verification remain acceptance items. Old-address notification remains deferred until approved mail delivery is proven. Source candidate and tests are pending CI; build must be regenerated against committed source. Do not merge/deploy.

## Hostinger deployment mapping review — 8 December 2026, morning WIB

Hostinger authenticated metadata now reports Git auto-deploy enabled for BOTH luxuryelite.web.id and concise-aqua-wolf-03.hostingersite.com, each pointing to AhmadDFN/LX_NEWERA_WEBSITE main at its own public_html root. Both roots contain Laravel files, vendor directories and public/lx-build metadata; official SSL active, HTTPS redirect enabled, CDN enabled and server cache disabled; PHP 8.3.37 configured on both. File-content queries returned no usable data in this session; actual checkout SHA, vendor package versions, environment/DB mapping and HTTP health not confirmed. Public web fetch failed for both hosts. This is a change from the previous documented deployment mapping: a main merge can now trigger BOTH websites, so do not treat main merge as staging-only. Require explicit safe cutover approval, official-site backup/restore verification and runtime isolation or separate staging deployment mapping before merge. Do not repoint DNS or copy development .env/credentials. Laptop offline; Hermes backup/restore and final browser QA remain blocked. Candidate 041e6e2 passed PHP 8.3/8.4/8.5, MySQL and dependency audit; quality reported two PHP style issues, hostinger-assets rejected stale bundle. This commit addresses style findings; CI and regenerated release remain pending. No host settings changed.
