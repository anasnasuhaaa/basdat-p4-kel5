# FarmTech — Proyek Basis Data Fase 4

FarmTech adalah **keluaran Fase 4** Proyek Mata Kuliah Basis Data Semester 3 IPB University, 2026. Aplikasi web ini menerapkan hasil perancangan basis data untuk mengelola operasional satu peternakan ayam ras petelur dengan satu atau lebih kandang. Pencatatan populasi, pakan, telur, dan keuangan terhubung agar pengguna dapat menelusuri transaksi serta melihat stok dan laporan sesuai hak aksesnya.

**Paralel 4, Kelompok 5**

- Anas Nasuha
- Barlian Athallah Dyu
- Andi Alya Foura Putri Abram

## Tahapan proyek

| Fase | Keluaran | Rujukan |
| --- | --- | --- |
| Fase 1 · Konseptual | Kebutuhan peternakan, ruang lingkup dan hak akses pengguna, serta ERD berisi entitas, relasi, dan kardinalitas. | [Laporan Fase 1](https://docs.google.com/document/d/1wYRzwN87MdEdHnRNoxG33T9LAPGOHmYpdd942SCpPBo/edit?tab=t.0) |
| Fase 2 · Logis | Model relasional dari ERD, penetapan kunci primer dan kunci asing, serta normalisasi data. | [Laporan Fase 2](https://docs.google.com/document/d/1wYRzwN87MdEdHnRNoxG33T9LAPGOHmYpdd942SCpPBo/edit?tab=t.5sl38vw9fncb) |
| Fase 3 · Fisik dan implementasi | Implementasi tabel, tipe data, dan aturan integritas di PostgreSQL, disertai data contoh dan pengujian kueri. | [Laporan Fase 3](https://docs.google.com/document/d/1wYRzwN87MdEdHnRNoxG33T9LAPGOHmYpdd942SCpPBo/edit?tab=t.xcltbbgaw6wt) |
| Fase 4 · Aplikasi web | Implementasi dashboard, formulir operasional, laporan, dan pengelolaan pengguna pada aplikasi PHP yang terhubung ke PostgreSQL. | [Arsitektur aplikasi](docs/ARCHITECTURE.md) dan [pemetaan basis data](docs/DATABASE_MAPPING.md) |

Repositori ini berisi aplikasi Fase 4. Basis data `farm_tech_tugas` yang disebut dalam laporan Fase 3 memiliki struktur identitas yang berbeda. Panduan ini menggunakan `basdat_fase4` dan arsip yang sesuai dengan skema Fase 4. [Audit basis data](docs/DATABASE_AUDIT.md)

## Teknologi

FarmTech memakai PHP native 8.4, Composer PSR-4, dan PostgreSQL melalui PDO. Antarmuka memakai Bootstrap 5.3, Chart.js, Lucide, dan Poppins. Aplikasi menggunakan Bahasa Indonesia, zona waktu Asia/Jakarta, dan rupiah.

## Persyaratan

- PHP 8.4 dengan `PDO`, `pdo_pgsql`, `mbstring`, `openssl`, serta `session`.
- Composer 2 dan PostgreSQL. Untuk instalasi baru, gunakan PostgreSQL 18 agar sesuai dengan lingkungan pemulihan dan pengujian proyek.
- `createdb`, `psql`, dan `pg_restore` untuk menyiapkan basis data dari arsip. Gunakan versi klien yang mendukung versi `pg_dump` pembuat arsip.
- Browser modern. Setelah instalasi, aset UI tersedia untuk demo tanpa internet.

## Menjalankan aplikasi secara lokal

### 1. Siapkan repositori dan konfigurasi

Jika repositori belum tersedia di komputer, klon terlebih dahulu.

```sh
git clone https://github.com/anasnasuhaaa/basdat-p4-kel5.git
cd basdat-p4-kel5
```

Dari direktori repositori, pasang dependensi dan siapkan berkas konfigurasi.

```sh
composer install
test -f .env || cp .env.example .env
```

Isi `DB_USERNAME` dan `DB_PASSWORD` langsung di `.env`. Nilai bawaan `DB_HOST`, `DB_PORT`, dan `DB_DATABASE` adalah `127.0.0.1`, `5432`, dan `basdat_fase4`. Sesuaikan jika PostgreSQL Anda memakai konfigurasi lain. Simpan `.env` di luar Git.

### 2. Siapkan basis data Fase 4

Jika `basdat_fase4` sudah berisi skema dan data FarmTech Fase 4, langsung lanjut ke langkah 3. Untuk instalasi baru, siapkan **arsip PostgreSQL Fase 4 berformat `.dump`** yang berisi skema dan data `public`, termasuk profil akun demo. Arsip disimpan terpisah dari repositori.

Jalankan contoh berikut dengan akun administrasi PostgreSQL yang dapat membuat basis data, role, dan objek skema. Sesuaikan host, port, nama pengguna, dan lokasi arsip. Nama tujuan pemulihan harus sama dengan `DB_DATABASE` di `.env`.

```sh
createdb --host=127.0.0.1 --port=5432 --username=postgres basdat_fase4
composer db:restore -- /lokasi/arsip-farmtech.dump basdat_fase4
```

Jalankan `createdb` jika basis data belum ada. Skrip pemulihan hanya menerima basis data kosong dan mempertahankan UUID serta peran dari arsip.

Untuk arsip yang baru dipulihkan, jalankan `composer demo:passwords` sekali dengan `APP_ENV=local` untuk menginisialisasi kata sandi ketiga akun demo. Kredensial disimpan di `storage/private/DEMO_ACCOUNTS.txt`. Untuk basis data yang sudah siap, gunakan akun yang sudah tersedia.

### 3. Periksa koneksi dan buka aplikasi

```sh
composer db:check
composer dev
```

Buka halaman login, lalu masuk dengan akun yang tersedia. Untuk mengaktifkan tombol masuk cepat per peran, set `APP_DEMO_LOGIN=true` di `.env` pada lingkungan `APP_ENV=local`. [Halaman login](http://localhost:8000/login)

Perintah yang setara dengan `composer dev` adalah `php -S localhost:8000 -t public public/router.php`. Server bawaan PHP ditujukan untuk pengembangan dan demo. Untuk deployment lain, arahkan document root ke `public/`, teruskan rute aplikasi ke `public/index.php`, dan gunakan HTTPS dengan `APP_ENV=production` serta `APP_DEBUG=false`.

Akses web memakai `SET LOCAL ROLE` ke `farmtech_login` saat memeriksa kata sandi dan `authenticated` untuk transaksi aplikasi. Untuk menjalankan aplikasi dengan login PostgreSQL khusus, beri login itu hak `SET ROLE` ke kedua role tersebut, kemudian atur di `.env`. Gunakan login administrasi untuk pemulihan. Lihat [audit basis data](docs/DATABASE_AUDIT.md).

## Modul dan akses

| Modul | Administrator | Pemilik | ABK |
| --- | --- | --- | --- |
| Dashboard | Operasional dan keuangan | Operasional dan keuangan | Operasional |
| Populasi, pakan, dan telur | Lihat, catat, kelola master, dan koreksi sesuai fungsi | Lihat | Lihat dan catat operasi yang diizinkan |
| Keuangan dan laporan keuangan | Lihat dan kelola | Lihat | — |
| Catat Pemasukan | — | — | Catat Pemasukan Lainnya |
| Laporan operasional, profil, dan tema | Ya | Ya | Ya |
| Kelola status dan peran pengguna | Ya | — | — |

Dashboard mengenali kategori **Ayam Petelur**. Skema belum mencatat sejarah perpindahan kandang per tanggal, berat telur retak, atau konsumsi pakan aktual. FCR Estimasi memakai pakan keluar dan berat telur utuh.

## Tangkapan layar aplikasi

### Dashboard

![Dashboard Administrator dengan ringkasan populasi, panen telur, stok pakan, dan stok telur](docs/screenshots/dashboard.png)

### Contoh CRUD kandang

Contoh berikut diambil dari tab **Kandang** di modul **Populasi Ternak** dengan akun Administrator.

#### Tambah kandang (Create)

![Formulir tambah kandang dengan nama dan keterangan Kandang B](docs/screenshots/create-kandang.png)

#### Lihat daftar kandang (Read)

![Daftar kandang yang menampilkan Kandang A dan Kandang B](docs/screenshots/read-kandang.png)

#### Ubah kandang (Update)

![Formulir untuk mengubah nama dan keterangan Kandang B](docs/screenshots/update-kandang.png)

#### Hapus kandang (Delete)

![Dialog konfirmasi penghapusan data kandang](docs/screenshots/delete-kandang.png)

## Pengujian dan panduan

```sh
composer lint
composer test
composer db:check
```

- [Panduan demo](docs/DEMO_GUIDE.md)
- [Arsitektur](docs/ARCHITECTURE.md) dan [pemetaan basis data](docs/DATABASE_MAPPING.md)
- [Pengujian PostgreSQL terisolasi dan Chromium](docs/TESTING.md)
- [Struktur direktori](PROJECT_STRUCTURE.md)

## Pemecahan masalah

- Jika koneksi gagal, periksa host, port, nama database, dan kredensial PostgreSQL di `.env`.
- Jika koneksi berhasil dan tabel kosong, periksa database tujuan. Jalankan pemulihan hanya pada database kosong yang ditujukan untuk Farmtech.
- Jika login gagal, periksa kredensial pada berkas lokal dan status akun melalui Administrator.
- Jika grafik kosong, pilih **Pencatatan terakhir (7 hari)** atau rentang kustom yang mencakup transaksi.
- Jika port 8000 sudah dipakai, jalankan PHP dengan port lokal lain dan sesuaikan `APP_URL`.
