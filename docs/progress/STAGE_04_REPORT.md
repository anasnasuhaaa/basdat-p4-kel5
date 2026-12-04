# Tahap 04 — Integrasi, keamanan, UI, dan dokumentasi

- Meninjau alur login dan logout, kontrol peran, rute langsung, validasi, akses aset, cookie sesi, CSRF, dan konteks PostgreSQL.
- Menambahkan penanganan nilai biner atau UTF-8 yang tidak valid, kegagalan regenerasi sesi, favicon lokal, serta koreksi warna sidebar desktop dan status tombol sidebar.
- Menyediakan tes unit, integrasi PostgreSQL terisolasi, dan browser yang dapat dijalankan ulang.
- Menyelesaikan [README](../../README.md), [struktur proyek](../../PROJECT_STRUCTURE.md), [arsitektur](../ARCHITECTURE.md), [audit](../DATABASE_AUDIT.md), [pemetaan database](../DATABASE_MAPPING.md), [pengujian](../TESTING.md), dan [panduan demo](../DEMO_GUIDE.md).

## Validasi yang dijalankan

| Pemeriksaan | Hasil |
| --- | --- |
| `composer validate --strict`, `composer lint`, dan sintaks JavaScript | Lulus; 81 file PHP diperiksa |
| `composer test` | 34 pemeriksaan unit lulus |
| `composer test:integration -- --isolated` dengan konfigurasi uji | 31 pemeriksaan lulus; perubahan di-rollback |
| `composer audit --locked` | Composer tidak melaporkan advisory untuk dependensi terkunci |
| `composer db:check` dan `composer dev` | Koneksi terverifikasi dan halaman login memberi HTTP 200 |
| Chromium dan pemeriksaan visual | Login, sesi, tiga peran, akses langsung, penolakan CSRF, Chart.js, dialog, mode cetak, dan tema sistem terverifikasi. Delapan halaman diuji pada 320, 375, 768, 1024, dan 1440 px dalam tema terang dan gelap. |
| Rekonsiliasi data `basdat_fase4` dengan arsip | Jumlah baris ke-22 tabel sama; tidak ada stok negatif |
| Git | Diff diperiksa; arsip, berkas konfigurasi lokal, dan kredensial runtime di luar Git |

## Batasan

Kategori petelur dikenali berdasarkan nama **Ayam Petelur**. Riwayat lokasi per kohort, konsumsi pakan aktual, dan berat telur retak belum tersedia pada skema. Tema tersimpan per browser. Login PostgreSQL awal yang diberikan adalah akun administrasi; PDO menurunkan role untuk setiap transaksi aplikasi. Tahap ini menggunakan skema yang dipulihkan pada Tahap 01 tanpa perubahan DDL tambahan.

Empat tahap tersimpan sebagai commit lokal. Hash commit terakhir dapat dilihat dengan `git log -4 --oneline`.
