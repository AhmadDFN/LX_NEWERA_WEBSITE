# Master Implementation Plan — disetujui 26 Desember 2026

Izin eksekusi hanya IMP-00. Paket berikutnya memerlukan persetujuan. Gunakan [keputusan](DECISION_REGISTER.md) dan [temuan](FINDINGS_REGISTER.md).

|Paket|Prasyarat|Cakupan|Penerimaan dan regresi|
|---|---|---|---|
|IMP-00|—|Baseline dan dokumentasi|Verifikasi SHA-256 33 file, dua referensi desain, register dan tautan. Jangan ubah aplikasi.|
|IMP-01|00|Security dan privacy|Uji semua role, View As tanpa mutasi, logout/keluar, delapan field privat, 2FA, Discord tanpa pengiriman dan RSVP tanpa skema.|
|IMP-02|01|Governance|Superadmin saja; preview dampak, histori, rollback tervalidasi, lima aktivitas, release tanpa rahasia. Validasi pemilihan aset sebelum QA.|
|IMP-03|02|Roster dan XLSX|Dua tim per divisi, over capacity tanpa penghapusan, edit, upload, batch gagal atomik, template dinamis dan URL lama.|
|IMP-04|02|Calendar dan Scrim|Uji WIB, benturan, versi usang, override, deadline, interval pendek, respons Fonnte ambigu tanpa retry. Gunakan simulasi lokal.|
|IMP-05|04|Hasil dan performa|Finalisasi, revisi tanpa hitung ganda, draw, Operation, kosong, map dan riwayat >100 dengan filter sebelum paginasi.|
|IMP-06|05|Media Vault|Privat awal, persetujuan, pencabutan, attachment privat, filter VOD dan screenshot.|
|IMP-07|03,04,05,06|Workspace|Drawer log bukan navigasi JSON; bandingkan role, tema, keyboard, reduced motion, angka dan overflow.|
|IMP-08|01|Public dan Recruitment|Uji pendaftaran buka/tutup, URL, consent dan pemanggil Alliance sebelum simplifikasi.|
|IMP-09|07,08|QA dan kesiapan rilis|Lint, suite, type-check, build, regresi browser, manifest, migrasi, backup dan rencana pemulihan. Deployment perlu izin terpisah.|

Satu penulis per file. Lead mengintegrasikan route, skema dan kontrak bersama. Uji paket di lingkungan terisolasi tanpa data produksi dan tanpa pengiriman. Sebelum rilis: `composer run lint:check`, `php artisan test --compact`, `npm run types:check`, `npm run build`. Browser: 360×800, 390×844, 412×915, 768×1024, 1024×768, 1366×768, 1920×1080. Jangan rilis bila P1 belum selesai atau belum diterima eksplisit.

Pemulihan: hentikan paket jika regresi; pulihkan hanya perubahan paket dari baseline terverifikasi. Migrasi aditif dan kompatibel dengan versi lama; jangan rollback destruktif. Perubahan konfigurasi dipulihkan lewat riwayat setelah validasi dampak. Jangan membuka kembali akses yang sudah dibatasi. Dokumentasikan bukti smoke setelah izin produksi tersendiri.
