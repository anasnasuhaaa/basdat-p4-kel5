# Audit basis data PostgreSQL

## Kondisi awal dan sumber pemulihan

PostgreSQL 18.6 di `127.0.0.1:5432` menerima koneksi ke `basdat_fase4`. Pemeriksaan katalog awal menemukan skema sistem PostgreSQL saja. Database `farm_tech_tugas` adalah versi Fase 3 dengan ID integer dan struktur autentikasi berbeda. Sumber pemulihan Fase 4 adalah arsip Supabase lokal yang ada di luar repositori. Arsip berasal dari PostgreSQL 17.11 dan menyertakan skema serta data `public`.

Pemulihan disetujui oleh pengguna. `scripts/db-restore.php` memulihkan arsip dalam satu transaksi. Skrip memeriksa ketiadaan objek aplikasi, memulihkan data dan relasi, serta berhenti ketika PostgreSQL melaporkan kesalahan. Pengujian pertama menggunakan instans PostgreSQL terisolasi.

## Struktur yang terverifikasi

| Objek | Jumlah | Keterangan |
| --- | ---: | --- |
| Tabel aplikasi | 19 | Semua tabel `public` mengaktifkan RLS |
| View aplikasi | 4 | `v_populasi_aktif`, `v_stok_pakan`, `v_stok_telur`, `v_buku_keuangan` |
| Fungsi aplikasi | 23 | Fungsi operasional, pembantu stok, pemeriksaan role, dan trigger |
| Kebijakan RLS | 24 | Role PostgreSQL `authenticated` |
| Primary key dan foreign key | 19 dan 28 | Entitas memakai UUID, sedangkan tabel detail memakai composite primary key |
| Unique constraint dan check constraint | 8 dan 31 | Keunikan master data, jenis transaksi, jumlah dan nilai yang valid |
| Index | 27 | Primary key dan unique constraint membuat unique index |
| Trigger aplikasi | 4 | Tiga trigger subtipe keuangan dan satu penjaga tipe kategori |
| Sequence aplikasi | 0 | UUID memakai `gen_random_uuid()`, nomor detail dibedakan per parent record |

Satu baris `pengguna` menyimpan profil, status dan peran untuk satu UUID. Operasional mencakup kandang, kategori ternak, populasi, mutasi, master pakan, penerimaan, campuran, pengeluaran, panen, kategori telur, sortir, serta distribusi. `transaksi_keuangan` memiliki subtipe `pemasukan` atau `pengeluaran`. Kedua subtipe menghubungkan transaksi otomatis ke sumber operasional.

Bacaan awal mencatat 3 profil, 2 kandang, 1 populasi, 1 penerimaan pakan, 7 panen, 7 distribusi, dan 9 transaksi keuangan. Data operasional ini berasal dari arsip.

## Migrasi peran pengguna

Untuk instalasi Fase 4 lama, cadangkan skema `auth` dan `public` beserta datanya. Gunakan pemilik skema dan koneksi ke database tujuan melalui `PGHOST`, `PGPORT`, `PGUSER` dan `PGDATABASE`. Hentikan penulisan aplikasi selama migrasi.

```sh
psql -X -1 -v ON_ERROR_STOP=1 -f database/scripts/05_pengguna_peran.sql
```

Opsi `-1` membungkus seluruh skrip dalam satu transaksi. `ON_ERROR_STOP` menghentikan eksekusi jika ada kesalahan. Saat memulihkan arsip, `db:restore` menjalankan [skrip 05](../database/scripts/05_pengguna_peran.sql) dalam transaksi restore setelah bagian `post-data` dan sebelum pemberian izin.

1. PostgreSQL mengunci tabel pengguna dan tiga tabel lama. Setiap UUID harus memiliki tepat satu profil dan satu peran. Profil tanpa peran, peran ganda, atau UUID tanpa profil membatalkan migrasi.
2. Migrasi melepaskan trigger pemeriksa pada `pengguna`, lalu menyalin semua peran berdasarkan UUID, termasuk untuk akun nonaktif. Kolom `peran text NOT NULL` memiliki `CHECK (peran IN ('Administrator', 'Pemilik', 'ABK'))` tanpa nilai bawaan.
3. Setelah constraint berlaku, migrasi menghapus `administrator`, `pemilik`, `abk` beserta trigger dan kebijakan masing-masing, lalu menghapus `check_user_subclass()`. Dependensi tak terduga menghentikan transaksi karena penghapusan tidak memakai `CASCADE`.
4. `public."current_role"()` mengembalikan peran profil aktif berdasarkan `auth.uid()`. Kebijakan RLS dan `require_role` tetap memakai fungsi ini. `update_pengguna` hanya mengizinkan Administrator mengubah nama, status dan peran. Administrator tidak bisa mencabut aksesnya sendiri.

Untuk arsip yang sudah dimigrasikan, skrip memeriksa keberadaan constraint dan melewati penyalinan peran. Jika migrasi gagal, tinjau data sumber dan penyebab kesalahan sebelum mengulang perintah.

## Kompatibilitas autentikasi dan hak akses

Arsip memiliki foreign key `pengguna.id_pengguna → auth.users.id` dan fungsi yang memanggil `auth.uid()`. Arsip menyertakan 3 profil publik dan kebijakan RLS, dengan skema `auth`, hash Supabase, serta ACL Supabase di luar cakupannya. Arsip semula menyertakan `v_populasi_aktif` dengan semantik pemilik. Migrasi acuan menggunakan `security_invoker`.

- [01_prepare_restore.sql](../database/scripts/01_prepare_restore.sql) menyiapkan `auth.users`, `auth.uid()`, dan dua role PostgreSQL tanpa login serta tanpa hak bypass RLS.
- [02_restore_auth_identities.sql](../database/scripts/02_restore_auth_identities.sql) menyalin email dan UUID dari profil yang dipulihkan sebelum PostgreSQL memvalidasi foreign key.
- [03_restore_permissions.sql](../database/scripts/03_restore_permissions.sql) membatasi hak sesuai migrasi asli, memulihkan akses `authenticated` pada operasi yang diizinkan, dan mengatur `v_populasi_aktif` sebagai `security_invoker`.
- `composer demo:passwords` menginisialisasi tepat tiga profil demonstrasi lokal. PHP menyimpan password hash pada skema `auth`. Kredensial awal disimpan di direktori privat yang diabaikan Git. `bootstrap_current_demo_user` mengisi peran saat membuat profil demo dan mempertahankan perubahan peran pada profil lama. Role web tidak memiliki izin menjalankannya.

Koneksi awal yang dikonfigurasi pengguna memakai role pemilik PostgreSQL. Setiap pembacaan kredensial beralih dengan `SET LOCAL ROLE farmtech_login` dan dibatasi ke `auth.users`. Query aplikasi memakai `SET LOCAL ROLE authenticated` di transaksi. Identitas memakai `set_config('request.jwt.claim.sub', :id, true)` dengan parameter UUID dari sesi PHP dan dibersihkan saat transaksi selesai.

PostgreSQL terisolasi mengonfirmasi pengguna ABK memperoleh baris populasi, nol baris buku keuangan, dan tidak memiliki hak baca hash atau penulisan langsung pada panen. Rollback menghapus identitas serta mengembalikan role koneksi. PHP memakai `password_verify()`; status dan peran diperiksa lewat `public."current_role"()` pada tiap permintaan terautentikasi.

Untuk deployment dengan login PostgreSQL khusus aplikasi, role koneksi wajib diberi hak `SET ROLE` ke `authenticated` dan `farmtech_login`; hak pemilik skema tetap digunakan untuk administrasi dan pemulihan.

## Keterbatasan data

Kategori Ayam Petelur dikenali berdasarkan nama yang sudah digunakan data acuan. Skema tidak memiliki histori kandang kohort per tanggal, berat telur retak, atau pakan termakan aktual. Laporan harus mempertahankan batas interpretasi yang sama dengan audit metrik Farmtech.

## Verifikasi akhir

Pada salinan PostgreSQL terisolasi, [uji migrasi](TESTING.md) membandingkan peran per UUID dan sidik SHA-256 seluruh baris untuk 19 tabel aplikasi serta `auth.users`, dengan mengecualikan kolom baru dari perbandingan baris. Semua data lama cocok, termasuk hash kata sandi, waktu pencatatan dan UUID pencatat. Pemeriksaan terpisah mengonfirmasi 24 kebijakan RLS pada tabel yang dipertahankan tetap sama. Uji integrasi juga lulus setelah pemulihan arsip `public` sebelum dan sesudah migrasi.
