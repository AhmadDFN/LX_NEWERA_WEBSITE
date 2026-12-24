# LX — Runbook validasi host dan rilis resmi

Status 7 Desember 2026: **NO-GO produksi**. Dokumen persiapan, belum dieksekusi di host. Acuan wajib: [Phase 1B.3](PHASE_1B_3_RELEASE.md), [Hostinger testing](HOSTINGER_TEST_DEPLOYMENT.md), [Master readiness](PRODUCTION_READINESS_MASTER.md). Target resmi luxuryelite.web.id; staging development/testing concise-aqua-wolf-03.hostingersite.com.

## 1. Gate kandidat sebelum merge ke main (staging saja)

1. Perbaiki dependency advisory setelah approval; audit ulang, test WebAuthn/auth dan jalankan seluruh quality gate. Commit source sebelum rebuild artefak CI. Verifikasi release marker dan semua job CI terbaru (termasuk dependency audit).
2. Lakukan smoke kandidat final, termasuk light/dark/system, keyboard/drawer, form, View As, security setting dan role boundaries; gunakan data sintetis. Catat acceptance owner.
3. Review diff dari main, pastikan tidak ada file lokal/QA/secret, lakukan review independen. Merge hanya setelah gate kandidat dan persetujuan visual; main merupakan deployment staging, bukan GO produksi. Catat SHA main dan CI push.

## 2. Pemeriksaan read-only di hPanel/SSH

Owner membuka terminal hPanel atau mengaktifkan akses SSH yang sudah diotorisasi secara privat. Jangan mengirim password, token atau private key ke chat. Jalankan dari root aplikasi yang benar (ada artisan). Jangan menjalankan perintah pada repository lain.

```bash
set -eu
php83=/opt/alt/php83/usr/bin/php
test -f artisan
test -x "$php83"
git rev-parse HEAD
"$php83" -v | head -n 1
"$php83" artisan migrate:status
"$php83" -r 'foreach (["pdo_mysql","zip","dom","gd"] as $x) { echo $x,": ",extension_loaded($x)?"yes":"no",PHP_EOL; } echo "GD WebP: ",function_exists("imagewebp")?"yes":"no",PHP_EOL;'
```

Periksa via panel dan aplikasi tanpa mencetak isi .env, key, password atau DSN: PHP web runtime, engine/version/collation, APP_DEBUG off, konfigurasi URL, physical public document root, runtime/migration identities, root private storage di luar web root dan checkout, jumlah profil/consent/avatar/path yang aktual dan file tersedia. Catat hanya metadata/count yang disanitasi. Verifikasi public marker dan checksum dengan CI SHA; HTTP status-only untuk jalur privat. Uji origin dan edge sesuai akses. Jangan ubah pengaturan di tahap ini.

## 3. Backup dan rehearsal (sebelum perubahan hosting)

- Identifikasi database LX yang benar dan private disk external. Gunakan backup hPanel atau mekanisme database resmi yang konsisten, dengan akses owner. Simpan database dump, private storage, compatible application+asset release, metadata migrasi dan konfigurasi pemulihan di penyimpanan privat terenkripsi di luar document root; APP_KEY dipertahankan, jangan dicetak/di-commit. Verifikasi checksum, ukuran dan keberadaan artefak; catat tanggal dan retensi.
- Buat tujuan restore terpisah yang disetujui, jangan gunakan schema/database production. Restore database dan private storage matching; cek row counts, role, actor snapshots, migration ledger, seluruh avatar checksum dan referensi. Rehearse aplikasi dengan key kompatibel dan salinan data yang aksesnya terbatas; gunakan data scrubbed/sintetis untuk mutasi dan pengujian. Jangan membuka salinan publik.
- Uji rollback rejection/upgrade dan concurrency pada database disposable engine/collation target; runtime audit SELECT/INSERT dan denied UPDATE/DELETE/DDL. Jangan mengubah live grants tanpa persetujuan. Jika restore/grant tidak didukung, tandai blocker dan ajukan keputusan owner.

## 4. Staging hardening dan acceptance

- Physical isolation: public/ saja atau aplikasi di luar public_html; root fallback .htaccess saja tidak cukup. Lindungi private files, log, .git, environment, vendor, foto lama. Uji HTTP response dari origin/CDN; unexpected success pada private route = stop.
- Verifikasi HTTPS/SSL, secure/HttpOnly session cookies dan SameSite, header hardening yang kompatibel, debug off, PHP extensions, mail dan queue dengan test sink yang disetujui. Tinjau branch protection/required checks bersama owner.
- Owner dan manager enroll TOTP secara privat; uji owner recovery dan enforcement pada staging sebelum mengaktifkan di produksi. Jangan mengubah kredensial/APP_KEY. Uji role, consent withdrawal dengan synthetic fixtures, audit append/scope, roster, XLSX, session revocation dan foto persistence. Independent reviewer isi form Phase 1B.3.

## 5. GO dan cutover domain

Sebelum perubahan, catat exact SHA, verified backup reference, migration status, source/target document root, domain/DNS existing dan proposed records, TTL, sertifikat, app URL, cookie domain, storage continuity, rollback criteria dan siapa yang berwenang. Jangan menganggap HTTP 200 pada domain resmi sebagai bukti domain sudah menunjuk kandidat. Owner harus menyetujui exact changes dan GO; jangan mengubah DNS, domain, MFA enforcement, runtime grants, live database atau credentials tanpa approval.

Sesudah GO: deploy pasangan source/assets terverifikasi sesuai runbook host, jalankan hanya migrasi maju yang memang pending setelah backup, preserve key/database/storage; verifikasi TLS dan DNS lalu guest/public/authenticated smoke, audit writes, consent/cache, assets, mail/queue, error logs. Jika gagal, hentikan cutover atau pause writes sesuai risiko; utamakan compatible application/asset revert atau forward fix. Restore database hanya ke tujuan terpisah dulu, cocokkan row count/checksum dan rekonsiliasi writes, switch dengan persetujuan owner. LX migrations forward-only, tidak memakai migrate:fresh/db:wipe/rollback LX. Catat release SHA, waktu, bukti dan reviewer sign-off.

## Fonnte WhatsApp agenda — candidate gate

Fonnte WhatsApp agenda merged to `main` via PR #78 (merge commit `a36613492d1fd1537a2d65ee24de884fddf3660b`, CI green on main). The feature is staging-ready, not a production GO. Verified before merge: exact-SHA CI green (PHP 8.3/8.4/8.5, MySQL 8.4 migration + Phase1B/2A + DatabaseEngineTest, quality, browser QA, Hostinger assets) and a revision-matched `lx-hostinger-frontend` artifact whose source SHA, archive digest, and release marker all verify. Before production deploy, still require: owner GO naming the deploy action, isolated restore rehearsal on MariaDB, owner approval of the target WhatsApp group, and Superadmin token/group configuration on staging with Fonnte left disabled until verified. Automated tests use HTTP fakes; never send real WhatsApp during CI or QA. The token is encrypted with `APP_KEY`, never exposed in page props/session old input/logs, and production sending must remain disabled until a Superadmin configures and verifies the group. A claimed publication blocks subsequent event edits; stale `sending` records move to manual `review`, never auto-retry. `queued` means provider acknowledgement only, not delivery.

Acceptance update (23 December 2026): the owner-approved production deployment at `ee90def8ab7a2932d9dc94bbeede2f7815aeeadd` was verified live, `#91` added independent division targets with a manual catalogue refresh, and one explicit calendar publish per division was confirmed received in each authorized group. This record supersedes the staging-only status above; the earlier gate list stays as historical evidence of the approvals and checks that led to it.

## Deploy-readiness checkpoint (2026-12-21)

Kandidat deploy: `main` tip `3f24c7d86f71ba527231668e3beff361a693e98f` (PR #78 + PR #79 dependency-audit patch).

Terverifikasi (dry-run evidence):
- Seluruh required checks success di SHA tersebut: ci 8.3/8.4/8.5, mysql, hostinger-assets, quality, audit (dependency audit dispatched, hijau setelah patch symfony/guzzle — CVE-2026-149613 dsb.), pr:browser (via PR head `679d514`).
- Artefak `lx-hostinger-frontend` run 50751935606: digest SHA256SUMS cocok, source-commit == SHA, revision release.json cocok.
- Probe host read-only (SSH, BatchMode): PHP 8.3.38; app live di `~/domains/luxuryelite.web.id/lx-app-current` (fisik, bukan symlink) revisi `902fb05`, migrasi berjalan sampai `2026_12_13_000002_create_activity_log_outbox`; `public_html` ada di sebelahnya.

Blokir yang tersisa (aksi owner, berurutan):
1. Konfigurasi GitHub environment `lx-production` (required reviewers = Environment approval gate) — environments API masih kosong.
2. Set secrets: `LX_DEPLOY_SSH_KEY`, `LX_DEPLOY_HOST_KEY`, `LX_DEPLOY_PORT`, `LX_DEPLOY_USER`, `LX_DEPLOY_HOST`, `LX_ENCRYPT_CMD` (repo secrets masih kosong).
3. Putuskan base-dir bootstrap: pipeline mengasumsikan `~/lx-app-current` level home, tetapi app fisik ada di `~/domains/luxuryelite.web.id/lx-app-current`. Jalankan `bootstrap_release_layout.sh` dengan base yang dipilih dan sesuaikan `LX_BASE` di workflow, lalu repoint webroot bila perlu.
4. Owner GO, aktifkan workflow (salin `docs/01-phases/workflows/deploy-production.draft.yml` ke `.github/workflows/deploy-production.yml`), dispatch `dry-run`, kemudian `deploy` dengan `allow_migrations=false`.
5. Approve migrasi Fonnte by exact name (`2026_12_22_000001_create_fonnte_configs_table`, `2026_12_22_000002_create_calendar_fonnte_publications_table`) lalu deploy ulang dengan `allow_migrations=true`.
6. Persetujuan target grup WhatsApp; Superadmin mengisi token/target di `/superadmin/system`; Fonnte tetap disabled sampai terverifikasi.

## 6. Persetujuan yang belum ada

- Dependency patch telah disetujui dan diterapkan di kandidat; verifikasi instalasi vendor dan audit di staging masih pending.
- Dashboard visual final dan merge staging.
- SSH LX telah diotorisasi dan backup development terenkripsi telah dibuat menurut handoff 7 Desember 2026; tujuan restore terisolasi dan rehearsal masih pending.
- MFA enrollment/enforcement, perubahan grants/physical document root bila dibutuhkan, branch protection dan independent review.
- GO produksi dan perubahan domain/DNS yang spesifik.

## Dependency remediation update

Owner approved and candidate source 2e46e9b contains the two narrow security patches. Local audit is clear, regression suite and hosted dependency audit passed. Verify final asset commit CI; ensure Hostinger actually installs dependencies from the new lockfile with its supported PHP 8.3/Composer procedure after staging approval, rather than retaining vulnerable vendor files. Verify installed versions, audit, and approved passkey/authentication acceptance. Do not change production credentials or MFA enforcement.

## Safety clarification following host inventory

Actual staging HEAD reported by Hermes is main 6f432ea. Do not deploy candidate until authorized staging acceptance/merge and backup prerequisites are met. The existing official domain serves an older application layout: inventory its actual data dependencies and secure verified backups before any cutover. Use a separate LX release root and rehearse full reversal of public entrypoints, routing, assets, vendor, storage and compatible configuration. Restore only .htaccess is not a rollback plan.

The runtime audit gate requires explicit table grants: SELECT/INSERT for activity_logs, operational-table privileges only where needed. MySQL privileges are additive; a narrow table grant never cancels broad schema/global grants. Verify actual CURRENT_USER and effective grants with a supported authorized terminal. If shared hosting cannot enforce the rule, record the blocker and seek owner decision rather than weakening the gate. Legacy remote '%' rule requires independent dependency inventory and approval before changes. Do not infer compromise from rule metadata.

The existing SSH key labelled PPDBM must not be reused automatically. Use a dedicated LX key or owner-authenticated hPanel terminal. Check effective APP_DEBUG boolean via Laravel, not a line count in .env. Never print credentials or full environment/config dumps.

## Production acceptance — 24 December 2026

Owner-approved release `ed50ca84e94752f0ea46365efb8ad3b2b0ea5305` (PR #96) was deployed through the controlled workflow: dry-run [51636837683](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51636837683) PASS, deploy [51637071484](https://github.com/AhmadDFN/LX_NEWERA_WEBSITE/actions/runs/51637071484) PASS (deploy, forward-only migrations, smoke). The two approved Scrim migrations ran as batch 8 with the exact inventory `2026_12_11_000001_create_scrim_domain_tables,2026_12_19_125609_add_scrim_schedule_times_to_scrim_matches`; backup was created before activation. Public marker and HTTP smoke matched the release SHA, and the served `Calendar/Index` and `System` bundles contain the Scrim drawer and Fonnte UI respectively. This supersedes the "Blokir yang tersisa" list above for the deployment path; the list remains historical evidence of the approvals that were obtained. Two pipeline blockers were fixed before this release: #94 (dependency advisory) and #95 (smoke job now runs `scripts/deploy/smoke.sh` over the approved SSH channel from the hosting host, because public CI runner IPs receive 403 from the site edge; `environment: lx-production` restores the rollback safeguard secrets). A smoke failure still invokes the rollback step — verify its job result separately rather than inferring rollback success from the step name.

## Restore checkpoint — 8 December 2026

The authorized SSH handoff in PRODUCTION_READINESS_MASTER.md supersedes the earlier access blocker. Development backup archive integrity was reported verified; this is not a completed restore. Before importing, confirm a separate owner-approved MariaDB 12.3.4 target, no public exposure and no connection to live LX or legacy schemas. Keep backup key and recovery material local and restricted. Use the compatible baseline 6f432ea and private files for recovery smoke, then separately test the candidate upgrade. Run mutation and negative-grant tests only against disposable fixtures. Record checksums/counts, engine, target isolation and outcome without committing personal data. Do not create paid hosting resources, change live grants, physical docroot, DNS, or deploy without separate approval.
