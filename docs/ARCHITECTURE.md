# Arsitektur aplikasi

Farmtech menggunakan MVC ringan. `public/index.php` menerima permintaan. `bootstrap/app.php` memuat konfigurasi, merakit dependensi, dan mendaftarkan rute dari `routes/web.php`. PSR-4 memetakan namespace `Farmtech` ke direktori `app/`.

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

1. Router mencocokkan metode dan parameter URL. GET membuka halaman. POST menjalankan tindakan.
2. Middleware memeriksa sesi, peran, dan token CSRF sesuai rute.
3. Controller mengumpulkan input dan memanggil service. Respons dapat berupa halaman, kesalahan validasi, atau pengalihan setelah penyimpanan.
4. Service menjalankan aturan operasi melalui `DatabaseContext`. Repository memakai prepared statement dan memanggil fungsi PostgreSQL.
5. Template merender HTML dengan escape untuk nilai pengguna. Bootstrap dan JavaScript mengelola interaksi seperti modal, sidebar, dan tema.

Pada alur sortir, service memeriksa format input dan meneruskan daftar kategori serta jumlah sebagai parameter JSON. `sort_harvest` membandingkan total detail dengan jumlah panen dan menyimpan detail secara atomik.

## Sesi dan otorisasi

PHP memverifikasi kata sandi dengan `password_verify()`. ID sesi diganti saat login dan logout. Cookie memakai HttpOnly, SameSite=Lax, dan Secure saat HTTPS. Sesi kedaluwarsa setelah batas tidak aktif dalam `SESSION_LIFETIME`. Setiap permintaan terautentikasi membaca ulang status akun dan peran melalui `public."current_role"()`.

`DatabaseContext` memakai `SET LOCAL ROLE farmtech_login` untuk pembacaan hash. Akses aplikasi memakai `SET LOCAL ROLE authenticated` dan UUID sesi melalui `set_config` berparameter. `COMMIT` atau `ROLLBACK` mengembalikan role koneksi dan menghapus konteks pengguna.

Token CSRF mengikat POST ke sesi. Token formulir dikonsumsi setelah transaksi berhasil untuk mencegah pengiriman ulang. Fungsi database, hak akses, RLS, dan constraint tetap memeriksa operasi pada tingkat PostgreSQL.

## Presisi tampilan

Dashboard menghitung populasi historis dari kohort dan mutasi yang sudah berlaku pada tanggal terkait. Stok terkini dibaca dari view. Keuangan menjumlahkan `numeric` di PostgreSQL dan menampilkan string desimal dengan format rupiah.
