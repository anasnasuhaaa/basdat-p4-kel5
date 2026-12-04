# Tahap 03 — Dashboard, keuangan, laporan, dan pengaturan

- Dashboard membaca data harian PostgreSQL dan menampilkan populasi, panen petelur, stok, aktivitas, HDP, HHP harian demo, serta FCR Estimasi. Tampilan memakai grafik Chart.js dan tabel harian.
- Filter dashboard menyediakan 7 hari, 30 hari, pencatatan terakhir, dan rentang kustom sampai 90 hari. Jika pencatatan operasional terakhir lebih lama dari 30 hari, dashboard membuka periode tujuh hari yang berakhir pada catatan tersebut.
- Buku keuangan berisi transaksi manual dan otomatis, filter tipe, tanggal dan pencarian, serta kelola kategori untuk Administrator. Pemasukan ABK tetap memakai halaman tersendiri.
- Laporan operasional dan keuangan memakai agregasi PostgreSQL, rentang tanggal hingga 3.660 hari, tabel rincian, dan gaya cetak.
- Pengaturan menampilkan profil dengan tema tersimpan di browser. Administrator dapat mengubah nama, peran, dan status akun yang sudah ada.

## Berkas dan objek basis data

Controller, service, dan repository dashboard, laporan, keuangan, dan pengguna ditambahkan di `app/`. Template dan komponen terkait berada di `resources/views/`; Chart.js lokal berada di `public/assets/vendor/chart/`. `ProductionMetrics` mengikuti definisi Farmtech. Penjumlahan uang berlangsung pada PostgreSQL sebagai `numeric`. Grafik arus kas dengan nilai sangat besar memakai tabel harian untuk mempertahankan presisi angka.

Modul memakai `v_buku_keuangan`, dua view stok, dan tabel operasional yang ada. Pencatatan memakai `create_manual_finance` dan `create_abk_income`, peran dan status memakai `update_pengguna`. Skema produksi tidak perlu diubah pada tahap ini.

## Validasi yang dijalankan

- `php tests/Unit/metrics.php` lulus 13 pemeriksaan, termasuk HDP 90%, HHP 81%, FCR 2, denominator nol, kandang campuran, mutasi bertanggal, populasi negatif, dan rentang yang tidak valid.
- PHP lint, pemeriksaan sintaks JavaScript, dan pemeriksaan diff berhasil.
- Chromium memuat grafik pada ketiga peran serta memverifikasi laporan satu hari dan akses langsung ke keuangan, laporan, catat pemasukan, pengaturan, dan pengguna.
- Chromium terisolasi mencatat pemasukan ABK, membuktikan visibilitasnya untuk Administrator, menyimpan transaksi manual, memfilter kategori sesuai tipe, menonaktifkan akun, menguji penolakan login, lalu mengaktifkan kembali akun uji.
- ABK tidak menerima query atau data ledger pada dashboard atau Catat Pemasukan. RLS memeriksa data finansial secara terpisah dari middleware PHP.

## Handoff

Tahap 04 menguji ulang alur inti, memeriksa lima lebar layar dalam kedua tema, dan menyelesaikan dokumentasi untuk demonstrasi. Batasan data produksi tercatat di audit basis data.
