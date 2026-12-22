# LX — Controlled Auto-Deployment Pipeline (V3)

Status: **DESIGN / DRAFT — TIDAK AKTIF**. Kandidat referensi: PR #52, HEAD `4464f3ae711706be6c4e6f96ea5d682a564e8052`. Hostinger direct-clone auto-deployment **tidak diaktifkan**.

V3 menggantikan V2 (commit `47ae5da`, `f54a9c3`): logika deploy dipindahkan ke skrip yang dapat diuji, pengujian statis keyword diganti eksekusi nyata dengan fixture sintetis.

Acuan: [AGENTS.md](../../AGENTS.md), [PRODUCTION_RELEASE_RUNBOOK.md](PRODUCTION_RELEASE_RUNBOOK.md), [PHASE_1B_3_RELEASE.md](PHASE_1B_3_RELEASE.md).

---

## 1. Empat lapis identitas rilis

| Lapisan | Sumber kebenaran | Verifikasi |
|---|---|---|
| **Approved release SHA** | input `sha` (40-hex, disetujui owner, ancestor `origin/main`) | regex sebelum dipakai; `git merge-base --is-ancestor` |
| **Source build SHA** | `source-commit.txt` di artifact CI resmi `lx-hostinger-frontend` | harus identik approved SHA |
| **Artifact revision** | `release.json` (`public/lx-build`) dari artifact + dari source checkout | harus identik approved SHA |
| **Source checksum** | `SHA256SUMS` artifact + `SHA256SUMS` paket rilis (source + lx-build) | diverifikasi sebelum upload **dan** sebelum ekstraksi |

Tidak ada `git rev-parse` pada output `git archive`. Metadata `RELEASE_INFO` (`sha=...`, ditulis dari input tervalidasi) yang menjadi acuan setelah ekstraksi.

**Squash merge dan release marker.** `hostinger-assets.mjs verify` menerima `release.json` hanya bila `revision` adalah **ancestor** dari `HEAD`. Squash merge menghapus commit tempat aset dibangun, sehingga marker yang menunjuk commit branch gagal di `main` meskipun tree identik. Setelah merge yang membawa refresh aset: re-stamp `revision` ke merge commit `main` (checksum source dan daftar file tetap), buka PR kecil, lalu pakai tip `main` hasil merge itu sebagai approved SHA. `verify_release.sh` tetap mewajibkan `release.json` **artifact** memuat approved SHA, dan artifact dibangun oleh run pada SHA tersebut, sehingga identitas tetap utuh.

## 2. Job graph & konteks eksekusi

```
verify-release           (tanpa secret; validasi input, ref, ancestor, CI, artifact)
  ├─ rollback-snapshot   (environment lx-production; snapshot terenkripsi terverifikasi)
  │    └─ deploy         (environment lx-production; paket dari run ini)
  │         └─ smoke     (HTTP; gagal → safeguard rollback)
  ├─ dry-run-probe       (environment lx-production; READ-ONLY, main saja)
  └─ verify-only         (branch fitur: dry-run tanpa secret / tanpa host)
```

- **Concurrency**: `group=lx-production-deploy`, `cancel-in-progress=false` → antrian, tidak pernah paralel.
- **Ref trust**: deploy/rollback/snapshot hanya pada `refs/heads/main`; revisi workflow yang dipercaya = yang sudah ada di `main` (dilindungi branch protection).
- **Secrets**: hanya job dengan `environment: lx-production` (snapshot, deploy, rollback, dry-run-probe pada `main`). Branch fitur tidak pernah menerima secret.
- **Source CI run id** (`tests.yml`) dan **deploy run id** (`github.run_id`, dipakai `gh run download` untuk paket rilis) dipisah dan keduanya dicatat di `deployments.log`.

## 3. Gate CI (verify_release.sh)

- `REQUIRED_CHECKS_JSON` adalah **array JSON** yang diparsing dengan parser JSON (bukan multiline YAML/word-split).
- Cakupan pada SHA rilis yang persis sama: `ci (8.3)`, `ci (8.4)`, `ci (8.5)`, `hostinger-assets`, `mysql` (tests.yml), `quality` (lint.yml), `audit`, dan `browser`. Check wajib terbaru harus `status=completed` dan `conclusion=success`; missing/pending/failure/skipped → tolak.
- Hanya check bernama `verify-release` yang pending dan URL-nya menunjuk ID run deploy saat ini yang dikecualikan; check lain, termasuk check lain dalam run yang sama, tetap memblokir jika pending.
- Workflow audit dan browser berjalan pada setiap PR ke `main` dan push ke `main`, sehingga kedua gate tersedia pada SHA merge tanpa fallback ke bukti PR lama. Browser memakai database disposable dengan integrasi provider nonaktif.
- Regresi `check_gate.py` dijalankan di CI logika deploy serta sebelum verifikasi/package dalam workflow produksi. API check-runs dipaginasi menjadi NDJSON dan diparsing sebagai JSON, bukan TSV.
- **Isi paket rilis:** `source.tar.gz` adalah `git archive` (hanya berkas ter-commit, aset di `public/lx-build`), sementara `RELEASE_INFO` dan `lx-build.tar.gz` dikirim terpisah dengan `SHA256SUMS` atas keduanya. `remote_deploy.sh` menyalin `RELEASE_INFO` dan mengekstrak `lx-build.tar.gz` ke root staging (`RELEASE_INFO`, `lx-build/`), lalu memverifikasi `sha=` dan `release.json` sebelum aktivasi. Fixture uji mencerminkan bentuk paket ini agar regresi tidak lolos.

## 4. Struktur host (sibling layout)

```
~/public_html/                 ← document root fisik; entrypoint/index.php/.htaccess dipertahankan
   └─ lx-build/                ← aset frontend (diganti atomik dari paket terverifikasi)
~/lx-app-current -> ~/lx-app-releases/<sha>     ← symlink; TIDAK pernah dibuat otomatis
~/lx-app-releases/<sha>/       ← release immutable, tidak pernah dihapus/dibuat ulang
~/lx-shared/                   ← .env, storage/app/private, storage/logs (persisten)
~/lx-backups/<txid>/           ← snapshot per transaksi (db.sql.enc, assets.tar.gz, SHA256SUMS, TRANSACTION, prev-target)
```

- Layout **diverifikasi** (`public_html`, `lx-app-current`, `lx-shared` harus ada) sebelum aksi apa pun.
- Upload memakai path absolut relatif home `domains/luxuryelite.web.id/incoming-<txid>` yang sama dengan `REMOTE_ROOT`; job harus membuat direktori itu sebelum SCP.
- Bila `lx-app-current` masih direktori fisik (kondisi produksi saat ini), deploy **menolak** dengan pesan eksplisit. Tidak ada konversi otomatis.
- `APP_KEY`, `.env`, database, private storage, session, log: tidak pernah ditulis/dipindah oleh pipeline; hanya di-*symlink* dari `lx-shared`.

## 5. Migrasi pertama ke release-directory architecture (terpisah, butuh approval)

`scripts/deploy/bootstrap_release_layout.sh` — **tidak dipanggil pipeline**:

1. Owner memverifikasi backup penuh (hPanel atau dump terverifikasi) + rehearsal restore terisolasi.
2. Owner menyetujui jendela maintenance dan skrip.
3. Skrip memindahkan direktori aplikasi ke `~/lx-app-releases/<sha-HEAD>`, memindahkan `.env`/`storage` persisten ke `~/lx-shared`, dan membuat symlink.
4. `BOOTSTRAP_INFO` dicatat; smoke manual dilakukan sebelum pipeline dianggap siap.
5. Rollback bootstrap: kembalikan direktori dari `lx-app-releases/<sha>` ke posisi semula (prosedur tertulis, dieksekusi owner/SSH).

Tidak dijalankan dalam pekerjaan ini; tidak ada perubahan produksi.

## 6. Snapshot, backup & rollback

- Snapshot **sebelum** mutasi apa pun. Gagal membuat/verifikasi backup → deploy **berhenti**.
- Backup wajib **terenkripsi** (`ENCRYPT_CMD` hook, mis. `age`/`gpg`) dan **diverifikasi checksum** (`SHA256SUMS`); permission 600 saja tidak cukup. Plaintext dump dihapus setelah enkripsi.
- Setiap snapshot terikat **transaction id** eksplisit (`~/lx-backups/<txid>/TRANSACTION`, `prev-target`). Tidak ada heuristik "direktori terbaru".
- Rollback: `rollback <sha> <txid>` memulihkan `lx-app-current` ke `prev-target` + restore `lx-build` dari arsip (top-level `lx-build/` → `public_html/lx-build/`), lalu cache ulang dan `artisan up`.
- Kegagalan sebelum aktivasi → `safeguard` hanya membuka aplikasi kembali (release lama masih aktif). Untuk layout hasil bootstrap sebelum pipeline, `BOOTSTRAP_INFO` harus memuat SHA yang sama dengan target release; pemeriksaan runtime (`vendor/autoload.php`, `artisan`, `.env`, private storage) tetap wajib. Marker bootstrap yang hilang/salah atau runtime yang tidak lengkap tetap ditolak.
- Kegagalan setelah aktivasi / smoke gagal → `safeguard` menjalankan rollback penuh.
- `trap ... EXIT` menjamin aplikasi tidak tertinggal dalam maintenance mode.
- Migrasi tidak pernah di-rollback (LX forward-only); bila rilis dengan migrasi di-rollback, catat blocker + forward-fix.

## 7. Migrasi

- Default: bila ada pending migration → deploy ditolak.
- `allow_migrations=true` wajib disertai **inventory yang disetujui owner** (jumlah/nama pending). Ketidakcocokan → tolak.
- Hanya migrasi maju (`migrate --force`); `migrate:fresh`, `db:wipe`, `migrate:rollback`, `migrate:reset` dilarang.

## 8. Pengujian eksekusi nyata

`scripts/deploy/tests/run-tests.sh` menjalankan logika asli dengan fixture sementara, aplikasi rilis sintetis, DB fixture, dan mock `php`/`composer`/`mysqldump`/`curl`:

syntax bash, shellcheck (error severity), validasi SHA, verifikasi paket sukses, checksum salah → tolak, deploy sintetis sukses, deploy ulang SHA sama (no-op), backup hilang → tolak, layout host invalid → tolak, direktori fisik → tolak, migrasi tanpa approval → tolak, composer gagal → tanpa aktivasi, rollback txid eksplisit, txid duplikat → tolak, smoke sukses/leak/marker, dry-run tidak menulis host, metadata/aset dari paket, metadata SHA lain → tolak, snapshot pra-pipeline dipakai ulang, snapshot SHA lain → tolak, parsing nama migrasi `migrate:status` (nama tanpa `.php`, padding titik, status `Pending` di kolom akhir), cache dibangun dari path release final (bukan staging).

Di Windows lokal, sebagian test symlink di-*skip* karena MSYS tanpa hak symlink; `deploy-logic-tests.yml` (PR-only, Linux) menjalankan semuanya.

## 9. Bootstrap & keterbatasan GitHub

1. Workflow harus sudah ada di branch yang menjalankan `workflow_dispatch`; karena itu dry-run pertama dijalankan dari branch PR (verify-only, tanpa secret), lalu probe read-only setelah file ada di `main`.
2. **Environment required reviewers**: hanya tersedia pada plan berbayar (Team/Enterprise) untuk repo private; `environment` tetap memisahkan secret. Jika tidak tersedia, approval owner dilakukan di issue/PR secara tertulis sebelum dispatch, dan ChatGPT tetap satu-satunya deployment owner.
3. Branch protection `main`: require PR + required checks (`ci 8.3/8.4/8.5`, `hostinger-assets`, `mysql`, `quality`, `audit`, `browser`), dismiss stale approvals, larang force-push. Tidak ada opsi "hanya SHA tertentu" di GitHub; SHA dikunci lewat input + ancestor check + CI check.

## 10. Kredensial

Hanya GitHub Environment secrets: `LX_DEPLOY_SSH_KEY` (kunci SSH LX khusus, bukan PPDBM), `LX_DEPLOY_HOST_KEY` (baris `known_hosts` yang dipin), `LX_DEPLOY_HOST`, `LX_DEPLOY_USER`, `LX_DEPLOY_PORT`, `LX_ENCRYPT_CMD`/`LX_ENCRYPT_PASSPHRASE`. Tidak ada kredensial di chat, Git, atau dokumen.
