# 03 — SOP & Alur Kerja Pengembangan

## 1. Alur Perencanaan & Eksekusi (`superpowers`)
1. **Brainstorming:** Klarifikasi kebutuhan bisnis, batas privasi, matriks RBAC, dan dampak skema database sebelum menyusun rancangan.
2. **Writing Plans:** Susun rencana implementasi terperinci (daftar migrasi, model, controller, *route*, komponen Svelte, dan skenario uji Pest) dan tunggu persetujuan pengguna sebelum menulis kode.
3. **Executing Plans:** Implementasikan kode per unit kerja kecil, verifikasi setiap perubahan, dan catat seluruh mutasi data penting ke `activity_logs` dalam transaksi yang sama.

## 2. Guardrail Khusus UI Publik (`astra-core-ui`)
- Untuk setiap perubahan pada `MainLayout.svelte`, `Home.svelte`, `Roster/Index.svelte`, dan sub-komponen publiknya, rujuk aturan desain di `.agents/skills/astra-core-ui/SKILL.md` dan `docs/00-core/STACK_AND_DESIGN.md`.
- Kerjakan perubahan UI publik secara bertahap (satu tahap per perintah pengguna) dengan Svelte 5 Runes (`$state`, `$derived`, `$effect`, `$props`).
- Bungkus seluruh animasi GSAP komponen di dalam `gsap.context()` pada `onMount`, panggil `ctx.revert()` saat *unmount*, dan hormati `prefers-reduced-motion`.

## 3. Standar Keamanan & Integritas Data
- **RBAC Server-Side:** Validasi peran asli pengguna (`$request->user()->role`) maupun peran efektif (`View As`) di server; kembalikan `403 Forbidden` jika `management` mencoba memutasi akun Level 2 atau Level 3.
- **Transaksi Atomik & Audit:** Bungkus operasi multi-tabel dengan `DB::transaction()` dan simpan entri `activity_logs` (*append-only*) beserta *snapshot* `before`/`after` tanpa mencatat password, token, atau rahasia.
- **Privasi Publik:** Gunakan `select()` eksplisit pada controller publik agar kolom internal (`account_uid`, `province`, `city`, `primary_role`, `secondary_roles`, `vehicle_specialties`, `is_ladies`, `pathway`) tidak pernah terkirim ke Inertia props publik.

## 4. Gerbang Verifikasi Wajib Sebelum Commit
Setiap perubahan kode wajib lulus empat pemeriksaan berikut:
1. `composer run lint:check` (atau `vendor/bin/pint --dirty --format agent` untuk merapikan PHP)
2. `php artisan test --compact` (seluruh suite uji Pest lulus)
3. `npm run types:check` (0 error & 0 warning dari `svelte-check`)
4. `npm run build` (kompilasi aset produksi Vite sukses)
