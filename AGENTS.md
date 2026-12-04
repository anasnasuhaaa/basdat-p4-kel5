# Farmtech

- Gunakan PHP native 8.4, Composer PSR-4, serta PostgreSQL melalui PDO dan prepared statements.
- Jalankan `composer db:check`, `composer lint`, dan pengujian yang relevan sebelum commit.
- Gunakan `public/` sebagai document root. Simpan konfigurasi dan kredensial di luar direktori publik serta di luar Git.
- Jalankan transaksi aplikasi melalui `DatabaseContext` supaya role PostgreSQL dan identitas berlaku selama transaksi.
- Pertahankan UUID, RLS, data, dan aturan PostgreSQL. Uji penulisan di database terisolasi.
- Simpan temuan dalam `docs/progress/` dan buat commit lokal per tahap.
