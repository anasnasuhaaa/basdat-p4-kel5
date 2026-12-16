# Pemetaan aplikasi dan basis data

| Modul | Tabel dan relasi utama | View dan fungsi |
| --- | --- | --- |
| Autentikasi | Foreign key `pengguna.id_pengguna` merujuk `auth.users.id`. Kolom `pengguna.peran` menyimpan satu peran per UUID | `auth.uid()`, `public."current_role"()`, `update_pengguna` |
| Populasi | `populasi_ternak` merujuk `kandang` dan `kategori_ternak`. `mutasi_populasi` merujuk kohort | `v_populasi_aktif`, `create_population`, `add_population_mutation`, `move_population` |
| Pakan | `pakan_masuk`, `pengeluaran_pakan`, serta `mix_pakan` merujuk `pakan`. `detail_mix_pakan` menghubungkan campuran dan bahan | `v_stok_pakan`, `create_feed_receipt`, `create_feed_mix`, `create_feed_issue` |
| Telur | `panen` merujuk kandang. `detail_sortir` dan `detail_distribusi` menghubungkan parent dan kategori | `v_stok_telur`, `create_harvest`, `sort_harvest`, `create_egg_distribution` |
| Keuangan | `transaksi_keuangan` merujuk `kategori_keuangan`. `pemasukan` dan `pengeluaran` mengikat subtype dan sumber operasional | `v_buku_keuangan`, `create_manual_finance`, `create_abk_income`, `cancel_operation` |
| Dashboard dan laporan | `JOIN` mengambil nama kandang dan kategori, lalu query agregasi mengelompokkan data berdasarkan tanggal | View stok, populasi, ledger, dan tabel operasional |

## Contoh prepared statement

Query detail kohort mencocokkan UUID dan memakai `JOIN` untuk mengambil nama kandang dan kategori.

```sql
SELECT p.id_populasi, p.jumlah_aktif, k.nama_kandang, t.nama_kategori
FROM public.v_populasi_aktif p
JOIN public.kandang k USING (id_kandang)
JOIN public.kategori_ternak t USING (id_kategori_ternak)
WHERE p.id_populasi = :id;
```

Pencatatan campuran menerima daftar bahan dalam satu parameter JSON. PostgreSQL memeriksa ketersediaan stok, menghitung biaya, lalu menulis parent dan detail secara atomik.

```sql
SELECT public.create_feed_mix(:tanggal, :nama, :hasil, CAST(:bahan AS jsonb));
```

Laporan menjumlahkan nilai desimal di PostgreSQL.

```sql
SELECT tipe, sum(nominal) AS total_nominal
FROM public.v_buku_keuangan
WHERE tanggal BETWEEN :from AND :to
GROUP BY tipe;
```

PDO memakai parameter binding untuk nilai dari formulir, pencarian, atau sesi. Nama tabel, kolom, dan fungsi berasal dari konfigurasi yang ada di Git.

## Integritas

- Entitas memakai primary key bertipe UUID. Tabel detail memakai composite primary key, misalnya `(id_mix, no_detail)`. Foreign key menjaga validitas referensi ke pengguna, kandang, kategori, dan transaksi.
- Check constraint memvalidasi jumlah, harga, dan tipe. Unique constraint menjaga keunikan master dan hubungan transaksi keuangan dengan sumbernya.
- Kolom `pengguna.peran text NOT NULL` memiliki `CHECK (peran IN ('Administrator', 'Pemilik', 'ABK'))`. Hanya Administrator dapat mengubah peran melalui `update_pengguna`. Ia tidak dapat menonaktifkan atau menurunkan perannya sendiri.
- Deferred trigger memeriksa tepat satu subtipe keuangan yang cocok dengan tipe kategori. Trigger kategori menjaga tipe ketika kategori sudah dipakai.
- Pembelian pakan membuat pengeluaran dan distribusi telur membuat pemasukan melalui fungsi sumber. Pembatalan memakai fungsi PostgreSQL dengan pemeriksaan stok dan relasi.
- Fungsi perubahan stok memakai advisory lock atau row lock. Jika penyimpanan detail gagal, rollback membatalkan perubahan pada parent record, detail, dan transaksi keuangan terkait.
- RLS membatasi query role `authenticated`. `require_role` menegakkan peran pada fungsi bisnis yang sensitif.
