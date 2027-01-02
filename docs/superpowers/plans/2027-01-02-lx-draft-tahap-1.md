# LX Draft tahap 1

Spesifikasi: [desain LX Draft](../specs/2027-01-02-lx-draft-design.md). Owner memilih konsep Film operasi pada 2 Januari 2027. Tahap ini masih 2D dan tidak menambah dependency.

- [x] `resources/js/lib/draft.ts`: aturan pengacakan murni tanpa DOM, diuji di `tests/Frontend/draft.test.mjs` (`node --test tests/Frontend/draft.test.mjs`).
- [x] `resources/js/lib/draftSession.svelte.ts`: keadaan halaman dan penyimpanan di browser (`lx-draft-v1`).
- [x] `resources/js/components/draft/*` dan `resources/js/pages/Draft.svelte`: langkah Pemain, Arena, Hasil.
- [x] Rute `GET /draft`, menu desktop, menu HP, dan footer.
- [x] `tests/Feature/PublicPagesTest.php` dan `tests/Browser/public_pages_qa.py`.

Tahap 2 mengganti tampilan putaran di `ArenaStep.svelte`. `nextPick()` tetap menentukan hasil sebelum animasi, jadi aturan pengacakan tidak ikut berubah. Three.js ditambahkan saat itu dan dimuat hanya di langkah Arena.
