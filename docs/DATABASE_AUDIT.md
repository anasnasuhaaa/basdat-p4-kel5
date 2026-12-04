# Audit basis data PostgreSQL

## Kondisi awal dan sumber pemulihan

PostgreSQL 18.6 di `127.0.0.1:5432` menerima koneksi ke `basdat_fase4`. Pemeriksaan katalog awal menemukan skema sistem PostgreSQL saja. Database `farm_tech_tugas` adalah versi Fase 3 dengan ID integer dan struktur autentikasi berbeda. Sumber pemulihan Fase 4 adalah arsip Supabase lokal yang ada di luar repositori. Arsip berasal dari PostgreSQL 17.11 dan menyertakan skema serta data `public`.

Pemulihan disetujui oleh pengguna. `scripts/db-restore.php` memulihkan arsip dalam satu transaksi. Skrip memeriksa ketiadaan objek aplikasi, memulihkan data dan relasi, serta berhenti ketika PostgreSQL melaporkan kesalahan. Pengujian pertama menggunakan instans PostgreSQL terisolasi.

## Struktur yang terverifikasi

| Objek | Jumlah | Keterangan |
| --- | ---: | --- |
| Tabel aplikasi | 22 | `public` |
| View aplikasi | 4 | `v_populasi_aktif`, `v_stok_pakan`, `v_stok_telur`, `v_buku_keuangan` |
| Fungsi aplikasi | 22 | Fungsi operasional, pembantu stok, pemeriksaan role, dan trigger |
| Kebijakan RLS | 27 | Role PostgreSQL `authenticated` |
| Primary key dan foreign key | 22 dan 31 | Entitas memakai UUID, sedangkan tabel detail memakai composite primary key |
| Unique constraint dan check constraint | 8 dan 30 | Keunikan master data, jenis transaksi, jumlah dan nilai yang valid |
| Index | 30 | Primary key dan unique constraint membuat unique index |
| Trigger aplikasi | 8 | Empat trigger tepat satu role, tiga trigger subtipe keuangan, satu penjaga tipe kategori |
| Sequence aplikasi | 0 | UUID memakai `gen_random_uuid()`, nomor detail dibedakan per parent record |

Profil dan subtipe pengguna adalah `pengguna`, `administrator`, `pemilik`, dan `abk`. Operasional mencakup kandang, kategori ternak, populasi, mutasi, master pakan, penerimaan, campuran, pengeluaran, panen, kategori telur, sortir, serta distribusi. `transaksi_keuangan` memiliki subtipe `pemasukan` atau `pengeluaran`; subtipe menghubungkan transaksi otomatis ke sumber operasional.

Bacaan awal mencatat 3 profil, 2 kandang, 1 populasi, 1 penerimaan pakan, 7 panen, 7 distribusi, dan 9 transaksi keuangan. Data operasional ini berasal dari arsip.

## Kompatibilitas autentikasi dan hak akses

Arsip memiliki foreign key `pengguna.id_pengguna → auth.users.id` dan fungsi yang memanggil `auth.uid()`. Arsip menyertakan 3 profil publik dan kebijakan RLS, dengan skema `auth`, hash Supabase, serta ACL Supabase di luar cakupannya. Arsip semula menyertakan `v_populasi_aktif` dengan semantik pemilik. Migrasi acuan menggunakan `security_invoker`.

- [01_prepare_restore.sql](../database/scripts/01_prepare_restore.sql) menyiapkan `auth.users`, `auth.uid()`, dan dua role PostgreSQL tanpa login serta tanpa hak bypass RLS.
- [02_restore_auth_identities.sql](../database/scripts/02_restore_auth_identities.sql) menyalin email dan UUID dari profil yang dipulihkan sebelum PostgreSQL memvalidasi foreign key.
- [03_restore_permissions.sql](../database/scripts/03_restore_permissions.sql) membatasi hak sesuai migrasi asli, memulihkan akses `authenticated` pada operasi yang diizinkan, dan mengatur `v_populasi_aktif` sebagai `security_invoker`.
- `composer demo:passwords` menginisialisasi tepat tiga profil demonstrasi lokal. PHP menyimpan password hash pada skema `auth`. Kredensial awal disimpan di direktori privat yang diabaikan Git. `bootstrap_current_demo_user` tetap tersimpan untuk kesetiaan arsip dan akses web ke fungsi itu dicabut.

Koneksi awal yang dikonfigurasi pengguna memakai role pemilik PostgreSQL. Setiap pembacaan kredensial beralih dengan `SET LOCAL ROLE farmtech_login` dan dibatasi ke `auth.users`. Query aplikasi memakai `SET LOCAL ROLE authenticated` di transaksi. Identitas memakai `set_config('request.jwt.claim.sub', :id, true)` dengan parameter UUID dari sesi PHP dan dibersihkan saat transaksi selesai.

PostgreSQL terisolasi mengonfirmasi pengguna ABK memperoleh baris populasi, nol baris buku keuangan, dan tidak memiliki hak baca hash atau penulisan langsung pada panen. Rollback menghapus identitas serta mengembalikan role koneksi. PHP memakai `password_verify()`; status dan peran diperiksa lewat `public."current_role"()` pada tiap permintaan terautentikasi.

Untuk deployment dengan login PostgreSQL khusus aplikasi, role koneksi wajib diberi hak `SET ROLE` ke `authenticated` dan `farmtech_login`; hak pemilik skema tetap digunakan untuk administrasi dan pemulihan.

## Keterbatasan data

Kategori Ayam Petelur dikenali berdasarkan nama yang sudah digunakan data acuan. Skema tidak memiliki histori kandang kohort per tanggal, berat telur retak, atau pakan termakan aktual. Laporan harus mempertahankan batas interpretasi yang sama dengan audit metrik Farmtech.

## Verifikasi akhir

Jumlah baris ke-22 tabel aplikasi dibandingkan dengan blok data pada arsip sumber. Seluruh jumlah cocok setelah pengembangan. Pemeriksaan akhir membaca 3 akun dengan hash lokal, 2 kandang, 1 kohort, 1 penerimaan pakan, 7 panen, 7 distribusi, serta 9 transaksi keuangan. Kedua view stok tidak menunjukkan nilai negatif. Pengujian penulisan dilaksanakan pada PostgreSQL terisolasi.
