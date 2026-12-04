# Tahap 02 — Operasional peternakan

- Menambahkan pengelolaan master kandang, kategori ternak, jenis pakan, dan kategori telur untuk Administrator.
- Menambahkan pencatatan populasi awal, detail kohort, riwayat mutasi, dan pemindahan kandang.
- Menambahkan stok pakan, penerimaan, campuran beberapa bahan, dan pengeluaran.
- Menambahkan panen, sortir beberapa kategori, stok telur, dan distribusi beberapa kategori.
- Menambahkan ringkasan tiap modul, pencarian, filter tanggal dan pilihan terkait, paginasi, modal, rincian transaksi, konfirmasi, dan pesan validasi.

## Berkas dan objek basis data

`config/sections.php` mendefinisikan tab dan field. Controller meneruskan kebutuhan operasi ke `SectionService` atau `PopulationService`; repository membatasi SQL ke nama yang berasal dari kode. Komponen daftar dan formulir dipakai ulang dari `resources/views/components/`. Semua mutasi aplikasi melewati sesi, peran, token CSRF, dan token formulir yang dikonsumsi setelah transaksi berhasil.

Tabel master memakai prepared statement dan RLS. Operasi memanggil fungsi `create_population`, `add_population_mutation`, `move_population`, `create_feed_receipt`, `create_feed_mix`, `create_feed_issue`, `create_harvest`, `sort_harvest`, `create_egg_distribution`, serta `cancel_operation`. Stok dan populasi aktif dibaca dari view yang dipulihkan. Tahap ini tidak memerlukan perubahan SQL ke skema produksi.

## Validasi yang dijalankan

- `composer lint` memeriksa 60 file PHP. `composer db:check`, `node --check public/assets/js/app.js`, dan `git diff --check` berhasil.
- HTTP memeriksa 13 halaman operasional dan detail populasi untuk ketiga peran. Pengujian juga memeriksa penolakan POST master tanpa CSRF yang valid dan penolakan POST master untuk Pemilik serta ABK.
- `php tests/Integration/operations.php --isolated` lulus 28 pemeriksaan pada PostgreSQL terisolasi. Cakupan mencakup mutasi, pemindahan, stok negatif, rincian campuran dan sortir, pembatalan, dan transaksi keuangan otomatis. Perubahan pengujian di-rollback.
- Chromium 375 px menuntaskan navigasi offcanvas, penyimpanan panen oleh ABK, penolakan pengiriman ulang formulir, dan penyimpanan sortir dua baris pada server terisolasi. Lebar halaman sesuai viewport dan tidak ada kesalahan JavaScript.
- Proses pemulihan aplikasi mengutamakan variabel proses di atas `.env`. Pengujian isolasi lebih dulu memastikan bahwa PHP dan HTTP memakai database uji yang sama.

## Handoff

Tahap 03 melengkapi dashboard, ledger dan kategori keuangan, Catat Pemasukan, laporan, serta akun dan preferensi. Mutasi dan pindah kandang menggunakan fungsi terpisah sebagaimana pada aplikasi acuan, sehingga histori kandang per tanggal belum tersedia.
