# Tahap 01 — Docker dan Render

## Implementasi

- Docker memakai Alpine 3.24, Apache, PHP 8.4, PDO PostgreSQL, `mbstring`, OpenSSL, sesi PHP, dan OPcache. Composer memasang dependensi dari lockfile di tahap build. Image akhir membawa kode dan dependensi runtime.
- Apache mendengar pada `0.0.0.0:${PORT}` dengan nilai awal `10000`. Document root berada di `public/`. Aset yang tersedia dilayani langsung, sedangkan URL aplikasi masuk melalui `index.php`.
- Blueprint Render mendefinisikan Web Service Docker Free dengan deploy manual dan health check `/healthz`. Endpoint ini menguji respons PHP tanpa membuka sesi atau koneksi database.
- `DB_SSLMODE` mengatur verifikasi TLS libpq. Image menyediakan CA sistem. Render menyuntikkan variabel proses dan pengembangan tetap membaca `.env` lokal.
- Cookie produksi selalu `Secure`, `HttpOnly`, dan `SameSite=Lax`. Terminasi HTTPS publik berada di Render. Aplikasi tidak memakai `X-Forwarded-Proto` dari permintaan untuk menentukan keamanan cookie.
- Mode produksi menonaktifkan debug serta route dan tombol login cepat. Apache mencatat error ke log container. Sesi dan pembatas login ditulis ke direktori privat milik user worker Apache dengan izin `0700`.
- Konteks Docker hanya memuat berkas build dan aplikasi. `.env.neon`, berkas lingkungan lain, akun demo, dump, dan penyimpanan lokal dikecualikan. Startup hanya menjalankan Apache.

## Validasi

- `composer db:check`, `composer lint`, dan `composer test` berhasil. Lint memeriksa 82 berkas PHP dan unit test melaporkan 34 pemeriksaan lulus.
- `composer test:integration -- --isolated` melaporkan 31 pemeriksaan lulus pada database PostgreSQL lokal `farmtech_verifikasi_render_20261205`. Database uji adalah salinan lokal `basdat_fase4` dan suite menutup transaksi uji dengan rollback.
- Smoke test Chromium lokal menggunakan database uji lulus untuk tiga peran, sesi, CSRF, logout, pembatasan route, dan tampilan di 320, 375, 768, 1024, serta 1440 px.
- YAML Blueprint berhasil diurai dan diperiksa untuk plan Free, runtime Docker, health check, deploy manual, serta placeholder variabel. Penerapan Blueprint di dashboard Render dilakukan manual.
- `docker build -t farmtech:render-local .` berhasil di Linux amd64. Image berukuran sekitar 49,4 MB dengan PHP 8.4.28 dan Apache 2.4.71. Build dengan `--network host` juga berhasil.
- Smoke test Docker lulus pada `PORT=18080`. GET dan HEAD `/healthz` memberi `200` tanpa cookie, POST memberi `405`, login tampil, dan dashboard anonim mengarahkan ke login. `/login/demo` serta URL berkas privat memberi `404`. Isi aset CSS, JS, dan SVG cocok dengan berkas sumber. Direktori sesi dan pembatas login memiliki izin `0700`.
- Saat koneksi database sengaja dibuat gagal, login memberi HTTP `500` dengan pesan umum. Kelas exception tersedia di log container dan respons tidak memuat detail PDO. Cookie produksi tetap `Secure` ketika permintaan menyertakan `X-Forwarded-Proto: http`.
