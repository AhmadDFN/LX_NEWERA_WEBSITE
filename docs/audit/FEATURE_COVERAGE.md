# Selisih desain dan kandidat

Acuan: docs/design/lx-nexus-preview.html. ID merujuk [bukti temuan](FINDINGS_REGISTER.md) dan [keputusan](DECISION_REGISTER.md). Tidak menyatakan fungsi live.

|Bagian|Implementasi / selisih|Target|AUD|
|---|---|---|---|
|01 Lobby :595-649|Quick actions sesuai role, detail JSON|Pertahankan role, drawer Logs dan readiness per tim|009,024|
|02 Calendar :655-681|Editor agenda berbeda dari modal scrim|Pertahankan editor; satu waktu efektif|010,025|
|03 Scrim|RSVP terbatas Open Room|Deadline dinamis dan kesiapan skema|026,031|
|04 Battle :757-768|Format tanpa map, Operation hilang|Map + Format dan statistik per mode|012,027–030|
|05 Media :778-803|Detail privat|Galeri terfilter dan persetujuan per item|011,032|
|06 Roster|Kuota tetap dan dua route|Konfigurasi divisi dan canonical roster|001–003,013|
|07 People :877-889|Preview belum memuat slot|Halaman tetap terpisah, preview dampak|014–015|
|08 Public :905-917|URL eksternal, kontrol terpisah|Landing dan navigasi terpadu|016–017,021|
|09 Governance :926-941|Tautan Logs|Ringkasan lima aktivitas, aturan dan histori|003,018,019|

REF-05-scrim-builder.md:28,34-37 menyebut read-only; pertahankan override beralasan. README.md:61 bukan bukti rilis. docs/LX_PROJECT_STATE.md:11-13 adalah catatan historis, bukan inventaris migrasi kandidat.
