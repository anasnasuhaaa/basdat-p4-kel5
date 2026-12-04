<header class="page-heading report-heading">
    <div><h1><?= e($title) ?></h1>
        <p><?= e(dateLabel($range->from)) ?> – <?= e(dateLabel($range->to)) ?></p></div>
    <button type="button" class="btn btn-outline-secondary no-print" data-print><?= icon('printer') ?> Cetak laporan</button>
</header>
<?php if ($user['role'] !== 'ABK'): ?>
    <?php $this->partial('tabs', [
        'module' => ['title' => 'Laporan', 'tabs' => [
            'operasional' => ['title' => 'Operasional', 'path' => '/laporan'],
            'keuangan' => ['title' => 'Keuangan', 'path' => '/laporan/keuangan'],
        ]],
        'moduleKey' => 'laporan', 'tab' => $financial ? 'keuangan' : 'operasional',
        'query' => $range->period === 'recent' ? ['period' => 'custom'] + $range->parameters()
            : ['period' => $range->period] + ($range->period === 'custom' ? $range->parameters() : []),
    ]); ?>
<?php endif ?>
<?php $this->partial('period-filter', compact('path', 'range', 'latestRecord') + ['maxDays' => 3660]); ?>
<?php if ($financial): ?>
    <?php $this->partial('finance-totals', compact('totals')); ?>
    <section class="surface report-table">
        <div class="panel-title"><h2>Ringkasan per kategori</h2></div>
        <?php $this->partial('simple-table', [
            'items' => $breakdown, 'columns' => ['nama_kategori' => 'Kategori', 'tipe' => 'Tipe',
                'jumlah' => 'Jumlah transaksi', 'nominal' => 'Total nominal'],
            'emptyHeading' => 'Belum ada transaksi', 'emptyMessage' => 'Tidak ada transaksi pada periode yang dipilih.',
        ]); ?>
    </section>
    <section class="surface report-table">
        <div class="panel-title"><h2>Daftar transaksi</h2><p><?= e(decimalLabel($totals['count'])) ?> transaksi</p></div>
        <?php $this->partial('simple-table', ['items' => $rows, 'columns' => [
            'tanggal' => 'Tanggal', 'tipe' => 'Tipe', 'nama_kategori' => 'Kategori', 'sumber' => 'Sumber',
            'keterangan' => 'Keterangan', 'nominal' => 'Nominal',
        ]]); ?>
    </section>
<?php else: ?>
    <div class="metric-grid compact-metrics">
        <?php foreach ([
            ['Panen', 'jumlah_panen', 'butir', 'egg', 'earth', 0],
            ['Penerimaan pakan', 'berat_masuk', 'kg', 'boxes', 'info', 3],
            ['Pakan keluar', 'berat_keluar', 'kg', 'wheat', 'success', 3],
            ['Distribusi telur', 'jumlah_distribusi', 'butir', 'receipt-text', 'adjustment', 0],
        ] as [$label, $key, $unit, $symbol, $tone, $places]): ?>
            <?php $this->partial('metric', compact('label', 'symbol', 'tone') + [
                'value' => decimalLabel($totals[$key], $places) . ' ' . $unit,
            ]); ?>
        <?php endforeach ?>
    </div>
    <section class="surface report-table">
        <div class="panel-title"><h2>Rincian operasional harian</h2>
            <p><?= e(decimalLabel($totals['jumlah_mutasi'])) ?> mutasi tercatat pada periode ini.</p></div>
        <?php $this->partial('simple-table', ['items' => $rows, 'columns' => [
            'tanggal' => 'Tanggal', 'jumlah_panen' => 'Panen (butir)', 'berat_masuk' => 'Pakan masuk (kg)',
            'berat_keluar' => 'Pakan keluar (kg)', 'jumlah_distribusi' => 'Distribusi (butir)', 'jumlah_mutasi' => 'Mutasi',
        ]]); ?>
    </section>
<?php endif ?>
