# FarmTech: Sistem Pengelolaan Data Operasional Peternakan Ayam Ras Petelur

FarmTech dikembangkan sebagai aplikasi web untuk **Fase 4 Proyek Mata Kuliah Basis Data** semester 3 di IPB University. Aplikasi ini menghubungkan pencatatan populasi ternak, pakan, produksi telur, dan keuangan untuk satu peternakan dengan satu atau lebih kandang. Pengguna dapat menelusuri transaksi serta melihat stok dan laporan sesuai hak akses masing-masing.

**Paralel 4, Kelompok 5**

- Anas Nasuha (M0403251114)
- Barlian Athallah Dyu (M0403251024)
- Andi Alya Foura Putri Abram (M0403251071)

## Tahapan proyek

| Fase | Keluaran | Rujukan |
| --- | --- | --- |
| Fase 1 · Konseptual | Kebutuhan peternakan, ruang lingkup dan hak akses pengguna, serta ERD berisi entity, relationship, dan cardinality. | [Laporan Fase 1](https://docs.google.com/document/d/1wYRzwN87MdEdHnRNoxG33T9LAPGOHmYpdd942SCpPBo/edit?tab=t.0) |
| Fase 2 · Logis | Relational model dari ERD, penetapan primary key dan foreign key, serta database normalization. | [Laporan Fase 2](https://docs.google.com/document/d/1wYRzwN87MdEdHnRNoxG33T9LAPGOHmYpdd942SCpPBo/edit?tab=t.5sl38vw9fncb) |
| Fase 3 · Fisik dan implementasi | Implementasi table, data type, dan constraint di PostgreSQL, disertai sample data dan pengujian query SQL. | [Laporan Fase 3](https://docs.google.com/document/d/1wYRzwN87MdEdHnRNoxG33T9LAPGOHmYpdd942SCpPBo/edit?tab=t.xcltbbgaw6wt) |
| Fase 4 · Aplikasi web | Implementasi dashboard, form operasional, laporan, dan pengelolaan pengguna pada aplikasi PHP yang terhubung ke PostgreSQL. | [Application architecture](docs/ARCHITECTURE.md) dan [database mapping](docs/DATABASE_MAPPING.md) |

Repository ini berisi aplikasi Fase 4. Database `farm_tech_tugas` yang disebut dalam laporan Fase 3 memiliki struktur identitas yang berbeda. Panduan ini menggunakan `basdat_fase4` dan dump yang sesuai dengan schema Fase 4. [Database audit](docs/DATABASE_AUDIT.md)

## Teknologi

FarmTech memakai PHP native 8.4, Composer PSR-4, dan PostgreSQL melalui PDO. UI memakai Bootstrap 5.3, Chart.js, Lucide, dan Poppins. Aplikasi menggunakan Bahasa Indonesia, zona waktu Asia/Jakarta, dan rupiah.

## Requirements

- PHP 8.4 dengan `PDO`, `pdo_pgsql`, `mbstring`, `openssl`, serta `session`.
- Composer 2 dan PostgreSQL. Untuk instalasi baru, gunakan PostgreSQL 18 agar sesuai dengan environment yang dipakai untuk restore dan testing proyek.
- `createdb`, `psql`, dan `pg_restore` untuk menyiapkan database dari dump. Gunakan versi PostgreSQL client yang mendukung versi `pg_dump` yang digunakan untuk membuat dump.
- Browser modern. Setelah instalasi, aset UI tersedia untuk demo tanpa internet.

## Menjalankan aplikasi secara lokal

### 1. Siapkan repository dan konfigurasi

Jika repository belum tersedia di komputer, jalankan `git clone` terlebih dahulu.

```sh
git clone https://github.com/anasnasuhaaa/basdat-p4-kel5.git
cd basdat-p4-kel5
```

Dari root repository, instal dependency dan siapkan file konfigurasi.

```sh
composer install
test -f .env || cp .env.example .env
```

Isi `DB_USERNAME` dan `DB_PASSWORD` langsung di `.env`. Nilai default `DB_HOST`, `DB_PORT`, dan `DB_DATABASE` adalah `127.0.0.1`, `5432`, dan `basdat_fase4`. Sesuaikan jika PostgreSQL Anda memakai konfigurasi lain. Simpan `.env` di luar Git.

### 2. Siapkan database Fase 4

**Database yang sudah berisi data.** Jika profil masih memakai tabel peran terpisah, buat cadangan lengkap di luar Git. Jalankan migrasi sebagai pemilik skema sebelum memulai aplikasi versi ini. Sesuaikan koneksi di bawah dengan database lokal. `psql` tidak membaca `.env` aplikasi.

```sh
psql -X -1 -v ON_ERROR_STOP=1 -h 127.0.0.1 -p 5432 -U postgres -d basdat_fase4 \
  -f database/scripts/05_pengguna_peran.sql
```

Migrasi menyalin peran berdasarkan UUID dan memberlakukan `pengguna.peran` dengan `NOT NULL` serta `CHECK` untuk `Administrator`, `Pemilik`, atau `ABK`. Jika data peran tidak konsisten, seluruh transaksi dibatalkan. Lihat [audit dan prosedur migrasi](docs/DATABASE_AUDIT.md). Setelah migrasi, lanjutkan ke langkah 3.

**Instalasi baru.** Siapkan **dump PostgreSQL Fase 4 berformat `.dump`** yang berisi schema `public` beserta datanya, termasuk profil akun demo. Dump disimpan terpisah dari repository.

Jalankan contoh berikut dengan akun administrasi PostgreSQL yang dapat membuat database, role, dan objek schema. Sesuaikan host, port, username, dan lokasi dump. Nama database tujuan restore harus sama dengan `DB_DATABASE` di `.env`.

```sh
createdb --host=127.0.0.1 --port=5432 --username=postgres basdat_fase4
composer db:restore -- /lokasi/arsip-farmtech.dump basdat_fase4
```

Jalankan `createdb` jika database belum ada. Script restore hanya menerima database kosong. Migrasi peran otomatis berjalan dalam transaksi restore, baik untuk arsip `public` lama maupun arsip yang sudah memakai `pengguna.peran`.

Setelah restore, jalankan `composer demo:passwords` sekali dengan `APP_ENV=local` untuk menyiapkan password ketiga akun demo. Kredensial disimpan di `storage/private/DEMO_ACCOUNTS.txt`. Untuk database yang sudah siap, gunakan akun yang sudah tersedia.

### 3. Periksa koneksi dan buka aplikasi

```sh
composer db:check
composer dev
```

Buka halaman login, lalu masuk dengan akun yang tersedia. Untuk mengaktifkan tombol login cepat per role, set `APP_DEMO_LOGIN=true` di `.env` dengan `APP_ENV=local`. [Halaman login](http://localhost:8000/login)

Perintah yang setara dengan `composer dev` adalah `php -S localhost:8000 -t public public/router.php`. PHP built-in web server ditujukan untuk pengembangan dan demo. Untuk deployment lain, atur document root ke `public/`, arahkan request aplikasi ke `public/index.php`, dan gunakan HTTPS dengan `APP_ENV=production` serta `APP_DEBUG=false`.

Akses web memakai `SET LOCAL ROLE` ke `farmtech_login` saat memeriksa password dan `authenticated` untuk transaksi aplikasi. Untuk menjalankan aplikasi dengan login PostgreSQL khusus, beri login itu hak `SET ROLE` ke kedua role tersebut, kemudian atur di `.env`. Gunakan login administrasi untuk restore. [Database audit](docs/DATABASE_AUDIT.md)

### Akun demo

| Peran | Email login |
| --- | --- |
| Administrator | `admin@farmtech.test` |
| Pemilik | `pemilik@farmtech.test` |
| ABK | `abk@farmtech.test` |

Gunakan kata sandi dari berkas privat hasil `composer demo:passwords` untuk instalasi lokal masing-masing.

## Modul dan akses

| Modul | Administrator | Pemilik | ABK |
| --- | --- | --- | --- |
| Dashboard | Operasional dan keuangan | Operasional dan keuangan | Operasional |
| Populasi, pakan, dan telur | Lihat, catat, kelola master, dan koreksi sesuai fungsi | Lihat | Lihat dan catat operasi yang diizinkan |
| Keuangan dan laporan keuangan | Lihat dan kelola | Lihat | — |
| Catat Pemasukan | — | — | Catat Pemasukan Lainnya |
| Laporan operasional, profil, dan tema | Ya | Ya | Ya |
| Kelola status dan role pengguna | Ya | — | — |

Dashboard mengenali kategori **Ayam Petelur**. Schema belum mencatat sejarah perpindahan kandang per tanggal, berat telur retak, atau konsumsi pakan aktual. FCR Estimasi memakai pakan keluar dan berat telur utuh.

## Tampilan Website

### Dashboard

![Dashboard Administrator dengan ringkasan populasi, panen telur, stok pakan, dan stok telur](docs/screenshots/dashboard.png)

### Contoh CRUD kandang

Contoh berikut diambil dari tab **Kandang** di modul **Populasi Ternak** dengan akun Administrator.

#### Tambah kandang (Create)

![Form tambah kandang dengan nama dan keterangan Kandang B](docs/screenshots/create-kandang.png)

#### Lihat daftar kandang (Read)

![Daftar kandang yang menampilkan Kandang A dan Kandang B](docs/screenshots/read-kandang.png)

#### Ubah kandang (Update)

![Form untuk mengubah nama dan keterangan Kandang B](docs/screenshots/update-kandang.png)

#### Hapus kandang (Delete)

![Dialog konfirmasi penghapusan data kandang](docs/screenshots/delete-kandang.png)

## Testing dan dokumentasi

```sh
composer lint
composer test
composer db:check
```

- [Panduan deployment Render, Neon, dan Cloudflare](docs/DEPLOYMENT.md)
- [Panduan demo](docs/DEMO_GUIDE.md)
- [Application architecture](docs/ARCHITECTURE.md) dan [database mapping](docs/DATABASE_MAPPING.md)
- [Testing dengan database PostgreSQL terisolasi dan Chromium](docs/TESTING.md)
- [Struktur proyek](docs/PROJECT_STRUCTURE.md)

## Troubleshooting

- Jika koneksi gagal, periksa host, port, nama database, dan kredensial PostgreSQL di `.env`.
- Jika koneksi berhasil dan table kosong, periksa database tujuan. Jalankan restore hanya pada database kosong yang ditujukan untuk Farmtech.
- Jika login gagal, periksa kredensial pada file lokal dan status akun melalui Administrator.
- Jika grafik kosong, pilih **Pencatatan terakhir (7 hari)** atau gunakan **Rentang kustom** untuk memilih tanggal yang mencakup transaksi.
- Jika port 8000 sudah dipakai, jalankan PHP dengan port lokal lain dan sesuaikan `APP_URL`.
