# Tahap 01 — Fondasi, basis data, autentikasi, dan layout

- Memeriksa proyek Farmtech dan Kandang Pagi, versi PHP, ekstensi, Composer, dan PostgreSQL.
- Menyiapkan autoload PSR-4, konfigurasi lingkungan, PDO, front controller, router, middleware, sesi, dan template.
- Mencatat pemulihan arsip yang disetujui dan menambahkan autentikasi lokal dengan UUID serta peran lama.
- Membuat login, logout, navigasi desktop dan mobile, breadcrumb, notifikasi, serta tema terang, gelap, dan sistem. Bootstrap, Poppins, dan ikon Lucide tersedia sebagai aset lokal.

## Berkas dan objek terkait

`app/Core/`, `app/Middleware/`, `app/Controllers/AuthController.php`, `app/Services/`, `app/Repositories/UserRepository.php`, `bootstrap/`, `config/`, `routes/web.php`, `public/`, `resources/views/`, `database/scripts/`, dan skrip Composer. Audit mencatat `auth.users`, `auth.uid()`, `public.pengguna`, subtipe peran, view populasi, serta kebijakan RLS. Detail ada di [audit basis data](../DATABASE_AUDIT.md).

## Validasi yang dijalankan

- `composer validate --strict`, `composer lint`, dan `composer db:check` berhasil.
- Pemulihan arsip lulus pada PostgreSQL terisolasi dan kemudian pada `basdat_fase4`. Pengujian RLS terisolasi memeriksa peran efektif, batas baca ABK, hak penulisan, dan pembersihan identitas setelah rollback.
- Chromium menguji login Administrator, Pemilik, dan ABK, termasuk regenerasi ID, keberlanjutan sesi setelah reload, tema gelap yang tersimpan, logout, dan pengalihan setelah logout.
- Permintaan HTTP tanpa sesi ke dashboard menghasilkan pengalihan ke login, POST login tanpa token menerima 403, dan URL `/.env` menerima 404.
- Kredensial di luar area publik dan Git. Server hanya menjalankan operasi web melalui role terbatas di dalam transaksi.

## Handoff

Tahap 02 menambahkan modul populasi, pakan, dan telur. Tahap 03 mengganti tampilan sambutan dengan dashboard berbasis data dan menambahkan keuangan, laporan, serta pengaturan.
