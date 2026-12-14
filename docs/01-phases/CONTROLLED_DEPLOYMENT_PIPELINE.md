# LX — Controlled Auto-Deployment Pipeline (GitHub Actions) — V2

Status: **DESIGN / DRAFT — TIDAK AKTIF**. Kandidat referensi: PR #52, HEAD `4464f3ae711706be6c4e6f96ea5d682a564e8052`. Default Hostinger direct-clone auto-deployment **tidak diaktifkan**.

Revisi V2 menggantikan desain awal (commit `47ae5da`): menambahkan pin host-key, paket-basis deploy, validasi checksum empat lapis, gerbang backup, dan negative tests.

The default branch's first successful merge commit is then the trusted workflow revision.
**Note (finding 7):** do **not** assume rebase merge preserves the commit SHA — GitHub may
rewrite committer metadata or squash; the approved release SHA must be recorded
*after* the merge (`git rev-parse origin/main`) in the approval issue, then passed
verbatim as the `sha` input.

Acuan: [AGENTS.md](../../AGENTS.md), [PRODUCTION_RELEASE_RUNBOOK.md](PRODUCTION_RELEASE_RUNBOOK.md), [PHASE_1B_3_RELEASE.md](PHASE_1B_3_RELEASE.md).

---

## 1. Konsep SHA & Checksum (empat lapis)

| Lapisan | Definisi | Verifikasi |
|---|---|---|
| **Approved release SHA** | Commit source yang disetujui owner untuk rilis (input `sha`). | Harus ancestor `origin/main` dan seluruh required checks `success`. |
| **Source build SHA** | SHA di dalam artifact CI resmi (`source-commit.txt`). | Harus sama dengan approved release SHA. |
| **Artifact revision** | Marker build frontend (`release.json` di `public/lx-build`). | Harus sama dengan approved release SHA. |
| **Source checksum** | Checksum isi paket: `sha256sum lx-build.tar.gz` + SHA256 tree `git archive`. | Diverifikasi ulang sebelum upload; perubahan = abort. |

## 2. Jobs & Urutan

```
workflow_dispatch (sha, action=dry-run|deploy|rollback)
  │
  ├─ [verify-release]  SHA valid? ancestor main? CI success? artifact cocok?
  │
  ├─ [rollback-snapshot]  (deploy saja) snapshot DB+aset lama, verifikasi ada
  │
  ├─ [deploy]  package-based: lx-app-releases/<sha> + symlink lx-app-current
  │
  ├─ [smoke]  HTTP gates; gagal → safeguard rollback
  │
  └─ [dry-run-probe]  (dry-run saja) read-only, tanpa mutasi host
```

- **Secrets** hanya diakses job yang butuh (`deploy`, `safeguard`, `dry-run-probe`); `verify-release` tidak menyentuh host.
- **Concurrency**: `concurrency.group=lx-production-deploy, cancel-in-progress=false` — antrian, tidak pernah deploy paralel.
- **`environment: lx-production`** dengan Required reviewers di semua job yang berhak menyentuh produksi.

## 3. Isolasi Branch & Trusted Revisions

- `workflow_dispatch` hanya diterima bila `github.ref_name == 'main'` **atau** input `dry_run=true` (untuk uji coba di branch fitur). Branch lain tidak bisa deploy nyata.
- File workflow direvisi lewat PR docs-only; produksi hanya mengenal revisi yang sudah merge ke `main`.
- Dry-run benar-benar read-only: tidak menulis file, tidak membuat dir backup, hanya GET.

## 4. Struktur Host (sibling layout)

```
~/lx-app-current/            ← symlink → lx-app-releases/<sha>
~/lx-app-releases/<sha>/     ← checkout paket (immutable per rilis)
~/lx-shared/                 ← .env, storage/app/private (dipertahankan antar rilis)
~/public_html/               ← document root; berisi lx-build/ + entrypoint
```

- `APP_KEY`, database, private storage, konfigurasi, permission: **tidak pernah ditulis** oleh pipeline; `lx-shared` hanya di-*link*, bukan diubah.
- Rollback = re-point symlink `lx-app-current` + restore `lx-build` lama (tanpa menyentuh DB).

## 5. Rollback

1. `php artisan down` (bila belum down).
2. `ln -sfn ~/lx-app-releases/<prev-sha> ~/lx-app-current` (atomic switch).
3. Restore `public_html/lx-build` dari tar snapshot.
4. `config:cache`, `route:cache`, `view:cache`, `php artisan up`.
5. Verifikasi smoke ulang.
- Migrasi **tidak di-rollback** (LX forward-only). Bila migrasi sudah berjalan dan rollback terjadi, catat blocker + forward fix; jangan mencoba `migrate:rollback` produksi.

## 6. Negative Tests & Failure-Path Tests

Skrip validasi: `docs/01-phases/workflows/validate-deploy-design.sh` (di-commit bersama file ini). Menguji:
1. YAML parse valid (via `python3 -c "import yaml; yaml.safe_load(...)"`).
2. Tidak ada `migrate:fresh`, `db:wipe`, atau `migrate:rollback` di workflow.
3. SSH host-key verification **wajib** (`StrictHostKeyChecking=yes` + `known_hosts` terisi); tidak ada `accept-new` atau `StrictHostKeyChecking=no`.
4. Interpolasi input `${{ }}` hanya di `env:` atau string aman, bukan langsung di `run:` tanpa quoting.
5. Job deploy wajib punya `needs` ke `rollback-snapshot`.
6. Smoke job menutup seluruh kombinasi 403/404 dan gagal bila path privat terbuka.
7. `dry-run` tidak memanggil `mkdir`, `touch`, atau operasi tulis di host.

Hasil validasi lokal (commit ini): **PASS** (lihat riwayat CI / jalankan ulang skrip).

## 7. Bootstrap & Limitations

1. Salin `docs/01-phases/workflows/deploy-production.draft.yml` → `.github/workflows/deploy-production.yml` **di branch terpisah**, bukan langsung di `main`.
2. Dry-run dijalankan dari branch tersebut (`gh workflow run --ref <branch>`) → memvalidasi YAML + akses secrets + read-only probe.
3. Setelah dry-run PASS dan review, merge ke `main` untuk mengaktifkan deploy nyata.
4. **Keterbatasan GitHub plan**: *Environment required reviewers* hanya tersedia pada plan berbayar (Team/Enterprise). Jika tidak tersedia, gunakan gerbang manual: owner menyetujui di issue + ChatGPT menjalankan dispatch setelah konfirmasi tertulis.

## 8. Kredensial

- Kunci SSH khusus deploy (bukan PPDBM), disimpan sebagai GitHub Environment secret `LX_DEPLOY_SSH_KEY`.
- Host key produksi disimpan sebagai secret `LX_DEPLOY_HOST_KEY` (format `known_hosts`); diverifikasi setiap koneksi.
- Tidak ada kredensial di chat, Git, atau dokumen ini.
