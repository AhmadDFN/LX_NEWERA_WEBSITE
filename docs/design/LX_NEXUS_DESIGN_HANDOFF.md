# LX NEXUS — Agent Design Handoff & Prompt Guide

Dokumen ini adalah panduan resmi penyerahan desain **LX NEXUS** (`lx-nexus-preview.html`) kepada agen coding (Hermes CLI, Claude Code, Cursor, atau Codex) untuk diimplementasikan pada repositori **`LX_NEWERA_WEBSITE`** (Laravel 13 + PHP 8.4 + Inertia.js + Svelte 5 + Tailwind CSS v4).

---

## 1. Cara Menyerahkan Desain ke Agen

1. **Simpan kedua file ke repositori:**
   Letakkan file berikut di dalam folder `docs/design/`:
   - `docs/design/lx-nexus-preview.html` (Visual & interactive source of truth)
   - `docs/design/LX_NEXUS_DESIGN_HANDOFF.md` (Spesifikasi token, aturan domain, dan prompt atomik)

2. **Jangan Minta Agen Mengerjakan Semua Modul dalam 1 Prompt:**
   - Meminta agen mengubah 9 halaman sekaligus berisiko menyebabkan regresi layout, error TypeScript/Svelte 5, atau merusak endpoint backend yang sudah berjalan.
   - Pecah menjadi **prompt atomik** (1 target per eksekusi) menggunakan template di Bagian 4.

3. **Wajibkan Verification Gate di Setiap Akhir Tugas:**
   Pastikan agen selalu menjalankan 4 perintah verifikasi berikut sebelum menyatakan selesai:
   ```bash
   composer run lint:check
   php artisan test --compact
   npm run types:check
   npm run build
   ```

---

## 2. Spesifikasi Visual & Design Tokens (Source of Truth)

Agen wajib menerjemahkan token dari `docs/design/lx-nexus-preview.html` ke stylesheet Tailwind CSS v4 (`resources/css/app.css`) dan komponen layout Svelte 5:

### A. Tipografi
- **UI Sans:** `Instrument Sans`, `Inter`, system-ui, sans-serif
- **Tactical / Data / Mono:** `JetBrains Mono`, ui-monospace, monospace (gunakan `tabular-nums` untuk countdown, WR%, skor, dan kuota roster)

### B. Palet Warna & Preset Gaya
| Token | Astra-Core (Default / Selaras Landing Page) | Nexus Classic (Alternatif) |
| :--- | :--- | :--- |
| Canvas Background | `#020612` | `#070D16` |
| Surface / Panel | `#071022` / `rgba(10, 18, 36, 0.86)` | `#0D1626` |
| Elevated Card | `#0C172E` | `#132038` |
| Primary Accent (Gold) | `#D4AF37` (hover `#F3D272`) | `#D4AF37` |
| Tactical Accent (Cyan) | `#22D3EE` | `#38BDF8` |
| Success / Win / IN | `#10B981` | `#10B981` |
| Warning / Tentative | `#F59E0B` | `#F59E0B` |
| Danger / Loss / OUT | `#EF4444` | `#EF4444` |
| Corner Styling | HUD Corner Brackets (1px subtle border + corner ticks) | Tactical Chamfered (`clip-path` sudut miring) |

### C. Struktur Navigasi Unified Workspace
- **Top Utility Bar (Desktop):** Brand mark LX NEXUS, Global Division Filter (`ALL`, `Warfare`, `Detonation`, `Operation`), Theme Toggle (`Dark`/`Light`), Preset Style indicator, Banner **View As** (amber jika aktif), dan Profile Capsule.
- **Contextual XMB Rail (Kiri Desktop / Drawer Mobile):**
  - **OPERATIONS:** Lobby & Command Hub, LX Calendar (WIB), Scrim Center & RSVP, Battle Records & WR, Hasil Media & VOD.
  - **PEOPLE:** Roster & Teams, Member & XLSX Import.
  - **PUBLIC CONTENT:** Public & Recruitment.
  - **SYSTEM (Khusus `superadmin`):** System Governance (`/superadmin/system`).

---

## 3. Aturan Domain, RBAC & Guardrails Wajib

Agen **DILARANG** melanggar aturan berikut saat mengimplementasikan UI maupun props Inertia:

1. **Tiga Divisi & Kapasitas Roster Resmi:**
   - **Warfare (`warfare`)** — Havoc Warfare 20v20: maks **25 pemain** (`20 starter + 5 substitute`), wajib mendukung `squad_code`.
   - **Detonation (`detonation`)** — Detonation 5v5: maks **7 pemain** (`5 starter + 2 substitute`).
   - **Operation (`operation`)** — Hazard Operations 3v3: maks **5 pemain** (`3 starter + 2 substitute`). *(Updated rule: 3+2)*

2. **Pemisahan Ketat Role vs Pathway:**
   - Website RBAC (`users.role`): `user`, `management`, `superadmin`.
   - Clan Membership Pathway (`player_profiles.pathway`): `casual`, `trial`, `competitive`.
   - Jangan pernah mencampur pengecekan izin akses halaman dengan status `pathway`.

3. **Public Privacy Guard (Wajib di Backend & Frontend):**
   Jangan pernah mengirim atau merender field internal berikut pada props halaman publik / tampilan `user` biasa:
   `account_uid`, `province`, `city`, `primary_role`, `secondary_roles`, `vehicle_specialties`, `is_ladies`, `pathway`.

4. **Zero Dummy Data di Production:**
   - Data simulasi di `lx-nexus-preview.html` hanyalah referensi visual.
   - Semua komponen Svelte 5 wajib membaca props real dari Laravel/Inertia dan menyediakan **Empty State** yang bersih saat database masih kosong.

5. **Format Waktu:**
   - Seluruh jadwal scrim dan kalender ditampilkan dalam zona waktu **WIB (UTC+7)**.

---

## 4. Prompt Atomik Siap Pakai untuk Agen Coding

Copy-paste prompt berikut **satu per satu** secara berurutan ke agen coding.

### Prompt 1 — Design Tokens & Unified Workspace Shell (Top Bar + XMB Rail)
```text
Baca docs/design/lx-nexus-preview.html dan docs/design/LX_NEXUS_DESIGN_HANDOFF.md.
Tugas (Target Tunggal): Terapkan design tokens Astra-Core (#020612, gold #D4AF37, cyan #22D3EE, Instrument Sans + JetBrains Mono) dan layout shell Unified Workspace (Top Utility Bar + Contextual XMB Rail desktop / drawer mobile + Theme Toggle Dark/Light + View As amber banner) pada layout dashboard Svelte 5 yang ada.
Batasan:
- Jangan ubah logika bisnis backend atau route yang sudah ada.
- Sembunyikan grup menu System (/superadmin/system) untuk selain role superadmin.
- Pastikan tidak ada data dummy hardcoded.
Akhiri dengan menjalankan: composer run lint:check, php artisan test --compact, npm run types:check, dan npm run build.
```

### Prompt 2 — Lobby Command Hub, Hero Versus Banner & Battle Records / WR
```text
Baca docs/design/lx-nexus-preview.html (bagian 01 Lobby & Command Hub dan 04 Battle Records & WR) serta docs/design/LX_NEXUS_DESIGN_HANDOFF.md.
Tugas (Target Tunggal): Terapkan tata letak Command Hub (Hero Versus Banner dengan countdown WIB, 6 quick-action tiles, live database summary counters, dan Division WR & Readiness Strip untuk Warfare 20+5, Detonation 5+2, dan Operation 3+2) serta halaman Battle Records & WR.
Batasan:
- Gunakan data real dari Inertia props dan siapkan Empty State yang rapi jika data kosong.
- Gunakan tabular-nums pada seluruh angka WR%, skor, dan countdown.
Akhiri dengan menjalankan: composer run lint:check, php artisan test --compact, npm run types:check, dan npm run build.
```

### Prompt 3 — LX Calendar (WIB), Scrim Center & Live RSVP
```text
Baca docs/design/lx-nexus-preview.html (bagian 02 LX Calendar, 03 Scrim Center, dan 05 Hasil Media & VOD) serta docs/design/LX_NEXUS_DESIGN_HANDOFF.md.
Tugas (Target Tunggal): Selaraskan tampilan LX Calendar (WIB), Scrim Center (filter 3 divisi, Live RSVP IN/TENTATIVE/OUT, Negotiation Board khusus management/superadmin, modal Request Scrim), dan entry point Hasil Media & VOD.
Batasan:
- Pertahankan validasi form dan otorisasi policy Laravel yang sudah ada.
- Pastikan responsif di desktop maupun mobile tanpa overflow horizontal.
Akhiri dengan menjalankan: composer run lint:check, php artisan test --compact, npm run types:check, dan npm run build.
```

### Prompt 4 — Roster & Teams (6 Kategori + Privacy Guard) & System Governance
```text
Baca docs/design/lx-nexus-preview.html (bagian 06 Roster & Teams, 07 Member & XLSX Import, 08 Public & Recruitment, dan 09 System Governance) serta docs/design/LX_NEXUS_DESIGN_HANDOFF.md.
Tugas (Target Tunggal): Terapkan tampilan Roster & Teams dengan 6 tab kategori (Management, Warfare, Detonation, Operation, Casual, All Members), indikator kuota resmi (Warfare 20+5 + squad_code, Detonation 5+2, Operation 3+2), serta pastikan Public Privacy Guard tidak mengekspos account_uid, province, city, primary_role, secondary_roles, vehicle_specialties, is_ladies, dan pathway pada tampilan user/publik. Selaraskan juga tampilan /superadmin/system untuk superadmin.
Akhiri dengan menjalankan: composer run lint:check, php artisan test --compact, npm run types:check, dan npm run build.
```
