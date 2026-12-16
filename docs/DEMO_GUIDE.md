# Panduan demo Farmtech

## Persiapan

1. Jalankan `composer install`, `composer db:check`, lalu `composer dev`.
2. Buka [halaman login](http://localhost:8000/login).
3. Pilih **Administrator**, **Pemilik**, atau **ABK** di bagian **Masuk cepat untuk demo**. Bagian ini menggunakan `APP_ENV=local`, `APP_DEMO_LOGIN=true`, dan akun yang tersedia di `storage/private/DEMO_ACCOUNTS.txt`. Untuk memperlihatkan beberapa peran sekaligus, buka sesi browser terpisah.
4. Gunakan basis data demonstrasi terpisah untuk langkah yang mencatat atau membatalkan transaksi.

## Urutan presentasi

| Tampilan | Yang ditunjukkan |
| --- | --- |
| Dashboard | Pilih **Pencatatan terakhir (7 hari)**. Tampilkan populasi aktif, stok, grafik panen, dan tabel harian. |
| Populasi Ternak | Buka detail kohort untuk melihat kandang, kategori, jumlah awal, jumlah aktif, serta riwayat. Di database demo, catat mutasi pemindahan, lalu ganti kandang sebagai Administrator. |
| Pakan | Buka stok, penerimaan, dan campuran. Masukkan dua bahan di database demo, lalu periksa stok hasil dan berkurangnya bahan. |
| Produksi Telur | Tunjukkan panen dan sortir. Pada database demo, jumlahkan detail sortir agar sesuai panen, kemudian catat distribusi berdasarkan stok. |
| Keuangan | Tunjukkan sumber otomatis dari pembelian pakan dan penjualan telur di buku keuangan. Buat transaksi manual yang kategorinya sesuai tipe pada database demo. |
| Laporan | Pilih rentang yang sama pada laporan operasional dan keuangan. Buka pratinjau dengan **Cetak laporan**. |
| Pengaturan | Ganti tema. Buka daftar pengguna dari akun Administrator. |

Masuk sebagai **Pemilik** untuk menunjukkan akses baca operasional dan finansial. Masuk sebagai **ABK** untuk menunjukkan pencatatan operasional dan Catat Pemasukan. Setelah Catat Pemasukan disimpan pada database demo, Administrator dapat melihat masukannya ke buku keuangan.

## Penjelasan untuk dosen

- Ikuti satu permintaan dari browser ke PHP, router, middleware, service, PDO, lalu fungsi PostgreSQL. Gunakan diagram [arsitektur](ARCHITECTURE.md) sebagai panduan.
- Jelaskan hubungan parent-detail, misalnya antara panen dan sortir. Foreign key menghubungkan detail sortir ke panen, sedangkan composite primary key membedakan setiap detail milik panen yang sama.
- Gunakan view stok untuk menunjukkan kapan persediaan bertambah atau berkurang. Tunjukkan tipe PostgreSQL `numeric` pada nominal rupiah.
- Tunjukkan hubungan UUID profil dengan `auth.users`, batasan nilai `pengguna.peran`, dan cara `public."current_role"()` membatasi baris melalui row-level security (RLS). Gunakan transaksi keuangan untuk menjelaskan trigger. [Pemetaan database](DATABASE_MAPPING.md)
- Jelaskan HDP sebagai telur per petelur hidup, HHP harian demo sebagai telur per jumlah awal kohort, dan FCR Estimasi sebagai kg pakan keluar per kg telur utuh.
