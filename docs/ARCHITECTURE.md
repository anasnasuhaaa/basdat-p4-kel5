# Arsitektur aplikasi

Farmtech menggunakan MVC ringan. `public/index.php` menjadi front controller. `bootstrap/app.php` memuat konfigurasi, menyiapkan dependensi, dan mendaftarkan route dari `routes/web.php`. PSR-4 memetakan namespace `Farmtech` ke direktori `app/`.

```mermaid
flowchart LR
    A[Browser] --> B[Front controller]
    B --> C[Router]
    C --> D[Middleware]
    D --> E[Controller]
    E --> F[Service]
    F --> G[Repository]
    G --> H[(PostgreSQL)]
    E --> I[Template PHP]
    I --> A
```

## Alur permintaan

1. Router mencocokkan HTTP method dan parameter URL. `GET` membuka halaman, sedangkan `POST` menjalankan tindakan.
2. Middleware memeriksa sesi, role akun, dan token CSRF sesuai route.
3. Controller mengumpulkan input dan memanggil service. Response dapat berupa halaman, kesalahan validasi, atau redirect setelah penyimpanan.
4. Service menjalankan aturan operasi melalui `DatabaseContext`. Repository memakai prepared statement dan memanggil fungsi PostgreSQL.
5. Template merender HTML dengan escape untuk nilai pengguna. Bootstrap dan JavaScript mengelola interaksi seperti modal, sidebar, dan tema.

Pada alur sortir, service memeriksa format input dan meneruskan daftar kategori serta jumlah sebagai parameter JSON. `sort_harvest` membandingkan total detail dengan jumlah panen dan menyimpan detail secara atomik.

## Sesi dan otorisasi

PHP memverifikasi kata sandi dengan `password_verify()`. ID sesi diganti saat login dan logout. Cookie memakai HttpOnly, SameSite=Lax, dan Secure saat HTTPS. Sesi kedaluwarsa setelah batas tidak aktif dalam `SESSION_LIFETIME`. Sesi menyimpan UUID pengguna. Pada setiap permintaan terautentikasi, `public."current_role"()` membaca `pengguna.peran` untuk UUID tersebut jika statusnya `AKTIF`. Jika profil tidak aktif, `AuthService` menghapus sesi. Daftar pengguna memakai `peran AS role` agar format data untuk tampilan tetap sama.

`DatabaseContext` memakai `SET LOCAL ROLE farmtech_login` untuk pembacaan hash. Akses aplikasi memakai `SET LOCAL ROLE authenticated` dan UUID sesi melalui `set_config` berparameter. `COMMIT` atau `ROLLBACK` mengembalikan role koneksi dan menghapus konteks pengguna.

Token CSRF mengikat request `POST` ke sesi. Token formulir dikonsumsi setelah transaksi berhasil untuk mencegah pengiriman ulang. PostgreSQL memeriksa operasi melalui fungsi database, hak akses, row-level security (RLS), dan constraint.

## Presisi tampilan

Dashboard menghitung populasi historis dari kohort dan mutasi yang sudah berlaku pada tanggal terkait. Stok terkini dibaca dari view. Keuangan menjumlahkan `numeric` di PostgreSQL dan menampilkan string desimal dengan format rupiah.
