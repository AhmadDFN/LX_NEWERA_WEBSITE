# Fonnte Division Targets — Design

## Intent
Admin dapat memperbarui daftar grup WhatsApp dari Fonnte secara eksplisit, lalu memilih grup berbeda untuk Warfare, Detonation, dan Operation. Pengiriman agenda scrim memilih target berdasarkan divisi; konfigurasi kosong menghentikan pengiriman.

## Goals
- Tombol refresh memanggil Fonnte `fetch-group`, kemudian `get-whatsapp-group`.
- Simpan snapshot grup yang tervalidasi agar dropdown tetap tersedia tanpa panggilan API saat halaman dibuka.
- Simpan target yang dapat diedit untuk setiap divisi.
- Publisher mengirim hanya ke target divisi acara; tetap hanya setelah publish eksplisit.
- Token tetap terenkripsi dan tidak pernah dikirim ke props, log, atau pesan error.

## Non-goals
- Tidak mengirim pesan WhatsApp untuk menguji konfigurasi.
- Tidak mengubah jadwal Discord/kalender atau mengaktifkan pengiriman otomatis.
- Tidak menghapus konfigurasi target lama; target global lama tidak otomatis dipakai untuk divisi mana pun.

## Approaches
1. Ambil grup setiap kali halaman dibuka: sederhana, tetapi membuat rendering pengaturan bergantung pada Fonnte dan tidak menyediakan refresh yang disengaja.
2. Tombol refresh manual dengan snapshot tersimpan, kemudian pemetaan per divisi: sedikit lebih banyak state, tetapi tahan gangguan API dan perubahan daftar tidak terjadi tanpa tindakan admin. **Dipilih pengguna.**
3. Isi ID grup secara manual: tidak memenuhi kebutuhan dropdown dari daftar resmi Fonnte.

## Design decisions
- Gunakan `FonnteConfig` yang sudah ada; simpan snapshot JSON grup dan waktu refresh pada key konfigurasi, tanpa migrasi baru. Hanya `id` dan `name` tervalidasi yang disimpan.
- Tambahkan endpoint admin POST khusus refresh. Ia melakukan urutan Fonnte `fetch-group` lalu `get-whatsapp-group`, menerapkan timeout tanpa redirect, memvalidasi respons, dan menyimpan snapshot atomik. Tidak ada API call saat GET pengaturan.
- Simpan tiga key target independen: `target_warfare`, `target_detonation`, `target_operation`. Nilai harus cocok dengan ID pada snapshot grup. Jangan mewarisi nilai `target` global lama.
- `FonnteAgendaPublisher` memilih target melalui slug divisi pada event. Tanpa target valid untuk divisinya, publish ditolak sebelum request `/send`.
- Refresh daftar tidak mengubah pemetaan tersimpan. Target yang hilang dari snapshot tampil sebagai tidak tersedia dan perlu dipilih ulang; publisher menolak target yang tidak berada dalam snapshot aktif.
- Tindakan refresh dan simpan pemetaan tercatat melalui audit yang tidak menyertakan token.

## Constraints
- Laravel 13 / PHP 8.3, Inertia, Svelte 5 runes; tanpa dependency baru.
- Fonnte token tetap terenkripsi di DB dan hanya dipakai sebagai header Authorization.
- Dilarang mengirim pesan nyata sebagai bagian tes atau verifikasi.
- Pertahankan proteksi route superadmin dan gate publish eksplisit yang ada.

## Remaining implementation calls
- Gunakan timeout koneksi 5 detik dan total 12 detik, sama seperti publisher yang sudah ada.
- Batasi snapshot ke bentuk respons grup yang berisi `status: true` serta pasangan `id`/`name` string valid; kegagalan mempertahankan snapshot lama.
- Tambahkan test untuk urutan refresh, kegagalan API, validasi/simpan pemetaan, pemilihan target divisi dan tidak ada pengiriman bila tak terpetakan.
