# Farmtech

Aplikasi manajemen peternakan untuk mata kuliah Sistem Basis Data. Farmtech memakai PHP native 8.4, PostgreSQL melalui PDO, Composer PSR-4, Bootstrap 5.3, Chart.js, Lucide, dan Poppins. Aplikasi memakai Bahasa Indonesia, zona waktu Asia/Jakarta, dan rupiah.

## Persyaratan

- PHP 8.4 dengan `PDO`, `pdo_pgsql`, `mbstring`, `openssl`, serta `session`.
- Composer 2 dan PostgreSQL 15 atau lebih baru. Pemulihan dan pengujian dilakukan dengan PostgreSQL 18.6.
- `psql` dan `pg_restore` untuk mengimpor arsip. Gunakan versi klien yang mendukung versi `pg_dump` pembuat arsip.
- Browser modern. Setelah instalasi, aset UI tersedia untuk demo tanpa internet.

## Menjalankan aplikasi

```sh
composer install
test -f .env || cp .env.example .env
```

Isi `DB_USERNAME` dan `DB_PASSWORD` langsung di `.env`. Nilai awal database adalah `127.0.0.1:5432/basdat_fase4`.

```sh
composer db:check
composer dev
```

Buka [halaman login](http://localhost:8000/login). Perintah yang setara adalah `php -S localhost:8000 -t public public/router.php`. Server bawaan PHP ditujukan untuk pengembangan dan demo. Untuk deployment lain, arahkan document root ke `public/`, teruskan rute aplikasi ke `public/index.php`, dan gunakan HTTPS dengan `APP_ENV=production` serta `APP_DEBUG=false`.

## Basis data dan akun

Jika database sudah berisi skema Farmtech, langsung periksa koneksi. Untuk menyiapkan database lokal dari arsip Supabase khusus skema `public` yang sama dengan sumber proyek, buat database **kosong** dan jalankan:

```sh
composer db:restore -- /lokasi/arsip-farmtech.dump basdat_fase4
composer demo:passwords
```

Pemulihan memakai login PostgreSQL yang dapat membuat role dan objek database. Skrip menolak target yang sudah berisi objek aplikasi. Identitas UUID dan peran akun dipertahankan. Inisialisasi kata sandi demo berlaku pada `APP_ENV=local`. Kredensial disimpan di `storage/private/DEMO_ACCOUNTS.txt`.

Di lingkungan demo lokal, `APP_DEMO_LOGIN=true` di `.env` menampilkan tombol masuk cepat untuk akun yang tersedia. PHP membaca berkas privat di server dan memverifikasi akun melalui alur login biasa.

Akses web memakai `SET LOCAL ROLE` ke `farmtech_login` saat memeriksa kata sandi dan `authenticated` untuk transaksi aplikasi. Untuk menjalankan aplikasi dengan login PostgreSQL khusus, beri login itu hak `SET ROLE` ke kedua role tersebut, kemudian atur di `.env`. Gunakan login administrasi untuk pemulihan. Lihat [audit basis data](docs/DATABASE_AUDIT.md).

## Modul dan akses

| Modul | Administrator | Pemilik | ABK |
| --- | --- | --- | --- |
| Dashboard | Operasional dan keuangan | Operasional dan keuangan | Operasional |
| Populasi, pakan, dan telur | Lihat, catat, kelola master, dan koreksi sesuai fungsi | Lihat | Lihat dan catat operasi yang diizinkan |
| Keuangan dan laporan keuangan | Lihat dan kelola | Lihat | |
| Catat Pemasukan | | | Catat Pemasukan Lainnya |
| Laporan operasional, profil, dan tema | Ya | Ya | Ya |
| Kelola status dan peran pengguna | Ya | | |

Dashboard mengenali kategori **Ayam Petelur**. Skema belum mencatat sejarah perpindahan kandang per tanggal, berat telur retak, atau konsumsi pakan aktual. FCR Estimasi memakai pakan keluar dan berat telur utuh.

## Pengujian dan panduan

```sh
composer lint
composer test
composer db:check
```

- [Panduan demo](docs/DEMO_GUIDE.md)
- [Arsitektur](docs/ARCHITECTURE.md) dan [pemetaan basis data](docs/DATABASE_MAPPING.md)
- [Pengujian PostgreSQL terisolasi dan Chromium](docs/TESTING.md)
- [Struktur direktori](PROJECT_STRUCTURE.md) dan [laporan tahap](docs/progress/PROJECT_STATE.md)

## Pemecahan masalah

- Jika koneksi gagal, periksa host, port, nama database, dan kredensial PostgreSQL di `.env`.
- Jika koneksi berhasil dan tabel kosong, periksa database tujuan. Jalankan pemulihan hanya pada database kosong yang ditujukan untuk Farmtech.
- Jika login gagal, periksa kredensial pada berkas lokal dan status akun melalui Administrator.
- Jika grafik kosong, pilih **Pencatatan terakhir (7 hari)** atau rentang kustom yang mencakup transaksi.
- Jika port 8000 sudah dipakai, jalankan PHP dengan port lokal lain dan sesuaikan `APP_URL`.
