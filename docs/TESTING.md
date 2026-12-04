# Pengujian

## Perintah dasar

```sh
composer validate --strict
composer lint
composer test
composer db:check
```

Unit test mencakup router, status HTTP, redirect, validasi, output escaping, presisi desimal, CSRF, token formulir, regenerasi dan kedaluwarsa sesi, rate limit login, rumus produksi, serta rentang tanggal.

## Integrasi PostgreSQL terisolasi

Siapkan database uji kosong bernama `farmtech_verifikasi` atau berawalan nama tersebut. Contoh berikut mengasumsikan koneksi di `.env` sesuai dengan instans uji. Untuk instans yang berbeda, atur variabel proses `DB_HOST`, `DB_PORT`, `DB_USERNAME`, serta `DB_PASSWORD`.

```sh
createdb --host=127.0.0.1 --port=5432 --username=postgres farmtech_verifikasi
DB_DATABASE=farmtech_verifikasi composer db:restore -- /lokasi/arsip-farmtech.dump farmtech_verifikasi
DB_DATABASE=farmtech_verifikasi composer test:integration -- --isolated
```

Suite mensyaratkan nama database uji dan flag `--isolated`. Setiap perubahan pengujian diakhiri dengan rollback. Cakupan meliputi peran efektif, akses hash, penulisan master, pencarian parameter, populasi, campuran pakan, stok negatif, sortir, distribusi, keuangan otomatis, pemasukan ABK, dan pembatalan.

## Chromium

Tes browser opsional memakai Node.js dan Playwright di lingkungan pengujian. Jalankan server PHP dan siapkan akun demo lokal.

```sh
FARMTECH_E2E_URL=http://127.0.0.1:8000 node tests/Browser/smoke.cjs
```

`FARMTECH_PLAYWRIGHT` dapat menunjuk ke modul Playwright yang sudah tersedia. `FARMTECH_CHROME` dapat menunjuk ke executable Chrome, dan `FARMTECH_DEMO_FILE` ke berkas kata sandi lokal. Berkas itu menyimpan pasangan email dan kata sandi yang dipisahkan tab. `FARMTECH_SCREENSHOTS` dapat menunjuk ke direktori keluaran yang sudah dibuat.

Suite memeriksa login, sesi, logout, akses langsung, Chart.js, tema, mode cetak, navigasi, serta formulir pada 320, 375, 768, 1024, dan 1440 px. Suite menavigasi halaman tanpa menyimpan transaksi.

## Pemeriksaan manual

- Buka buku keuangan dari akun Pemilik dan coba catat transaksi. Lalu buka URL buku keuangan, laporan keuangan, dan pengguna dari akun ABK. Permintaan ABK harus menerima 403.
- Pilih rentang kosong dan rentang satu hari. Bandingkan ringkasan, jumlah baris, grafik, dan pratinjau cetak.
- Pada database terisolasi, uji input yang keliru. Tinjau bahwa pesan tampil di kolom yang terkait dan isian lain tetap terlihat.
- Uji pengeluaran pakan melebihi stok, sortir dengan jumlah berbeda dari panen, serta distribusi yang melebihi stok. PostgreSQL menolak transaksi tanpa menyimpan perubahan parsial.
