<?php

declare(strict_types=1);

use Farmtech\Repositories\SectionRepository;
use Farmtech\Repositories\UserRepository;

require __DIR__ . '/bootstrap.php';

$repo = new SectionRepository();
$users = new UserRepository();
$db->beginTransaction();
try {
    $ids = $db->query("SELECT DISTINCT ON (peran) peran, id_pengguna FROM public.pengguna
        WHERE status_akun = 'AKTIF' ORDER BY peran, id_pengguna")->fetchAll(PDO::FETCH_KEY_PAIR);
    $assert(count($ids) === 3, 'Tersedia akun aktif untuk ketiga peran');
    $totalUsers = (int) $db->query('SELECT count(*) FROM public.pengguna')->fetchColumn();
    $reject(static fn () => $db->exec("UPDATE public.pengguna SET peran = NULL"), 'not-null constraint');
    $reject(static fn () => $db->exec("UPDATE public.pengguna SET peran = 'Tamu'"), 'pengguna_peran_check');
    $db->exec('SET LOCAL ROLE farmtech_login');
    $reject(static fn () => $db->query('SELECT peran FROM public.pengguna'), 'permission denied');
    $db->exec('SET LOCAL ROLE authenticated');
    $identity = $db->prepare("SELECT pg_catalog.set_config('request.jwt.claim.sub', :id, true)");
    $as = static function (string $role) use ($identity, $ids, $db, $assert): void {
        $identity->execute(['id' => $ids[$role]]);
        $assert($db->query('SELECT public."current_role"()')->fetchColumn() === $role, 'Peran aktif ' . $role);
    };
    foreach ($ids as $role => $id) {
        $as($role);
        $profile = $users->activeProfile($db);
        $assert($profile['id_pengguna'] === $id && $profile['role'] === $role, 'Profil aktif ' . $role);
        $list = $users->list($db, '', 1);
        $assert($list['total'] === ($role === 'Administrator' ? $totalUsers : 1), 'RLS daftar pengguna ' . $role);
        $reject(static fn () => $db->exec("UPDATE public.pengguna SET peran = 'Administrator'"), 'permission denied');
        $reject(static fn () => $db->query('SELECT public.bootstrap_current_demo_user()'), 'permission denied');
        if ($role !== 'Administrator') {
            $reject(static fn () => $repo->call($db, 'update_pengguna', [$id, 'Uji', 'AKTIF', 'Administrator']),
                'Akses tidak diizinkan');
        }
    }
    $as('ABK');
    $assert((int) $db->query('SELECT count(*) FROM public.v_buku_keuangan')->fetchColumn() === 0, 'Buku keuangan tertutup untuk ABK');
    $reject(static fn () => $db->query('SELECT encrypted_password FROM auth.users'), 'permission denied');
    $reject(static fn () => $db->exec("INSERT INTO public.kandang (nama_kandang) VALUES ('Tidak diizinkan')"), 'row-level security');

    $as('Administrator');
    $cage = $db->query("INSERT INTO public.kandang (nama_kandang) VALUES ('Isolasi pengujian') RETURNING id_kandang")->fetchColumn();
    $newCage = $db->query("INSERT INTO public.kandang (nama_kandang) VALUES ('Isolasi tujuan') RETURNING id_kandang")->fetchColumn();
    $cageQuery = [
        'master' => 'kandang', 'id' => 'id_kandang', 'search' => ['t.nama_kandang'], 'order' => 't.nama_kandang',
    ];
    $listFilters = ['q' => '%_', 'from' => '', 'to' => '', 'filter' => '', 'page' => 1];
    $assert($repo->page($db, $cageQuery, $listFilters)['total'] === 0, 'Pencarian memperlakukan wildcard sebagai teks literal');
    $listFilters['q'] = 'Isolasi pengujian';
    $assert($repo->page($db, $cageQuery, $listFilters)['total'] === 1, 'Pencarian parameter menemukan data yang sesuai');
    $category = $db->query('SELECT id_kategori_ternak FROM public.kategori_ternak ORDER BY nama_kategori LIMIT 1')->fetchColumn();
    $feedA = $db->query("INSERT INTO public.pakan (nama_pakan,jenis_pakan,satuan)
        VALUES ('Bahan uji I','BAHAN_BAKU','kg') RETURNING id_pakan")->fetchColumn();
    $feedB = $db->query("INSERT INTO public.pakan (nama_pakan,jenis_pakan,satuan)
        VALUES ('Bahan uji II','BAHAN_BAKU','kg') RETURNING id_pakan")->fetchColumn();
    $mixed = $db->query("INSERT INTO public.pakan (nama_pakan,jenis_pakan,satuan)
        VALUES ('Campuran uji','HASIL_CAMPURAN','kg') RETURNING id_pakan")->fetchColumn();
    $eggA = $db->query("INSERT INTO public.kategori_telur (nama_kategori) VALUES ('Kategori uji I') RETURNING id_kategori_telur")->fetchColumn();
    $eggB = $db->query("INSERT INTO public.kategori_telur (nama_kategori) VALUES ('Kategori uji II') RETURNING id_kategori_telur")->fetchColumn();
    $call = static fn (string $name, array $args = []): mixed => $repo->call($db, $name, $args);
    $date = '2026-01-01';

    $as('Pemilik');
    $reject(static fn () => $call('create_population', [$cage, $category, $date, 10, null, null, null]), 'Akses tidak diizinkan');

    $as('ABK');
    $population = $call('create_population', [$cage, $category, $date, 10, null, null, null]);
    $call('add_population_mutation', [$population, $date, 'KEMATIAN', 2, null]);
    $call('add_population_mutation', [$population, $date, 'PEMINDAHAN', 3, null]);
    $assert((int) $db->query("SELECT jumlah_aktif FROM public.v_populasi_aktif WHERE id_populasi = '$population'")->fetchColumn() === 8,
        'Kematian mengurangi populasi, pemindahan mempertahankan jumlah');
    $reject(static fn () => $call('add_population_mutation', [$population, $date, 'AFKIR', 9, null]), 'Populasi aktif tidak mencukupi');
    $reject(static fn () => $call('move_population', [$population, $newCage]), 'Akses tidak diizinkan');
    $as('Administrator');
    $call('move_population', [$population, $newCage]);
    $assert($db->query("SELECT id_kandang FROM public.v_populasi_aktif WHERE id_populasi = '$population'")->fetchColumn() === $newCage,
        'Pindah kandang menggunakan mutasi tercatat');

    $as('ABK');
    $receipt = $call('create_feed_receipt', [$feedA, $date, '50.000', '500.00', null]);
    $call('create_feed_receipt', [$feedB, $date, '10.000', '200.00', null]);
    $ingredients = json_encode([['id_pakan' => $feedA, 'berat_bahan' => '5.000'], ['id_pakan' => $feedB, 'berat_bahan' => '3.000']], JSON_THROW_ON_ERROR);
    $mix = $call('create_feed_mix', [$date, 'Campuran pengujian', $mixed, $ingredients]);
    $issue = $call('create_feed_issue', [$mixed, $newCage, $date, '2.000', 'Pakan sore', null]);
    $assert((float) $db->query("SELECT stok_kg FROM public.v_stok_pakan WHERE id_pakan = '$mixed'")->fetchColumn() === 6.0
        && (int) $db->query("SELECT count(*) FROM public.detail_mix_pakan WHERE id_mix = '$mix'")->fetchColumn() === 2,
        'Campuran dua bahan dan pengeluaran memperbarui stok');
    $reject(static fn () => $call('create_feed_issue', [$mixed, $newCage, $date, '6.001', 'Pengujian stok', null]), 'Stok pakan tidak mencukupi');
    $reject(static fn () => $call('create_feed_mix', [$date, 'Bahan berlebih', $mixed,
        json_encode([['id_pakan' => $feedB, 'berat_bahan' => '8.000']], JSON_THROW_ON_ERROR)]), 'Stok pakan tidak mencukupi');

    $as('Administrator');
    $expense = $db->query("SELECT id_transaksi FROM public.pengeluaran WHERE id_pakan_masuk = '$receipt'")->fetchColumn();
    $as('Pemilik');
    $reject(static fn () => $call('edit_feed_receipt', [$receipt, $feedA, $date, '40.000', '400.00', null]), 'Akses tidak diizinkan');
    $reject(static fn () => $call('edit_feed_issue', [$issue, $mixed, $cage, $date, '3.000', 'Pakan sore', null]), 'Akses tidak diizinkan');
    $as('ABK');
    $reject(static fn () => $db->exec("UPDATE public.pakan_masuk SET berat_kg = 1 WHERE id_pakan_masuk = '$receipt'"), 'permission denied');

    $correctedDate = '2026-01-02';
    $call('edit_feed_receipt', [$receipt, $feedA, $correctedDate, '45.125', '451.25', 'Koreksi nota']);
    $reject(static fn () => $call('edit_feed_receipt', [$receipt, $feedA, $date, '4.999', '1.00', null]), 'Stok pakan tidak mencukupi');
    $reject(static fn () => $call('edit_feed_receipt', [$receipt, $feedB, $date, '45.125', '1.00', null]), 'Stok pakan tidak mencukupi');
    $assert($db->query("SELECT stok_kg FROM public.v_stok_pakan WHERE id_pakan = '$feedA'")->fetchColumn() === '40.125',
        'Koreksi pakan masuk menyesuaikan stok dan pengurangan di bawah pemakaian ditolak');

    $extraReceipt = $call('create_feed_receipt', [$feedA, $date, '1.000', '10.00', null]);
    $call('edit_feed_receipt', [$extraReceipt, $feedB, $date, '1.500', '15.00', null]);
    $stocks = $db->query("SELECT id_pakan, stok_kg FROM public.v_stok_pakan WHERE id_pakan IN ('$feedA', '$feedB')")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    $assert($stocks[$feedA] === '40.125' && $stocks[$feedB] === '8.500', 'Koreksi jenis pakan masuk menyesuaikan kedua stok');

    $call('edit_feed_issue', [$issue, $mixed, $cage, $correctedDate, '7.125', 'Koreksi pakan sore', 'Ditimbang ulang']);
    $reject(static fn () => $call('edit_feed_issue', [$issue, $mixed, $cage, $date, '8.001', 'Pakan sore', null]), 'Stok pakan tidak mencukupi');
    $assert($db->query("SELECT stok_kg FROM public.v_stok_pakan WHERE id_pakan = '$mixed'")->fetchColumn() === '0.875',
        'Koreksi jumlah pakan keluar menggantikan jumlah lama saat memeriksa stok');

    $as('Administrator');
    $reject(static fn () => $call('edit_feed_issue', [$issue, $feedB, null, $date, '8.501', 'Pakan sore', null]), 'Stok pakan tidak mencukupi');
    $call('edit_feed_issue', [$issue, $feedB, null, $correctedDate, '4.000', 'Koreksi pakan sore', 'Ditimbang ulang']);
    $stocks = $db->query("SELECT id_pakan, stok_kg FROM public.v_stok_pakan WHERE id_pakan IN ('$mixed', '$feedB')")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    $assert($stocks[$mixed] === '8.000' && $stocks[$feedB] === '4.500', 'Koreksi jenis pakan keluar menyesuaikan kedua stok');
    $assert($db->query("SELECT id_pakan, id_kandang, tanggal, jumlah_kg, tujuan, keterangan, created_by
        FROM public.pengeluaran_pakan WHERE id_pakan_keluar = '$issue'")->fetch(PDO::FETCH_NUM)
        === [$feedB, null, $correctedDate, '4.000', 'Koreksi pakan sore', 'Ditimbang ulang', $ids['ABK']],
        'Pakan keluar mempertahankan UUID dan pencatat awal serta menyimpan perubahan kolom');
    $assert($db->query("SELECT t.id_transaksi, t.tanggal, t.nominal, t.keterangan, t.created_by
        FROM public.transaksi_keuangan t JOIN public.pengeluaran e USING (id_transaksi) WHERE e.id_pakan_masuk = '$receipt'")
        ->fetch(PDO::FETCH_NUM) === [$expense, $correctedDate, '451.25', 'Koreksi nota', $ids['ABK']],
        'Koreksi pakan masuk memperbarui transaksi pengeluaran yang sama dan penolakan mempertahankan nilai keuangan');
    $reject(static fn () => $call('edit_feed_receipt', [$feedA, $feedA, $date, '1.000', '1.00', null]), 'Pakan masuk tidak ditemukan');
    $reject(static fn () => $call('edit_feed_issue', [$mixed, $mixed, null, $date, '1.000', 'Pakan sore', null]), 'Pakan keluar tidak ditemukan');

    $as('ABK');
    $harvest = $call('create_harvest', [$newCage, $date, 8, 2, '0.480', null]);
    $reject(static fn () => $call('sort_harvest', [$harvest, json_encode([['id_kategori_telur' => $eggA, 'jumlah_telur' => 1]])]),
        'Jumlah sortir harus sama');
    $sorted = json_encode([['id_kategori_telur' => $eggA, 'jumlah_telur' => 8], ['id_kategori_telur' => $eggB, 'jumlah_telur' => 2]]);
    $call('sort_harvest', [$harvest, $sorted]);
    $reject(static fn () => $call('sort_harvest', [$harvest, $sorted]), 'Panen sudah disortir');
    $distribution = $call('create_egg_distribution', [$date, 'Pembeli uji', json_encode([
        ['id_kategori_telur' => $eggA, 'jumlah_telur' => 4, 'harga_satuan' => '11.50'],
        ['id_kategori_telur' => $eggB, 'jumlah_telur' => 1, 'harga_satuan' => '7.25'],
    ]), null]);
    $assert((int) $db->query("SELECT stok_telur FROM public.v_stok_telur WHERE id_kategori_telur = '$eggA'")->fetchColumn() === 4,
        'Distribusi mengurangi hasil sortir');
    $reject(static fn () => $call('create_egg_distribution', [$date, 'Pengujian stok', json_encode([
        ['id_kategori_telur' => $eggA, 'jumlah_telur' => 5, 'harga_satuan' => '11.50'],
    ]), null]), 'Stok telur tidak mencukupi');

    $otherIncome = $call('create_abk_income', [$date, '12.34', 'Pengujian pemasukan lainnya']);
    $as('Administrator');
    $assert($db->query("SELECT nominal FROM public.v_buku_keuangan t JOIN public.pemasukan p USING (id_transaksi)
        WHERE p.id_distribusi = '$distribution'")->fetchColumn() === '53.25', 'Penjualan otomatis mencatat nilai eksak keuangan');
    $assert((int) $db->query("SELECT count(*) FROM public.pengeluaran WHERE id_pakan_masuk = '$receipt'")->fetchColumn() === 1,
        'Penerimaan pakan hanya memiliki satu transaksi pengeluaran');
    $assert($db->query("SELECT nominal FROM public.v_buku_keuangan WHERE id_transaksi = '$otherIncome'")->fetchColumn() === '12.34',
        'Pemasukan ABK muncul bagi Administrator');
    $expenseCategory = $db->query("SELECT id_kategori_keuangan FROM public.kategori_keuangan WHERE tipe = 'PENGELUARAN' LIMIT 1")->fetchColumn();
    $reject(static fn () => $call('create_manual_finance', ['PEMASUKAN', $expenseCategory, $date, '10.00', null]), 'Kategori keuangan tidak sesuai');
    $call('cancel_operation', ['distribusi_telur', $distribution]);
    $assert((int) $db->query("SELECT count(*) FROM public.pemasukan WHERE id_distribusi = '$distribution'")->fetchColumn() === 0,
        'Pembatalan penjualan menghapus catatan sumber dan subtipe terkait');
    $reject(static fn () => $call('update_pengguna', [$ids['Administrator'], 'Uji admin', 'NONAKTIF', 'ABK']),
        'Administrator tidak dapat mencabut aksesnya sendiri');
    $reject(static fn () => $call('update_pengguna', [$ids['ABK'], 'Uji', 'AKTIF', 'Tamu']),
        'Data pengguna tidak valid');
    $call('update_pengguna', [$ids['ABK'], 'Uji peran', 'AKTIF', 'Pemilik']);
    $assert($users->list($db, 'Uji peran', 1)['rows'][0]['role'] === 'Pemilik', 'Daftar mencerminkan perubahan peran');
    $identity->execute(['id' => $ids['ABK']]);
    $assert($users->activeProfile($db)['role'] === 'Pemilik'
        && (int) $db->query('SELECT count(*) FROM public.v_buku_keuangan')->fetchColumn() > 0,
        'Perubahan peran berlaku untuk UUID yang sama dan membuka akses baca Pemilik');
    $reject(static fn () => $call('create_abk_income', [$date, '1.00', null]), 'Akses tidak diizinkan');
    $as('Administrator');
    $call('update_pengguna', [$ids['ABK'], 'Uji peran', 'NONAKTIF', 'Pemilik']);
    $identity->execute(['id' => $ids['ABK']]);
    $assert($users->activeProfile($db) === null
        && (int) $db->query('SELECT count(*) FROM public.kandang')->fetchColumn() === 0,
        'Akun nonaktif kehilangan profil aktif dan akses operasional');
    $reject(static fn () => $call('create_population', [$cage, $category, $date, 10, null, null, null]), 'Akses tidak diizinkan');
    $as('Administrator');
    $db->exec('SET CONSTRAINTS ALL IMMEDIATE');
} finally {
    $db->rollBack();
}
$assert((bool) $db->query('SELECT auth.uid() IS NULL')->fetchColumn(), 'Identitas transaksi bersih setelah rollback');
