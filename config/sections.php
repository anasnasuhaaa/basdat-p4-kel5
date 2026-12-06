<?php

declare(strict_types=1);

$text = static fn (string $label, bool $required = true): array => ['label' => $label, 'type' => 'text', 'required' => $required];
$select = static fn (string $label, string $source, bool $required = true): array => [
    'label' => $label, 'type' => 'select', 'source' => $source, 'required' => $required,
];
$choice = static fn (string $label, array $options): array => [
    'label' => $label, 'type' => 'select', 'options' => $options, 'required' => true,
];
$number = static fn (string $label, int $scale = 0, bool $positive = true, bool $required = true, int $digits = 14): array => [
    'label' => $label, 'type' => 'number', 'scale' => $scale,
    'positive' => $positive, 'required' => $required, 'digits' => $scale > 0 ? $digits : 10,
];
$date = ['label' => 'Tanggal', 'type' => 'date', 'required' => true];
$note = ['label' => 'Keterangan', 'type' => 'textarea', 'required' => false];
$cage = $select('Kandang', 'kandang');
$feed = $select('Pakan', 'pakan');
$category = $select('Kategori telur', 'kategori_telur');
$quantity = $number('Jumlah (butir)');
$price = $number('Harga satuan (Rp)', 2, false);
$feedTypes = ['BAHAN_BAKU' => 'Bahan baku', 'PAKAN_JADI' => 'Pakan jadi', 'HASIL_CAMPURAN' => 'Hasil campuran'];
$financeTypes = ['PEMASUKAN' => 'Pemasukan', 'PENGELUARAN' => 'Pengeluaran'];

return [
    'populasi' => [
        'title' => 'Populasi Ternak', 'icon' => 'bird',
        'description' => 'Lihat kelompok ternak, kandang, dan riwayat mutasi.',
        'tabs' => [
            'kelompok' => [
                'title' => 'Kelompok ternak', 'createLabel' => 'Catat populasi', 'id' => 'id_populasi',
                'from' => 'public.v_populasi_aktif t JOIN public.kandang k USING (id_kandang)
                    JOIN public.kategori_ternak kt USING (id_kategori_ternak)',
                'extra' => ['k.nama_kandang', 'kt.nama_kategori'],
                'columns' => ['tanggal_masuk' => 'Tanggal masuk', 'nama_kandang' => 'Kandang', 'nama_kategori' => 'Kategori',
                    'ras' => 'Ras', 'jumlah_awal' => 'Awal', 'jumlah_aktif' => 'Aktif'],
                'search' => ['k.nama_kandang', 'kt.nama_kategori', 't.ras'], 'date' => 'tanggal_masuk',
                'filter' => ['id_kandang', $cage], 'link' => '/populasi/',
                'call' => ['create_population', ['id_kandang', 'id_kategori_ternak', 'tanggal_masuk', 'jumlah_awal', 'usia_masuk', 'ras', 'keterangan']],
                'fields' => [
                    'id_kandang' => $cage, 'id_kategori_ternak' => $select('Kategori ternak', 'kategori_ternak'),
                    'tanggal_masuk' => ['label' => 'Tanggal masuk'] + $date, 'jumlah_awal' => $number('Jumlah awal (ekor)'),
                    'usia_masuk' => $number('Usia masuk', 0, false, false), 'ras' => $text('Ras', false), 'keterangan' => $note,
                ],
            ],
            'kandang' => [
                'title' => 'Kandang', 'id' => 'id_kandang', 'master' => 'kandang',
                'columns' => ['nama_kandang' => 'Nama kandang', 'keterangan' => 'Keterangan'],
                'search' => ['t.nama_kandang', 't.keterangan'], 'order' => 't.nama_kandang',
                'fields' => ['nama_kandang' => $text('Nama kandang'), 'keterangan' => $note],
            ],
            'kategori' => [
                'title' => 'Kategori ternak', 'id' => 'id_kategori_ternak', 'master' => 'kategori_ternak',
                'columns' => ['nama_kategori' => 'Nama kategori'], 'search' => ['t.nama_kategori'], 'order' => 't.nama_kategori',
                'fields' => ['nama_kategori' => $text('Nama kategori')],
            ],
        ],
    ],
    'pakan' => [
        'title' => 'Pakan', 'icon' => 'boxes',
        'description' => 'Pantau persediaan, pembelian, campuran, dan pengeluaran pakan.',
        'tabs' => [
            'stok' => [
                'title' => 'Stok', 'id' => 'id_pakan', 'from' => 'public.v_stok_pakan t',
                'columns' => ['nama_pakan' => 'Pakan', 'jenis_pakan' => 'Jenis', 'stok_kg' => 'Stok (kg)'],
                'search' => ['t.nama_pakan'], 'order' => 't.nama_pakan', 'filter' => ['jenis_pakan', $choice('Jenis pakan', $feedTypes)],
            ],
            'masuk' => [
                'title' => 'Pakan masuk', 'createLabel' => 'Catat pakan masuk', 'id' => 'id_pakan_masuk',
                'from' => 'public.pakan_masuk t JOIN public.pakan p USING (id_pakan)', 'extra' => ['p.nama_pakan'],
                'columns' => ['tanggal' => 'Tanggal', 'nama_pakan' => 'Pakan', 'berat_kg' => 'Berat (kg)', 'harga_total' => 'Harga total', 'keterangan' => 'Keterangan'],
                'search' => ['p.nama_pakan', 't.keterangan'], 'date' => 'tanggal', 'filter' => ['id_pakan', $feed],
                'call' => ['create_feed_receipt', ['id_pakan', 'tanggal', 'berat_kg', 'harga_total', 'keterangan']], 'cancel' => 'pakan_masuk',
                'edit' => 'edit_feed_receipt',
                'fields' => ['id_pakan' => $feed, 'tanggal' => $date, 'berat_kg' => $number('Berat (kg)', 3, true, true, 11),
                    'harga_total' => $number('Harga total (Rp)', 2, false), 'keterangan' => $note],
            ],
            'campuran' => [
                'title' => 'Campuran', 'createLabel' => 'Catat campuran', 'id' => 'id_mix',
                'from' => 'public.mix_pakan t JOIN public.pakan p ON p.id_pakan = t.id_pakan_hasil', 'extra' => ['p.nama_pakan'],
                'columns' => ['tanggal' => 'Tanggal', 'nama_mix' => 'Nama campuran', 'nama_pakan' => 'Pakan hasil',
                    'total_berat' => 'Berat (kg)', 'total_biaya' => 'Total biaya'],
                'search' => ['t.nama_mix', 'p.nama_pakan'], 'date' => 'tanggal',
                'call' => ['create_feed_mix', ['tanggal', 'nama_mix', 'id_pakan_hasil', '_details']], 'cancel' => 'mix_pakan',
                'fields' => ['tanggal' => $date, 'nama_mix' => $text('Nama campuran'),
                    'id_pakan_hasil' => $select('Pakan hasil', 'pakan_hasil')],
                'detailFields' => ['id_pakan' => $select('Bahan pakan', 'pakan'),
                    'berat_bahan' => $number('Berat bahan (kg)', 3, true, true, 11)],
                'detailsTitle' => 'Bahan campuran',
                'details' => ['d.id_mix', 'public.detail_mix_pakan d JOIN public.pakan p ON p.id_pakan = d.id_pakan_bahan',
                    ['p.nama_pakan' => 'Bahan pakan', 'd.berat_bahan' => 'Berat (kg)', 'd.biaya_bahan' => 'Biaya bahan']],
            ],
            'keluar' => [
                'title' => 'Pakan keluar', 'createLabel' => 'Catat pakan keluar', 'id' => 'id_pakan_keluar',
                'from' => 'public.pengeluaran_pakan t JOIN public.pakan p USING (id_pakan) LEFT JOIN public.kandang k USING (id_kandang)',
                'extra' => ['p.nama_pakan', 'k.nama_kandang'],
                'columns' => ['tanggal' => 'Tanggal', 'nama_pakan' => 'Pakan', 'nama_kandang' => 'Kandang',
                    'jumlah_kg' => 'Jumlah (kg)', 'tujuan' => 'Tujuan', 'keterangan' => 'Keterangan'],
                'search' => ['p.nama_pakan', 'k.nama_kandang', 't.tujuan'], 'date' => 'tanggal', 'filter' => ['id_pakan', $feed],
                'call' => ['create_feed_issue', ['id_pakan', 'id_kandang', 'tanggal', 'jumlah_kg', 'tujuan', 'keterangan']],
                'edit' => 'edit_feed_issue',
                'cancel' => 'pengeluaran_pakan',
                'fields' => ['id_pakan' => $feed, 'id_kandang' => $select('Kandang', 'kandang', false), 'tanggal' => $date,
                    'jumlah_kg' => $number('Jumlah (kg)', 3, true, true, 11), 'tujuan' => $text('Tujuan'), 'keterangan' => $note],
            ],
            'jenis' => [
                'title' => 'Jenis pakan', 'id' => 'id_pakan', 'master' => 'pakan',
                'columns' => ['nama_pakan' => 'Nama pakan', 'jenis_pakan' => 'Jenis', 'satuan' => 'Satuan'],
                'search' => ['t.nama_pakan'], 'order' => 't.nama_pakan',
                'fields' => ['nama_pakan' => $text('Nama pakan'), 'jenis_pakan' => $choice('Jenis', $feedTypes),
                    'satuan' => $choice('Satuan', ['kg' => 'kg']) + ['default' => 'kg']],
            ],
        ],
    ],
    'produksi-telur' => [
        'title' => 'Produksi Telur', 'icon' => 'egg',
        'description' => 'Catat panen, sortir, dan distribusi serta pantau stok telur.',
        'tabs' => [
            'panen' => [
                'title' => 'Panen', 'createLabel' => 'Catat panen', 'id' => 'id_panen',
                'from' => 'public.panen t JOIN public.kandang k USING (id_kandang)', 'extra' => ['k.nama_kandang'],
                'columns' => ['tanggal' => 'Tanggal', 'nama_kandang' => 'Kandang', 'jumlah_utuh' => 'Utuh',
                    'jumlah_retak' => 'Retak', 'berat_utuh_kg' => 'Berat utuh (kg)', 'keterangan' => 'Keterangan'],
                'search' => ['k.nama_kandang', 't.keterangan'], 'date' => 'tanggal', 'filter' => ['id_kandang', $cage],
                'call' => ['create_harvest', ['id_kandang', 'tanggal', 'jumlah_utuh', 'jumlah_retak', 'berat_utuh_kg', 'keterangan']],
                'cancel' => 'panen',
                'fields' => ['id_kandang' => $cage, 'tanggal' => $date, 'jumlah_utuh' => $number('Telur utuh (butir)', 0, false),
                    'jumlah_retak' => $number('Telur retak (butir)', 0, false), 'berat_utuh_kg' => $number('Berat utuh (kg)', 3, false, true, 11),
                    'keterangan' => $note],
            ],
            'sortir' => [
                'title' => 'Sortir', 'createLabel' => 'Catat sortir', 'id' => 'id_panen',
                'from' => 'public.panen t JOIN public.kandang k USING (id_kandang)',
                'extra' => ['k.nama_kandang', "CASE WHEN EXISTS (SELECT 1 FROM public.detail_sortir d WHERE d.id_panen = t.id_panen)
                    THEN 'DISORTIR' ELSE 'MENUNGGU_SORTIR' END AS status"],
                'columns' => ['tanggal' => 'Tanggal panen', 'nama_kandang' => 'Kandang', 'jumlah_utuh' => 'Utuh',
                    'jumlah_retak' => 'Retak', 'status' => 'Status sortir'],
                'search' => ['k.nama_kandang', 't.keterangan'], 'date' => 'tanggal', 'filter' => ['id_kandang', $cage],
                'call' => ['sort_harvest', ['id_panen', '_details']],
                'fields' => ['id_panen' => $select('Panen belum disortir', 'panen_belum_disortir')],
                'detailFields' => ['id_kategori_telur' => $category, 'jumlah_telur' => $quantity],
                'detailsTitle' => 'Hasil sortir',
                'details' => ['d.id_panen', 'public.detail_sortir d JOIN public.kategori_telur k USING (id_kategori_telur)',
                    ['k.nama_kategori' => 'Kategori telur', 'd.jumlah_telur' => 'Jumlah (butir)']],
            ],
            'stok' => [
                'title' => 'Stok', 'id' => 'id_kategori_telur', 'from' => 'public.v_stok_telur t',
                'columns' => ['nama_kategori' => 'Kategori telur', 'stok_telur' => 'Stok (butir)'],
                'search' => ['t.nama_kategori'], 'order' => 't.nama_kategori',
            ],
            'distribusi' => [
                'title' => 'Distribusi', 'createLabel' => 'Catat distribusi', 'id' => 'id_distribusi', 'from' => 'public.distribusi_telur t',
                'columns' => ['tanggal' => 'Tanggal', 'tujuan_pembeli' => 'Tujuan pembeli', 'total_harga' => 'Total harga', 'keterangan' => 'Keterangan'],
                'search' => ['t.tujuan_pembeli', 't.keterangan'], 'date' => 'tanggal',
                'call' => ['create_egg_distribution', ['tanggal', 'tujuan_pembeli', '_details', 'keterangan']], 'cancel' => 'distribusi_telur',
                'fields' => ['tanggal' => $date, 'tujuan_pembeli' => $text('Tujuan pembeli'), 'keterangan' => $note],
                'detailFields' => ['id_kategori_telur' => $category, 'jumlah_telur' => $quantity, 'harga_satuan' => $price],
                'detailsTitle' => 'Rincian distribusi',
                'details' => ['d.id_distribusi', 'public.detail_distribusi d JOIN public.kategori_telur k USING (id_kategori_telur)',
                    ['k.nama_kategori' => 'Kategori telur', 'd.jumlah_telur' => 'Jumlah (butir)',
                        'd.harga_satuan' => 'Harga satuan', 'd.subtotal' => 'Subtotal']],
            ],
            'kategori' => [
                'title' => 'Kategori telur', 'id' => 'id_kategori_telur', 'master' => 'kategori_telur',
                'columns' => ['nama_kategori' => 'Nama kategori'], 'search' => ['t.nama_kategori'], 'order' => 't.nama_kategori',
                'fields' => ['nama_kategori' => $text('Nama kategori')],
            ],
        ],
    ],
    'keuangan' => [
        'title' => 'Keuangan', 'icon' => 'wallet', 'permission' => 'finance',
        'description' => 'Pantau pemasukan dan pengeluaran peternakan, termasuk transaksi dari kegiatan operasional.',
        'tabs' => [
            'transaksi' => [
                'title' => 'Buku keuangan', 'createLabel' => 'Catat transaksi', 'id' => 'id_transaksi', 'adminOnly' => true,
                'from' => 'public.v_buku_keuangan t LEFT JOIN public.pemasukan pi USING (id_transaksi)
                    LEFT JOIN public.pengeluaran pe USING (id_transaksi)',
                'extra' => ['coalesce(pi.sumber_pemasukan, pe.sumber_pengeluaran) AS sumber',
                    '(pi.id_distribusi IS NOT NULL OR pe.id_pakan_masuk IS NOT NULL) AS source_linked'],
                'columns' => ['tanggal' => 'Tanggal', 'tipe' => 'Tipe', 'nama_kategori' => 'Kategori', 'sumber' => 'Sumber',
                    'nominal' => 'Nominal', 'keterangan' => 'Keterangan'],
                'date' => 'tanggal', 'search' => ['t.nama_kategori', 't.keterangan', 'pi.sumber_pemasukan', 'pe.sumber_pengeluaran'],
                'filter' => ['tipe', $choice('Tipe transaksi', $financeTypes)],
                'call' => ['create_manual_finance', ['tipe', 'id_kategori_keuangan', 'tanggal', 'nominal', 'keterangan']],
                'cancel' => 'transaksi_keuangan',
                'fields' => ['tipe' => $choice('Tipe transaksi', $financeTypes),
                    'id_kategori_keuangan' => $select('Kategori keuangan', 'kategori_keuangan'), 'tanggal' => $date,
                    'nominal' => $number('Nominal (Rp)', 2), 'keterangan' => $note],
            ],
            'kategori' => [
                'title' => 'Kategori keuangan', 'master' => 'kategori_keuangan', 'id' => 'id_kategori_keuangan',
                'columns' => ['nama_kategori' => 'Nama kategori', 'tipe' => 'Tipe'], 'search' => ['t.nama_kategori'],
                'order' => 't.nama_kategori', 'filter' => ['tipe', $choice('Tipe transaksi', $financeTypes)],
                'fields' => ['nama_kategori' => $text('Nama kategori'), 'tipe' => $choice('Tipe transaksi', $financeTypes)],
            ],
        ],
    ],
];
