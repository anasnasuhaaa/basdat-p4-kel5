# Deployment Farmtech di Render, Neon, dan Cloudflare

Farmtech berjalan sebagai Web Service Docker pada Render Free. Apache menjalankan PHP 8.4 dari direktori publik `public/`. PostgreSQL berada di Neon dan sudah berisi skema, data, role, dan akun aplikasi. Startup container menjalankan Apache saja.

## 1. Siapkan koneksi Neon

1. Buka proyek dan branch Neon yang berisi database `basdat_fase4`.
2. Di **Connect**, pilih branch tersebut, database `basdat_fase4`, dan role `farmtech_app`. Gunakan opsi koneksi direct dengan mematikan **Connection pooling** agar pengaturan sesi PostgreSQL berlaku pada koneksi aplikasi. Salin hostname PostgreSQL untuk `DB_HOST` dan gunakan kata sandi yang berlaku untuk role itu sebagai `DB_PASSWORD`. Masukkan hostname saja, tanpa awalan `postgresql://`, port, atau parameter query. [Connection pooling Neon](https://neon.com/docs/connect/connection-pooling)
3. Gunakan port `5432` dan `DB_SSLMODE=verify-full`. Image menyertakan CA sistem untuk memeriksa sertifikat dan kecocokan hostname. Simpan nilai koneksi lokal di `.env.neon` dengan izin `0600`. Panduan ini menggunakan variabel runtime pada Render. [Koneksi Neon](https://neon.com/docs/connect/connect-from-any-app)

`farmtech_app` harus dapat beralih melalui `SET LOCAL ROLE` ke `farmtech_login` untuk autentikasi dan `authenticated` untuk sesi pengguna. Identitas UUID dan role aplikasi berlaku selama transaksi `DatabaseContext`. Pertahankan kebijakan RLS. Gunakan role administrasi Neon hanya untuk pekerjaan database yang memang disetujui.

Untuk database yang sudah ada, siapkan cadangan lengkap dan jadwalkan migrasi bersama pembaruan aplikasi. Gunakan pemilik skema melalui koneksi langsung. Atur `PGHOST`, `PGPORT`, `PGDATABASE`, dan `PGUSER` untuk target yang benar. Jalankan skrip 04 jika fungsi edit pakan belum tersedia. Skrip 05 memerlukan transaksi tunggal karena mengunci tabel pengguna, menyalin peran dan menghapus tabel lama. Pemulihan baru melalui `composer db:restore` sudah menyertakan keduanya.

```sh
psql -X -1 -v ON_ERROR_STOP=1 -f database/scripts/04_edit_feed_operations.sql
psql -X -1 -v ON_ERROR_STOP=1 -f database/scripts/05_pengguna_peran.sql
```

## 2. Buat Web Service di Render

1. Push sendiri commit deployment ke `main` pada repositori `anasnasuhaaa/basdat-p4-kel5`.
2. Dari **New → Blueprint**, pilih repositori tersebut, branch `main`, dan `render.yaml` di root. Isi `APP_URL`, `DB_HOST`, dan `DB_PASSWORD` ketika Render memintanya. Terapkan Blueprint agar Render membuat dan menjalankan layanan. Nilai variabel lainnya diambil dari YAML. [Render Blueprints](https://render.com/docs/infrastructure-as-code)
3. Jika membuat layanan lewat **New → Web Service**, gunakan pengaturan berikut dan masukkan semua variabel dari tabel. [Web Services](https://render.com/docs/web-services) · [Docker di Render](https://render.com/docs/docker)

| Pengaturan | Nilai |
| --- | --- |
| Source | GitHub → `anasnasuhaaa/basdat-p4-kel5` |
| Branch | `main` |
| Name | `farmtech` |
| Runtime / Language | `Docker` |
| Instance Type | `Free` |
| Region | `Ohio`, sejalan dengan region Neon `us-east-2` |
| Root Directory | Kosong, memakai root repository |
| Dockerfile Path | `./Dockerfile` |
| Docker Build Context Directory | `.` |
| Docker Command | Kosong, memakai `CMD` di Dockerfile |
| Pre-Deploy Command | Kosong |
| Health Check Path | `/healthz` |
| Auto-Deploy | `Off` |

4. Tunggu status **Live** pada tab **Events**. Buka `https://<subdomain-dari-render>.onrender.com/healthz` dan pastikan respons `200` dengan isi `ok`. Buka `/login`, lalu masuk menggunakan akun aplikasi yang tersedia dan pastikan dashboard tampil. Health check menguji Apache dan PHP. Login dan dashboard menguji jalur aplikasi ke PostgreSQL. [Health checks Render](https://render.com/docs/health-checks)

### Variabel lingkungan Render

Simpan variabel pada **Environment**. Dockerfile memakai variabel database saat runtime dan memasang dependensi build dari `composer.lock`.

Masukkan kata sandi utuh di dashboard Render. Jika nilai berisi `#` dan perlu disimpan dalam `.env` yang dibaca PHP Dotenv, apit nilainya dengan tanda kutip yang sesuai agar karakter tersebut tidak dibaca sebagai komentar. Untuk `docker run --env-file`, gunakan format literal pada contoh Docker di bawah.

| Variabel | Nilai |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_DEMO_LOGIN` | `false` |
| `APP_URL` | URL HTTPS layanan yang sebenarnya, misalnya `https://farmtech.example.com` |
| `APP_TIMEZONE` | `Asia/Jakarta` |
| `DB_HOST` | Hostname Neon dari langkah 1 |
| `DB_PORT` | `5432` |
| `DB_DATABASE` | `basdat_fase4` |
| `DB_USERNAME` | `farmtech_app` |
| `DB_PASSWORD` | Kata sandi role `farmtech_app`, simpan di Render |
| `DB_SSLMODE` | `verify-full` |
| `SESSION_NAME` | `farmtech_session` |
| `SESSION_LIFETIME` | `120` menit tanpa aktivitas |
| `PORT` | `10000` |

## 3. Hubungkan domain dari Cloudflare

Contoh ini menggunakan subdomain `farmtech.example.com`. Ganti dengan nama yang Anda kelola.

1. Di Render, buka **Settings → Custom Domains → Add Custom Domain**. Masukkan `farmtech.example.com` dan catat target `onrender.com` yang ditampilkan.
2. Di Cloudflare, buka **DNS → Records → Add record**. Buat record berikut. Selesaikan konflik record pada nama yang sama dan periksa petunjuk Render jika ada record `AAAA` lama pada hostname tersebut. [Konfigurasi Cloudflare di Render](https://render.com/docs/configure-cloudflare-dns)

   | Type | Name | Target | Proxy status | TTL |
   | --- | --- | --- | --- | --- |
   | `CNAME` | `farmtech` | Subdomain `onrender.com` dari dashboard, tanpa `https://` | `DNS only` | `Auto` |

3. Di Render, klik **Verify** jika diminta. Tunggu domain terverifikasi dan sertifikat TLS terbit. Mode **DNS only** dapat dipakai seterusnya. Jika mengaktifkan **Proxied** setelah sertifikat Render valid, pilih **SSL/TLS → Overview → Full (strict)**. [Domain Render dan TLS](https://render.com/docs/custom-domains) · [Full (strict) Cloudflare](https://developers.cloudflare.com/ssl/origin-configuration/ssl-modes/full-strict/)
4. Pada **Environment** di Render, ubah `APP_URL` ke URL HTTPS domain khusus jika sebelumnya memakai `onrender.com`. Simpan dan deploy ulang melalui dashboard.
5. Periksa DNS dan redirect, lalu uji login dari domain baru. `curl` harus menerima sertifikat yang sah tanpa opsi `-k`. Cookie pertama pada `/login` harus beratribut `Secure`, `HttpOnly`, dan `SameSite=Lax`. Lihat atributnya melalui alat pengembang browser.

```sh
dig +short farmtech.example.com
curl -fsS -o /dev/null -w 'HTTPS %{http_code}\n' https://farmtech.example.com/healthz
curl -sS -o /dev/null -w 'HTTP %{http_code} → %{redirect_url}\n' http://farmtech.example.com/healthz
```

HTTPS pada URL publik diterminasi Render dan Apache menerima HTTP dari load balancer. Aplikasi selalu menerbitkan cookie `Secure` dalam mode produksi. Perpindahan dari `onrender.com` ke domain khusus memerlukan login ulang karena cookie dibatasi ke hostname yang menerbitkannya. [Terminasi HTTPS Render](https://render.com/docs/web-services#connecting-from-the-public-internet)

## 4. Build dan uji di komputer lokal

Jalankan dari root repository dengan Docker aktif. Container pertama memeriksa startup tanpa database. Akses localhost memungkinkan pemeriksaan runtime dengan port yang diterbitkan hanya ke loopback.

```sh
docker build -t farmtech:render-local .
docker run --rm -d --name farmtech-smoke -p 127.0.0.1:18080:10000 farmtech:render-local
curl -fsS --retry 5 --retry-connrefused http://localhost:18080/healthz
curl -fsS -o /dev/null http://localhost:18080/login
curl -fsS -o /dev/null http://localhost:18080/assets/css/app.css
docker stop farmtech-smoke
```

Untuk smoke test Neon, simpan `KEY=VALUE` yang kompatibel dengan Docker di `.env.neon`, tanpa tanda kutip pembungkus. Variabel berikut mengunci pengujian ke mode produksi dan verifikasi TLS. Uji login, dashboard, dan halaman yang diizinkan untuk setiap role. Lakukan operasi baca saja pada Neon. Jalankan pengujian mutasi dengan database terisolasi sesuai [panduan pengujian](TESTING.md).

```sh
chmod 600 .env.neon
docker run --rm -d --name farmtech-neon -p 127.0.0.1:18080:10000 \
  --env-file .env.neon -e PORT=10000 -e APP_ENV=production \
  -e APP_DEBUG=false -e APP_DEMO_LOGIN=false -e DB_SSLMODE=verify-full \
  -e PGOPTIONS='-c default_transaction_read_only=on' farmtech:render-local
curl -fsS --retry 5 --retry-connrefused http://localhost:18080/healthz
# Buka http://localhost:18080/login di browser untuk uji baca.
docker stop farmtech-neon
```

Untuk pengembangan tanpa Docker, gunakan `composer db:check`, `composer lint`, `composer test`, dan `composer dev`. `.env` tetap menjadi konfigurasi lokal.

## Keamanan dan pemecahan masalah

| Gejala | Pemeriksaan |
| --- | --- |
| Port gagal terdeteksi atau health check gagal | Periksa `PORT=10000`, `Docker Command` kosong, dan path `/healthz`. Baca log startup Apache di Render. |
| Health check berhasil, login HTTP `500` | Cek log Render. Cocokkan branch dan host Neon, database, role runtime, serta kata sandi role. Pertahankan `DB_SSLMODE=verify-full`. |
| `password authentication failed` dari PostgreSQL | Cocokkan hostname dan kata sandi `farmtech_app` dengan branch Neon. Jika kata sandi mengandung `#`, pastikan cara membaca berkas lingkungan mempertahankan nilainya secara utuh. |
| Kesalahan `SET ROLE` atau izin PostgreSQL | Verifikasi keanggotaan yang mengizinkan `SET ROLE`, grant schema, dan kebijakan RLS dengan administrator database. Terapkan perubahan database hanya setelah disetujui. |
| HTTP `403` saat membuka menu atau laporan | Cocokkan role pemakai. Akses buku dan laporan keuangan terbatas untuk Administrator serta Pemilik. |
| Login kembali ke formulir | Gunakan URL HTTPS yang sama. Periksa atribut cookie, status restart layanan, dan waktu sejak aktivitas terakhir. |
| DNS belum terverifikasi atau sertifikat gagal terbit | Periksa target CNAME, gunakan **DNS only** saat verifikasi, dan periksa record yang bertabrakan. |
| Login mendapat HTTP `429` | Pembatas login memakai alamat yang diterima Apache dan email. Pengguna di belakang alamat proxy yang sama dapat berbagi batas IP. Tunggu jendela 10 menit sebelum mencoba lagi. |

Pertahankan `APP_DEBUG=false` dan `APP_DEMO_LOGIN=false`. Simpan kredensial di dashboard Render atau berkas lokal yang diabaikan Git. Konteks Docker mengecualikan berkas lingkungan, dump, skrip restore, dan penyimpanan privat. Gunakan log Render untuk diagnosis tanpa menyalin nilai kata sandi, hash, atau cookie sesi.

## Rollback dan batasan paket Free

Versi sebelum migrasi 05 membaca tabel peran lama. Jika kembali ke versi itu, siapkan juga skema yang kompatibel dan rekonsiliasi data yang berubah sejak pencadangan.

1. Buka tab **Deploys** layanan Render dan pilih deployment sehat sebelumnya yang masih tersedia. Pilih **Rollback**, lalu **Rollback to this deploy**. Dashboard menonaktifkan auto-deploy saat rollback. [Rollback Render](https://render.com/docs/rollbacks)
2. Periksa `/healthz`, login, dan dashboard HTTPS setelah rollback. Periksa pengaturan **Environment** secara terpisah. Rollback Render memulihkan artefak aplikasi dan tidak memulihkan data Neon.
3. Untuk perbaikan kode lanjutan, deploy secara manual dari commit yang telah diuji.

Render Free menjalankan satu instance dengan filesystem sementara. **Sesi PHP berbasis file dan penghitung login dapat hilang saat restart, redeploy, atau spin-down.** Pengguna perlu login ulang. Layanan berhenti setelah 15 menit tanpa lalu lintas masuk, sehingga permintaan pertama berikutnya dapat menunggu sekitar satu menit. Free tidak menyediakan disk persisten, menjaga artefak untuk dua deployment sebelumnya untuk rollback, dan tunduk pada kuota workspace. Data operasional disimpan terpisah di Neon. [Batas Render Free](https://render.com/docs/free)
