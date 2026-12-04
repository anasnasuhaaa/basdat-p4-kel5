# Struktur proyek

| Lokasi | Isi |
| --- | --- |
| `public/index.php` | Titik masuk HTTP dan header keamanan |
| `public/router.php` | Router server PHP bawaan dan akses aset statis |
| `public/assets/` | CSS, JavaScript, Bootstrap, Chart.js, Poppins, dan ikon Lucide |
| `bootstrap/` | Autoload, konfigurasi, perakitan dependensi, dan fungsi tampilan |
| `routes/web.php` | Rute GET dan POST beserta syarat sesi, peran, dan CSRF |
| `config/` | Konfigurasi aplikasi, database, izin, tab, dan field |
| `app/Core/` | Router, request, response, validasi, view, sesi, dan konteks PostgreSQL |
| `app/Middleware/` | Pemeriksaan sesi, peran, dan token CSRF |
| `app/Controllers/` | Handler HTTP |
| `app/Services/` | Alur bisnis, validasi, dan transaksi |
| `app/Repositories/` | Prepared statement dan fungsi PostgreSQL |
| `resources/views/` | Layout, halaman, dan komponen PHP |
| `database/scripts/` | SQL pendamping pemulihan untuk identitas lokal dan izin |
| `scripts/` | Diagnostik, pemulihan, kata sandi demo, dan lint |
| `storage/private/` | Kredensial demo dan data pembatas login |
| `tests/` | Tes unit, integrasi PostgreSQL, dan uji browser |
| `docs/` | Audit, pemetaan, arsitektur, panduan demo, dan laporan tahap |
