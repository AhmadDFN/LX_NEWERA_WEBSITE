# iZuna handoff — LX Discord Scrim Center (Hermes Lead) — 9 Desember 2026

> Sanitized. Tanpa token, tanpa URL webhook. Mission file: `pasted_content_2026-12-08_18-51-58-287_32ba12.txt`.
> Catatan integrasi Discord ini TIDAK mengubah implementasi Laravel apa pun.

## Final report (mission §16)

### CONNECTION
- Authenticated bot: `iRzell Hermes LX` (App ID `1577942346597793913`), bot flag true, AUTH OK via DPAPI-stored token (tidak pernah masuk konteks/log).
- Guild: `LUXURY ELITE` (`1370346992018133082`) — nama & ID cocok sebelum write pertama (identity check memblokir write bila tidak cocok).
- REST API: `https://discord.com/api/v10`, PowerShell client (TLS 1.2, rate-limit retry pada `retry_after`, header `X-Audit-Log-Reason` di setiap write).

### CHANNEL MAPPING
| Resource | ID | Tipe |
|---|---|---|
| Kategori `LX SCRIM CENTER` (private) | `1579943003118772234` | 4 (category) |
| `🤖・izuna` | `1579943007308873878` | 0 (text) — BARU (owner setuju buat baru; forum `lx-schedule` `1579900294601511065` dibiarkan utuh) |
| `📅・scrim-detonation` | `1579943013080109197` | 0 (text), auto-archive 1440 mnt |
| `📅・scrim-warfare` | `1579943019225030666` | 0 (text), auto-archive 1440 mnt |
| `📅・scrim-operation` | `1579943030960693308` | 0 (text), auto-archive 1440 mnt |

Semua channel memakai topic sesuai mission §9.

### ROLE MAPPING
| Role | ID |
|---|---|
| FAMS | `1370396812267094036` |
| Administrator | `1374246948185313280` |
| Compe | `1379031974773129380` |
| iZuna (managed integration role) | `1579862284161912905` |
| Hermes (iRzell Hermes LX MANAGER) | guild-level permission sementara (role `1579929784870371348`); TIDAK diberi overwrite channel; Administrator sudah dicabut — sisa permission lihat bagian Closeout |

### Permission yang diterapkan (terverifikasi GET re-read)
- Kategori: `@everyone` DENY View Channel; allow View Channel untuk FAMS/Administrator/Compe/iZuna.
- 3 scrim channel: FAMS & Administrator = VIEW+SEND+EMBED+HISTORY+APP_COMMANDS+SEND_IN_THREADS+CREATE_PUBLIC+MANAGE_THREADS allow, CREATE_PRIVATE deny; Compe = VIEW+HISTORY+APP_COMMANDS+SEND_IN_THREADS allow, SEND+CREATE_PUBLIC+CREATE_PRIVATE+MANAGE_THREADS deny; iZuna = VIEW+SEND+EMBED+HISTORY+SEND_IN_THREADS allow, CREATE_PUBLIC+CREATE_PRIVATE+MANAGE_THREADS deny.
- `🤖・izuna`: sama seperti scrim, kecuali Compe di-allow SEND (chat normal) dan Embed Links inherit.
- Thread inherit permission parent-nya (discord-native); create thread hanya FAMS/Administrator → konsep V1 "ONE SCRIM = ONE ANNOUNCEMENT = ONE DISCUSSION THREAD" terpenuhi tanpa auto-thread.

### WEBHOOK MAPPING
| Webhook | Channel | Status |
|---|---|---|
| `iZuna \| Detonation` | `1579943013080109197` | Created (URL disimpan DPAPI di `C:\Users\ASUS\.lx-secrets\scrim-webhooks.dpapi`) |
| `iZuna \| Warfare` | `1579943019225030666` | Created (URL disimpan DPAPI) |
| `iZuna \| Operation` | `1579943030960693308` | Created (URL disimpan DPAPI) |

Tidak ada test message. Tidak ada general calendar webhook.

### SECURITY
- Verifikasi efektif: script `verify` (GET-only) PASS — 20/20 overwrite, tipe channel, parent, topic, 3 webhook bound.
- Sub-Agent 1 (Security Auditor, read-only): **PASS** — aritmetika 16 integer benar; deny kategori cukup menutup akses Member/Girls Fams/Visitor dan bot roles non-otorisasi; efektif Compe: tidak bisa kirim di scrim parent, bisa posting di thread buatan FAMS/Admin.
  - Temuan (pre-existing, bukan dari perubahan ini): 5 bot roles lain memegang guild ADMINISTRATOR (carl-bot, TempVoice, MEE6, FlaviBot, Hydra) sehingga bypass kategori private. Di luar scope mission; tidak diubah.
  - Rekomendasi: jangan tambah member-level overwrite VIEW di channel baru (member-level allow VIEW mengoverride semua deny role).
- Sub-Agent 2 (Architecture & Verification, read-only): **COMPATIBLE** dengan PR #32/#33 — worktree `LX-izuna-multi-division` head `b5625a3` = PR #33; backend fail-closed (mapping ambigu/duplikat → null); tidak ada hardcoded ID forum lama; tidak ada auto-thread di backend; `config/izuna.php` wajib menerima `IZUNA_PUBLIC_KEY` (Ed25519 64-hex — endpoint interaction mengembalikan 503 tanpa itu); `IZUNA_MEMBER_ROLE_ID` hanya legacy compatibility, tidak dipakai runtime.
- Administrator removal (closeout 9 Des 2026): Administrator **sudah OFF** (bit 8 tidak ada di role `1579929784870371348`). Namun role masih memegang permission lain — **belum 1152**. Detail dan daftar toggle di bagian [Closeout verification](#closeout-verification-9-desember-2026). Writes tetap dikunci flag `writes-disabled.flag`; script menolak `apply` selama flag ada.
- Credential protection: bot token & URL webhook DPAPI-encrypted, tidak pernah masuk konteks/log/Git; audit log reason "LX SCRIM CENTER setup by Hermes (owner-approved)".

### AGENT REPORT
- Lead: Hermes (hermes-core, custom provider) — satu-satunya penulis Discord.
- Sub-Agents: 2 paralel, read-only, tanpa kredensial (independent-reviewer → SA1 PASS; max-architect → SA2 COMPATIBLE).
- Konflik: tidak ada. Blocker: tidak ada. Backend PR #33 tidak disentuh (kepatuhan §mission).
- Dry-run GET-only dilakukan sebelum apply; tidak ada duplikat channel (nama `scrim-*` & `🤖・izuna` belum ada).

### FINAL STATUS
**PARTIALLY COMPLETE — PENDING ROLE PERMISSION CLEANUP (bukan Administrator lagi).**

## Closeout verification (9 Desember 2026)

GET-only via `closeout-verify.ps1` + `lx-discord-config.ps1 -Action verify`. Tanpa write, tanpa print kredensial.

| # | Check | Hasil |
|---|---|---|
| 1 | Identitas bot & guild (`GET /users/@me`, `/guilds/{id}`) | **PASS** — `iRzell Hermes LX` (`1577942346597793913`), bot flag true, guild `LUXURY ELITE` |
| 2 | ADMINISTRATOR (bit 8) OFF | **PASS** — tidak ada di role maupun effective permissions |
| 3 | MANAGE_ROLES / MANAGE_CHANNELS / MANAGE_WEBHOOKS OFF | **FAIL** — ketiganya masih ON di role bot (lihat di bawah) |
| 4 | Target permission 1152 (VIEW_CHANNEL + VIEW_AUDIT_LOG) | **FAIL** — role = `17645604777104`, bukan `1152` |
| 5 | Overwrite konfigurasi LX SCRIM CENTER utuh | **PASS** — `verify` ALL CHECKS PASS: 20/20 overwrite, tipe, parent, topic, 3 webhook bound |
| 6 | 3 webhook credential DPAPI | **PASS** — decrypt OK, shape valid, live-cek via `GET /webhooks/{id}/{token}`: detonation → `1579943013080109197`, warfare → `1579943019225030666`, operation → `1579943030960693308` (semua cocok) |
| 7 | `writes-disabled.flag` dipertahankan | **PASS** — ada di `~/.lx-secrets/`, `apply` terkunci |
| 8 | Deploy/aktivasi endpoint | **TIDAK DILAKUKAN** — `IZUNA_ENABLED=false`, `DISCORD_CALENDAR_ENABLED=false` |

### Sisa permission role yang harus owner matikan (Server Settings → Roles → iRzell Hermes LX MANAGER)

Role permission sekarang: `17645604777104`. Target: **1152**.

Matikan (OFF) 10 permission ini:
`Manage Channels`, `Send Messages`, `Manage Messages`, `Read Message History`, `Manage Roles`, `Manage Webhooks`, `Manage Expressions` (Manage Guild Expressions), `Manage Threads`, `Create Public Threads`, `Create Expressions` (Create Guild Expressions).

Biarkan ON hanya: `View Channels` + `View Audit Log`.

Catatan teknis:
- Effective guild permissions bot = `@everyone | role` = `2239696431607505`. Server ini memberi `@everyone` `2222085186637377` (tanpa bit manage berbahaya), jadi **effective tidak akan pernah persis 1152 secara numerik**; target 1152 dievaluasi di level role, dan syarat keamanan yang sesungguhnya adalah `role & (ADMINISTRATOR|MANAGE_ROLES|MANAGE_CHANNELS|MANAGE_WEBHOOKS|MANAGE_GUILD|MANAGE_MESSAGES|MANAGE_EVENTS) == 0`.
- Setelah role dipangkas ke 1152, bot kemungkinan kehilangan akses baca channel privat → snapshot `verify` ALL CHECKS PASS pada closeout ini (saat bot masih bisa membaca) menjadi rekaman otoritatif; setelah itu cukup cek webhook-by-token (tidak butuh permission) + flag.
- Selama MANAGE_WEBHOOKS/MANAGE_CHANNELS masih ON, bot secara teknis masih bisa menulis ke Discord di luar skrip ini — flag hanya mengunci skrip. Pangkas role sesegera mungkin.

## Prosedur transfer credential webhook ke Laravel (saat production release disetujui)

Laravel host berjalan di Linux; DPAPI hanya Windows. Jangan pernah memindahkan URL webhook lewat chat, ticket, screenshot, atau Git.

**Opsi A — manual dari Discord (paling aman, direkomendasikan untuk production):**
1. Owner buka Discord → Server Settings → Integrations → Webhooks.
2. Pilih webhook `iZuna | Detonation / Warfare / Operation`, klik **Copy Webhook URL**.
3. Tempel langsung ke `.env` production (SSH ke host, `php artisan down` opsional), isi key `DISCORD_SCRIM_*_WEBHOOK_URL`.
4. `php artisan config:clear`, lalu jalankan satu test publish dari environment staging terlebih dahulu. URL tidak pernah melewati clipboard perangkat lain.

**Opsi B — script helper dari DPAPI store (untuk dev lokal Windows):**
`C:\Users\ASUS\.lx-secrets\push-webhook-env.ps1 -EnvPath <path .env tujuan>`
- Mendekripsi `scrim-webhooks.dpapi` di memori, menulis/memperbarui 3 key `DISCORD_SCRIM_*_WEBHOOK_URL` di file `.env` tujuan.
- URL tidak pernah dicetak ke layar/log; output hanya nama key yang ditulis.
- Hanya untuk `.env` LOKAL; untuk production gunakan Opsi A.
- Pastikan `.env` ada di `.gitignore` (sudah default Laravel).

Nilai `IZUNA_PUBLIC_KEY` (bukan rahasia — kunci publik Ed25519) diambil owner dari Discord Developer Portal → aplikasi iZuna → General Information → Public Key, lalu dimasukkan ke `.env` host.

## Environment untuk tim Laravel (ID terverifikasi, tanpa secret)

```dotenv
IZUNA_ENABLED=false
IZUNA_APPLICATION_ID=1579849506810232952
IZUNA_GUILD_ID=1370346992018133082
IZUNA_CHANNEL_ID=1579943007308873878
IZUNA_ALLOWED_ROLE_IDS=1370396812267094036,1374246948185313280,1379031974773129380
# key tambahan yang dibaca config/izuna.php (PR #33) — minta nilainya ke owner (dari portal Discord iZuna):
IZUNA_PUBLIC_KEY=
IZUNA_MEMBER_ROLE_ID=
DISCORD_CALENDAR_ENABLED=false
DISCORD_SCRIM_DETONATION_CHANNEL_ID=1579943013080109197
DISCORD_SCRIM_DETONATION_WEBHOOK_URL=   # DPAPI: .lx-secrets\scrim-webhooks.dpapi (detonation)
DISCORD_SCRIM_WARFARE_CHANNEL_ID=1579943019225030666
DISCORD_SCRIM_WARFARE_WEBHOOK_URL=      # DPAPI: .lx-secrets\scrim-webhooks.dpapi (warfare)
DISCORD_SCRIM_OPERATION_CHANNEL_ID=1579943030960693308
DISCORD_SCRIM_OPERATION_WEBHOOK_URL=    # DPAPI: .lx-secrets\scrim-webhooks.dpapi (operation)
```

`IZUNA_ALLOWED_ROLE_IDS` = 3 human roles (FAMS, Administrator, Compe) — sesuai mission, iZuna & Hermes role IDs tidak dimasukkan. Nilai webhook URL tidak pernah ditulis di dokumen/Git; owner ambil dari DPAPI store saat konfigurasi host. Jangan aktifkan di production sebelum semua release gate lolos.

## File terkait (lokal, non-Git)
- `D:\hermes-project\lx-discord-config\apply-spec.json` — spec write final (sumber kebenaran overwrite).
- `D:\hermes-project\lx-discord-config\applied-state-sanitized.json` — snapshot pasca-apply.
- `D:\hermes-project\lx-discord-config\izuna-handoff.env` — env sanitized di atas.
- `C:\Users\ASUS\.lx-secrets\lx-discord-config.ps1` — REST client (actions: dryrun/verify tetap bisa dipakai; apply terkunci flag).
- `C:\Users\ASUS\.lx-secrets\scrim-webhooks.dpapi` — 3 URL webhook (DPAPI).
- `C:\Users\ASUS\.lx-secrets\discord-bot-token.dpapi` — token bot (DPAPI).
