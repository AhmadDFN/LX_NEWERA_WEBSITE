# Fonnte Division Targets Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Admin memperbarui daftar grup Fonnte secara manual dan memetakan target terpisah per divisi untuk publikasi scrim.

**Architecture:** Snapshot grup tervalidasi disimpan di `fonnte_configs` lewat key konfigurasi yang sudah ada. Endpoint refresh admin berurutan memanggil Fonnte `fetch-group` lalu `get-whatsapp-group`; form menyimpan tiga pemetaan, dan publisher memilih berdasarkan slug divisi.

**Tech Stack:** Laravel 13, PHP 8.3, Pest, Inertia, Svelte 5.

**Spec:** `docs/superpowers/specs/2026-12-22-fonnte-division-targets-design.md`

## Global Constraints
- Tidak menambah dependency atau migrasi.
- Token tetap terenkripsi; jangan masukkan ke props, log, error, atau fixture output.
- Tidak mengirim pesan nyata; tes HTTP harus memakai `Http::fake()` dan `Http::preventStrayRequests()`.
- Refresh manual saja; GET halaman pengaturan tidak memanggil Fonnte.
- Target lama `target` tidak otomatis menjadi target divisi.
- Catat hanya metadata aman pada audit; pemetaan per divisi editable.

## Review Focus
- Respons refresh malformed/false atau timeout: snapshot lama tetap utuh; tes pada Task 1.
- Grup terhapus dari snapshot setelah refresh: mapping lama tidak dapat dipakai mengirim; tes pada Task 2.
- Divisi null/unknown atau konfigurasi kosong: gagal sebelum `/send`; tes pada Task 3.
- Refresh API gagal setelah langkah pertama: tidak menyimpan snapshot separuh; tes pada Task 1.
- Payload Inertia tidak boleh memuat token; pertahankan dan perluas tes index pada Task 2.

---

### Task 1: Manual Fonnte group refresh service and endpoint

**Files:**
- Create: `app/Services/FonnteGroupCatalog.php`
- Modify: `app/Http/Controllers/Admin/SystemController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Phase2A/FonnteAgendaTest.php`

**Interfaces:**
- Produces `FonnteGroupCatalog::refresh(): int`, storing normalized `{id,name}` groups and refreshed timestamp in `FonnteConfig` keys.
- Produces `SystemController::refreshFonnteGroups(Request $request)`, called by `POST /superadmin/system/fonnte/groups/refresh`.

- [ ] Add tests for ordered refresh calls, normalized snapshot, API failure retention, invalid response retention, and refresh route authorization.
- [ ] Run focused tests and confirm new tests fail for missing route/service.
- [ ] Implement refresh service using `POST https://api.fonnte.com/fetch-group` then `POST https://api.fonnte.com/get-whatsapp-group`, same encrypted token, timeout and no redirect.
- [ ] Add route/controller action, validate snapshot before atomic save, emit safe audit summary.
- [ ] Run focused tests and PHP lint; verify GET system page makes no HTTP requests.

### Task 2: Editable per-division mappings in System settings

**Files:**
- Modify: `app/Http/Controllers/Admin/SystemController.php`
- Modify: `resources/js/pages/admin/System.svelte`
- Modify: `tests/Feature/Phase2A/FonnteAgendaTest.php`

**Interfaces:**
- `index()` exposes `fonnte.groups`, `fonnte.groups_refreshed_at`, and mapping values for `warfare`, `detonation`, and `operation`; never token contents.
- `updateFonnte()` accepts enabled, optional token, and three nullable group ID mapping fields.

- [ ] Add tests for initial empty catalogue, exposed safe options, valid mapping saves, rejection of IDs outside current catalogue, and legacy target not copied to mappings.
- [ ] Run focused tests and confirm mapping assertions fail before implementation.
- [ ] Render refresh button and three accessible division selects; keep API token and enabled gate behavior.
- [ ] Save per-division keys transactionally; preserve legacy `target` without using it as fallback.
- [ ] Run focused PHP tests, Svelte type-check and build.

### Task 3: Division-aware publisher

**Files:**
- Modify: `app/Services/FonnteAgendaPublisher.php`
- Modify: `tests/Feature/Phase2A/FonnteAgendaTest.php`

**Interfaces:**
- `publish()` resolves only `target_{division.slug}` and requires it to match the current group snapshot before claiming/sending.

- [ ] Add tests proving different division mappings route to distinct targets and missing/stale mapping sends nothing.
- [ ] Run focused tests and confirm they fail because publisher uses legacy global target.
- [ ] Implement division mapping resolution and pre-flight validation without changing explicit publish or idempotency semantics.
- [ ] Run focused tests and full feature suite; run Pint and frontend checks.

### Task 4: Documentation and scoped delivery

**Files:**
- Modify: `docs/01-phases/PHASE_2A_LX_CALENDAR.md`
- Modify: canonical task register only through its controlled documentation PR.

- [ ] Document manual refresh, per-division mapping, safe failure behavior, and explicit publish requirement.
- [ ] Review `git diff --check`, changed-path allowlist, and status for unrelated files/secrets.
- [ ] Run full PHP suite, frontend build/type-check, and report any blocked checks.
- [ ] Commit only scoped, reviewed files; push feature branch and verify remote SHA. Do not merge or deploy without separate authorization.
