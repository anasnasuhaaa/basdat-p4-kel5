# Tahap 02 — Audit Neon dan panduan deployment

## Verifikasi Neon

| Pemeriksaan | Hasil |
| --- | --- |
| TLS ke endpoint pooled dari `.env.neon` dan endpoint direct yang bersesuaian | OpenSSL menyelesaikan handshake TLS 1.3 dan memverifikasi rantai sertifikat serta hostname pada keduanya. |
| Login database `farmtech_app` | PDO menggunakan `sslmode=verify-full` untuk kedua jenis endpoint. Server melaporkan PostgreSQL 18, `session_user=farmtech_app`, dan database `basdat_fase4`. `psql` juga berhasil menjalankan query baca saja pada kedua endpoint. |
| Katalog `public` | 22 tabel, 4 view, 22 fungsi, 8 trigger aplikasi aktif, dan 27 kebijakan RLS. |
| Role PostgreSQL | `DatabaseContext` berhasil memakai `SET LOCAL ROLE farmtech_login` dan `SET LOCAL ROLE authenticated`. Identitas pengguna tidak terbawa ke transaksi login berikutnya. Runtime tidak langsung mewarisi akses hash atau `SELECT` transaksi keuangan. Ketiga role tidak memiliki `SUPERUSER` atau `BYPASSRLS`. |
| Autentikasi | Tiga akun dengan hash terkonfirmasi. `password_verify()` cocok untuk Administrator, Pemilik, dan ABK. Profil aktif serta UUID sesuai. Akses baca hash tersedia pada `farmtech_login` dan tertutup pada `authenticated`. |
| RLS dan keuangan | `row_security_active()` aktif untuk tabel `transaksi_keuangan`. Administrator dan Pemilik masing-masing memperoleh 9 baris dari tabel dan 9 dari `v_buku_keuangan`. ABK memperoleh 0 dari keduanya. Ketiga role memperoleh data populasi serta stok. |

Audit dijalankan dalam transaksi baca saja. Penolakan login pada percobaan awal terjadi karena pembacaan uji memakai PHP Dotenv untuk nilai tanpa kutip yang mengandung `#`. Dengan nilai runtime utuh, autentikasi PostgreSQL berhasil. Pengujian memakai kredensial yang ada dan tidak memerlukan perubahan grant, role, skema, atau data Neon. `.env` tetap dipakai untuk pengujian lokal tanpa perubahan isi.

Pada uji HTTP awal, worker Apache tidak dapat menjalankan pemeriksaan sertifikat klien opsional libpq karena `HOME` mengarah ke `/root`. Dockerfile sekarang menetapkan `HOME=/var/www/farmtech`, direktori yang dapat dibaca worker. Koneksi PostgreSQL tetap menggunakan CA sistem dan verifikasi hostname.

Blueprint menetapkan region Render `ohio` agar layanan berada di region yang sama dengan Neon (`us-east-2`). [Region Render](https://render.com/docs/regions)

## Validasi lokal dan Docker

- `composer db:check` berhasil untuk PostgreSQL lokal dan Neon direct dengan verifikasi TLS. `composer lint` lulus untuk 82 berkas PHP dan `composer test` lulus untuk 34 pemeriksaan.
- Suite integrasi lulus untuk 31 pemeriksaan, termasuk hak role, RLS, larangan membaca buku keuangan bagi ABK, dan operasi bisnis. Semua mutasi pengujian berlangsung di salinan PostgreSQL lokal `farmtech_verifikasi_render_20261205` dalam transaksi yang diakhiri dengan rollback.
- Image akhir berhasil dibangun dengan `docker build -t farmtech:render-local .`. Smoke test Docker lulus untuk startup pada port alternatif, health check, routing, aset statis, akses privat, cookie produksi, penonaktifan login demo, dan respons umum HTTP `500` saat koneksi database gagal.
- Chromium menjalankan suite aplikasi pada image Docker mode produksi yang terhubung ke salinan PostgreSQL lokal. Login dan sesi Administrator, Pemilik, serta ABK lulus, termasuk CSRF, rotasi ID sesi, logout, dan status akses langsung. Delapan halaman lulus uji tampilan pada 320, 375, 768, 1024, dan 1440 px, termasuk tema, Chart.js, navigasi, formulir, dan mode cetak.
- Konfigurasi dan 13 layer image akhir diperiksa untuk berkas lingkungan, dump, dan file akun demo. Kredensial koneksi tidak ditetapkan di konfigurasi image. Izin berkas `.env.neon` lokal dibatasi ke `0600`.

Browser juga menjalankan login, rotasi sesi, dan dashboard ketiga role pada image yang tersambung ke Neon direct. Dashboard menampilkan metrik populasi dan stok dari Neon. Ringkasan keuangan tampil untuk Administrator dan Pemilik serta tersembunyi untuk ABK. Dashboard Administrator lulus pemeriksaan lebar 320, 375, 768, 1024, dan 1440 px serta inisialisasi Chart.js. Untuk pengujian ini, mode transaksi default container diperiksa sebagai baca saja dan gangguan DNS bridge lokal diatasi dengan pemetaan hostname sementara. Verifikasi TLS tetap memakai hostname Neon.

Uji Neon lulus pada sembilan route untuk masing-masing role, termasuk pembatasan akses keuangan dan pengelolaan pengguna, penolakan logout tanpa CSRF, dan pengalihan ke login setelah logout. Uji browser Neon memakai timeout lebih panjang karena alur login hingga dashboard memakan 26–34 detik dari jaringan uji lokal. Waktu respons Render belum diukur.

Panduan berbahasa Indonesia tersedia di [DEPLOYMENT.md](../DEPLOYMENT.md). Panduan mencakup pengaturan Render, variabel runtime, koneksi Neon, Cloudflare, HTTPS, troubleshooting, dan rollback. Filesystem Render Free dapat menghapus sesi serta penghitung login saat restart, redeploy, atau spin-down.
