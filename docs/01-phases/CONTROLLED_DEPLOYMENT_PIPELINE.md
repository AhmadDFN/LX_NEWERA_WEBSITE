# LX — Controlled Auto-Deployment Pipeline (GitHub Actions)

Status: **DESIGN / DRAFT — TIDAK AKTIF**. Owner menyetujui desain pipeline terkendali; produksi belum disentuh. Kandidat saat desain ini: PR #52, HEAD `4464f3ae711706be6c4e6f96ea5d682a564e8052` (7/7 CI PASS). Default Hostinger direct-clone auto-deployment **tidak diaktifkan** dan tetap nonaktif.

Acuan wajib: [AGENTS.md](../../AGENTS.md), [PRODUCTION_RELEASE_RUNBOOK.md](PRODUCTION_RELEASE_RUNBOOK.md), [PHASE_1B_3_RELEASE.md](PHASE_1B_3_RELEASE.md).

---

## 1. Prinsip Desain

| Prinsip | Implementasi |
|---|---|
| Hanya SHA main yang disetujui | `workflow_dispatch` menerima input `sha`; workflow menolak SHA yang tidak bisa dijangkau dari `origin/main` (`git merge-base --is-ancestor`). |
| CI wajib lulus | Job verifikasi membaca status checks SHA tersebut via `gh api`; deployment dibatalkan bila ada check yang bukan `success` atau checksum `public/lx-build` tidak cocok dengan `release.json` + `source-commit.txt`. |
| Aset frontend resmi terverifikasi | `public/lx-build` di-deploy dari artifact CI `lx-hostinger-frontend` (tar + `SHA256SUMS`) milik SHA yang sama — bukan build lokal. |
| Struktur hosting dipertahankan | Deploy via SSH ke root aplikasi Laravel yang ada (`artisan` tetap di situ) dan document root fisik `public_html`; tidak memindahkan root, tidak mengubah `.htaccess`. |
| Konfigurasi produksi aman | `APP_KEY`, database, private storage, permission, dan `.env` produksi **tidak pernah** ditulis/di-patch oleh workflow. |
| Kredensial khusus | GitHub Environment `lx-production` secrets: `LX_DEPLOY_SSH_KEY` (kunci SSH LX terdedikasi — **bukan** key PPDBM), `LX_DEPLOY_HOST`, `LX_DEPLOY_USER`, `LX_DEPLOY_PATH`. |
| Rollback artifacts siap sebelum cutover | Job `rollback-snapshot` membuat `~/lx-backups/<ts>/` berisi dump database, tar `lx-build` lama, dan `prev-revision.txt` sebelum satu byte diganti. |
| Tidak ada migrasi destruktif otomatis | `migrate --force` forward-only hanya dijalankan bila input `allow_migrations=true` dan `migrate:status` memang menunjukkan pending; `migrate:fresh`, `db:wipe`, `migrate:rollback` **dilarang ada** di workflow. |
| Anti-deploy paralel | `concurrency: { group: lx-production-deploy, cancel-in-progress: false }` — antrian, bukan batal. |
| Isolasi branch | Tidak ada trigger `push`/`pull_request` di workflow; hanya `workflow_dispatch`. Feature/fix/docs/integration branches tidak tersentuh karena SHA harus ancestor `main`. |
| Persetujuan manusia | GitHub Environment `lx-production` dengan **Required reviewers** (owner). ChatGPT tetap satu-satunya deployment owner. |

## 2. Arsitektur

```
Owner/ChatGPT: gh workflow run deploy-production.yml -f sha=<40-hex> [dry_run=true] [allow_migrations=false]
        │
        ▼
GitHub Actions (workflow_dispatch, ref=main)
  [job 1 verify-release]                    [job 2 rollback-snapshot]
   - SHA ancestor of origin/main?             - SSH: dump DB + tar lx-build
   - CI checks success untuk SHA?             - + prev-revision.txt ke ~/lx-backups/<ts>/
   - release.json.source-commit == sha?            │
   - SHA256SUMS artifact cocok?                    │
        │                                          │
        └──────────────┬───────────────────────────┘
                       ▼ (keduanya PASS, setelah approval Environment reviewer)
  [job 3 deploy]
   - SSH: artisan down
   - Upload lx-build artifact → public_html/lx-build (rsync --delete)
   - git fetch && git checkout --detach <sha>  (root aplikasi)
   - composer install --no-dev --optimize-autoloader
   - config:cache, route:cache, view:cache
   - (opsional) migrate --forward-only bila allow_migrations=true
   - artisan up
        │
        ▼
  [job 4 smoke]
   - HTTP: / (200), /roster (200), /login (200), /.env (403), /.git/HEAD (403)
   - release.json masih cocok dengan sha
   - Tulis revisi terdeploy ke job summary + storage/deployments.log di host
```

**Isolasi worktree agen:** workflow hanya menerima `workflow_dispatch`; agen di worktree lokal tetap mengerjakan branch masing-masing (`feat/*`, `docs/*`, `fix/*`) tanpa memicu apa pun. Penambahan branch protection di `main` (bagian 5) menjamin merge produksi tetap lewat PR + CI.

## 3. Draft Workflow

File draft: [workflows/deploy-production.draft.yml](workflows/deploy-production.draft.yml). Aktifkan dengan menyalinnya ke `.github/workflows/deploy-production.yml` **hanya setelah** dry-run dan konfigurasi secrets/environment selesai (bagian 5–6).

## 4. Rollback

Rollback selalu aplikasi + aset, **tidak pernah database** (LX migrations forward-only):

1. `php artisan down`
2. `git checkout --detach $(cat ~/lx-backups/<ts>/prev-revision.txt)`
3. Pulihkan `lx-build` dari tar di `~/lx-backups/<ts>/` (rsync --delete)
4. `config:cache`, `route:cache`, `view:cache`, `php artisan up`
5. Bila kandidat menambah migrasi dan rollback terjadi: database tetap di depan; lakukan *forward fix* pada rilis berikutnya atau restore dump ke database **sementara terpisah** lalu tukar hanya dengan persetujuan owner (sesuai runbook §5).

Kriteria memicu rollback: smoke job gagal (`/` atau `/roster` non-200, jalur privat terbuka, `release.json` tidak cocok) — hentikan cutover, laksanakan rollback, catat bukti.

## 5. Yang Harus Dikonfigurasi Owner (belum dieksekusi)

1. **Secrets** pada GitHub Environment `lx-production` (Settings → Environments → New environment `lx-production`):
   - Buat kunci SSH baru khusus LX di hPanel → Add SSH Key (label `lx-deploy`), private key ke secret `LX_DEPLOY_SSH_KEY`.
   - `LX_DEPLOY_HOST` = `46.202.186.90`, `LX_DEPLOY_USER` = `u925451093`, `LX_DEPLOY_PORT` = `65002`, `LX_DEPLOY_PATH` = path root aplikasi LX produksi (diisi owner; verifikasi ada `artisan`).
   - Aktifkan **Required reviewers** pada environment `lx-production` (pilih owner/ChatGPT). Ini mengunci approval di UI GitHub sebelum job deploy berjalan.
2. **Branch protection `main`** (Settings → Branches):
   - Require pull request sebelum merge; dismiss stale approvals saat push baru.
   - Require status checks: `ci (8.3)`, `ci (8.4)`, `ci (8.5)`, `hostinger-assets`, dan job `mysql` pada `tests.yml`.
   - Non-admin enforce; larang force push & delete.
   - Catatan kemampuan: GitHub mengizinkan protection per-branch + required reviewers per-Environment; tidak ada opsi "hanya SHA tertentu" — kontrol SHA dicapai lewat input `sha` + validasi ancestor + CI check, karena merge ke `main` menghasilkan merge commit SHA baru. Rekomendasi: merge dengan **Rebase** agar SHA rilis = SHA kandidat, atau daftarkan merge-commit SHA hasil merge sebagai "approved SHA" pada issue/PR sebelum dispatch.
3. **Deployment approval capabilities** (ringkasan): Environment required reviewers (blocking, gratis untuk private repo? — private repo berbayar; jika tidak tersedia, fallback = approval manual owner di issue + ChatGPT hanya menjalankan dispatch setelahnya).

## 6. Prosedur Dry-Run (wajib sebelum produksi)

1. Push branch `docs/lx-controlled-deployment`; salin draft ke `.github/workflows/deploy-production.yml` **di branch ini saja** (tidak ke `main`), lalu jalankan: `gh workflow run deploy-production.yml --ref docs/lx-controlled-deployment -f sha=4464f3ae711706be6c4e6f96ea5d682a564e8052 -f dry_run=true`.
2. Dry-run mode menjalankan job 1 (verify) + koneksi SSH **read-only**: `git rev-parse HEAD`, `php -v`, `migrate:status`, pengecekan path `public_html` dan `~/lx-backups` (mkdir hanya untuk tes izin tulis pada dir backup, lalu hapus). Tidak ada `artisan down/up`, tidak ada upload, tidak ada migrate, tidak ada perubahan file aplikasi.
3. Owner memeriksa log GitHub Actions + hasil read-only di host.
4. Dry-run juga diuji **negative path**: dispatch dengan SHA dari branch feature → job 1 harus gagal `refusing to deploy non-main SHA`.
5. Setelah dry-run PASS dan owner menandatangani GO, jalankan produksi pertama dengan `allow_migrations=false` (atau `true` bila `migrate:status` menunjukkan pending dan owner menyetujui daftarnya).

## 7. Batasan

- Workflow draft **tidak diaktifkan** di `main` pada commit ini; Hostinger auto-deploy default tetap nonaktif.
- Kredensial, host, dan path hanya hidup di GitHub Environment secrets; tidak ada di chat, Git, atau dokumen ini.
- ChatGPT tetap satu-satunya deployment owner; workflow hanya memperketat, tidak menggantikan, persetujuan manual.
