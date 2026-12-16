# Struktur proyek

| Lokasi | Isi |
| --- | --- |
| `public/index.php` | Front controller dan HTTP security header |
| `public/router.php` | Router server PHP bawaan dan akses aset statis |
| `public/assets/` | CSS, JavaScript, Bootstrap, Chart.js, Poppins, dan ikon Lucide |
| `bootstrap/` | Autoload, konfigurasi, perakitan dependensi, dan fungsi tampilan |
| `routes/web.php` | Route `GET` dan `POST` beserta syarat sesi, role akun, dan CSRF |
| `config/` | Konfigurasi aplikasi, database, izin, tab, dan field |
| `app/Core/` | Router, request, response, validasi, view, sesi, dan konteks PostgreSQL |
| `app/Middleware/` | Pemeriksaan sesi, peran, dan token CSRF |
| `app/Controllers/` | Handler HTTP |
| `app/Services/` | Alur bisnis, validasi, dan transaksi |
| `app/Repositories/` | Prepared statement dan fungsi PostgreSQL |
| `resources/views/` | Layout, halaman, dan komponen PHP |
| `database/scripts/` | SQL pemulihan identitas dan izin, fungsi edit pakan, serta migrasi peran pengguna |
| `scripts/` | Diagnostik, pemulihan, kata sandi demo, dan lint |
| `storage/private/` | Kredensial demo dan data pembatas login |
| `tests/` | Unit test, integration test PostgreSQL, dan browser test |
| `docs/` | Audit, pemetaan, arsitektur, pengujian, dan panduan demo |
