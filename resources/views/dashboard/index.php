<?php
$rate = static fn (?float $value, string $suffix = ''): string => $value === null
    ? '—' : rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',') . $suffix;
$window = dateLabel($range->from) . ' – ' . dateLabel($range->to);
$asOf = dateLabel($range->to);
$labels = array_map(static function (array $day): string {
    return implode(' ', array_slice(explode(' ', dateLabel($day['tanggal'])), 0, 2));
}, $days);
$hasPopulation = $last['initial'] > 0;
$hasHarvest = in_array(true, array_column($days, 'recorded'), true);
$eggTotal = array_sum(array_column($days, 'eggs'));
$currentMetrics = [
    ['label' => 'Populasi aktif', 'value' => $hasPopulation ? decimalLabel($last['population']) . ' ekor' : '—',
        'detail' => 'Seluruh kategori · ' . $asOf, 'symbol' => 'bird', 'tone' => 'info'],
    ['label' => 'Panen petelur', 'value' => $hasHarvest ? decimalLabel($eggTotal) . ' butir' : '—',
        'detail' => 'Utuh dan retak pada periode ini', 'symbol' => 'egg', 'tone' => 'earth'],
    ['label' => 'Stok pakan', 'value' => decimalLabel($stock['feed'], 3) . ' kg',
        'detail' => 'Stok gudang saat ini', 'symbol' => 'wheat', 'tone' => 'success'],
    ['label' => 'Stok telur', 'value' => decimalLabel($stock['eggs']) . ' butir',
        'detail' => 'Telur tersortir saat ini', 'symbol' => 'boxes', 'tone' => 'adjustment'],
];
$rateCards = [
    ['label' => 'HDP harian', 'value' => $rate($last['hdp'], '%'), 'symbol' => 'percent', 'tone' => 'adjustment',
        'detail' => 'Butir per petelur hidup'],
    ['label' => 'HHP harian demo', 'value' => $rate($last['hhp'], '%'), 'symbol' => 'bird', 'tone' => 'info',
        'detail' => 'Butir per jumlah awal kohort'],
    ['label' => 'FCR Estimasi', 'value' => $rate($last['fcr']), 'symbol' => 'gauge', 'tone' => 'success',
        'detail' => 'Kg pakan keluar per kg telur utuh'],
];
?>
<header class="page-heading">
    <h1>Dashboard</h1>
    <p>Ringkasan operasional peternakan · <?= e($window) ?></p>
</header>
<?php $this->partial('period-filter', ['path' => '/dashboard', 'range' => $range, 'latestRecord' => $latestRecord]); ?>
<div class="metric-grid dashboard-metrics">
    <?php foreach ($currentMetrics as $metric): $this->partial('metric', $metric); endforeach ?>
</div>
<div class="dashboard-grid">
    <?php $this->partial('chart', [
        'title' => 'Tren populasi', 'description' => 'Ternak aktif pada akhir hari.', 'labels' => $labels, 'unit' => 'ekor',
        'series' => $hasPopulation ? [['label' => 'Populasi aktif', 'values' => array_column($days, 'population'),
            'color' => 'blue', 'type' => 'line']] : [],
    ]); ?>
    <?php $this->partial('chart', [
        'title' => 'Produksi telur', 'description' => 'Panen utuh dan retak dari kandang petelur.', 'labels' => $labels, 'unit' => 'butir',
        'series' => $hasHarvest ? [['label' => 'Panen', 'values' => array_map(
            static fn (array $day): ?int => $day['recorded'] ? $day['eggs'] : null, $days), 'color' => 'earth', 'type' => 'bar']] : [],
    ]); ?>
</div>
<section aria-labelledby="rate-heading" class="dashboard-section">
    <div class="section-heading"><h2 id="rate-heading">Indikator produksi</h2><span><?= e($asOf) ?></span></div>
    <?php if ($last['populationInconsistent']): ?>
        <div class="alert alert-warning" role="status">Populasi tercatat tidak konsisten. HDP dan HHP disembunyikan.</div>
    <?php elseif ($last['partial']): ?>
        <div class="alert alert-warning" role="status">Data parsial. Indikator hanya mencakup kandang petelur yang memenuhi syarat. Berat telur retak belum tercatat.</div>
    <?php endif ?>
    <div class="metric-grid rate-metrics">
        <?php foreach ($rateCards as $metric): $this->partial('metric', $metric); endforeach ?>
    </div>
    <div class="dashboard-grid">
        <?php $this->partial('chart', [
            'title' => 'HDP dan HHP harian', 'description' => 'Persentase produksi petelur per hari.', 'labels' => $labels, 'unit' => '%',
            'series' => array_filter(array_column($days, 'hdp'), static fn ($item) => $item !== null) ? [
                ['label' => 'HDP', 'values' => array_column($days, 'hdp'), 'color' => 'blue', 'type' => 'line'],
                ['label' => 'HHP demo', 'values' => array_column($days, 'hhp'), 'color' => 'violet', 'type' => 'line'],
            ] : [],
        ]); ?>
        <?php $this->partial('chart', [
            'title' => 'FCR Estimasi harian', 'description' => 'Pakan yang dikeluarkan dibagi massa telur utuh.', 'labels' => $labels, 'unit' => 'kg/kg',
            'series' => array_filter(array_column($days, 'fcr'), static fn ($item) => $item !== null) ? [
                ['label' => 'FCR Estimasi', 'values' => array_column($days, 'fcr'), 'color' => 'green', 'type' => 'line'],
            ] : [],
        ]); ?>
    </div>
</section>
<?php if ($financial !== null): ?>
    <section class="dashboard-section" aria-labelledby="finance-heading">
        <div class="section-heading">
            <h2 id="finance-heading">Ringkasan keuangan</h2>
            <a href="<?= e(pathWithQuery('/laporan/keuangan', ['period' => 'custom'] + $range->parameters())) ?>">Lihat laporan <?= icon('arrow-up-right') ?></a>
        </div>
        <?php $this->partial('finance-totals', ['totals' => $financial['totals'], 'running' => $financial['running']]); ?>
        <?php
        $cashValues = [];
        foreach (['income', 'expense'] as $type) {
            $cashValues[$type] = array_map(
                static fn (array $day): string => $financial['daily'][$day['tanggal']][$type] ?? '0',
                $days,
            );
        }
        $cashSafe = !array_filter([...$cashValues['income'], ...$cashValues['expense']],
            static fn (string $amount): bool => strlen(explode('.', $amount, 2)[0]) > 13);
        $this->partial('chart', [
            'title' => 'Arus kas harian', 'description' => 'Pemasukan dan pengeluaran selama periode terpilih.',
            'labels' => $labels, 'unit' => 'Rp', 'emptyMessage' => $cashSafe
                ? 'Belum ada transaksi pada periode ini.' : 'Nilai transaksi tersedia dalam tabel rincian harian.',
            'series' => $cashSafe && $financial['daily'] !== [] ? [
                ['label' => 'Pemasukan', 'values' => $cashValues['income'], 'color' => 'green', 'type' => 'bar'],
                ['label' => 'Pengeluaran', 'values' => $cashValues['expense'], 'color' => 'earth', 'type' => 'bar'],
            ] : [],
        ]);
        ?>
    </section>
<?php endif ?>
<section class="surface dashboard-section" aria-labelledby="activity-heading">
    <div class="panel-title"><h2 id="activity-heading">Aktivitas terkini</h2><p><?= e($window) ?></p></div>
    <?php if ($activity === []): ?>
        <?php $this->partial('empty', ['symbol' => 'history', 'heading' => 'Belum ada aktivitas', 'message' => 'Pilih periode lain untuk melihat catatan operasional.']); ?>
    <?php else: ?>
        <ul class="activity-list">
            <?php foreach ($activity as $item): ?>
                <li><span class="metric-icon tone-info"><?= icon($item['icon']) ?></span>
                    <div><a href="<?= e($item['path']) ?>"><?= e($item['type']) ?></a><p><?= e($item['description']) ?></p></div>
                    <time datetime="<?= e($item['tanggal']) ?>"><?= e(dateLabel($item['tanggal'])) ?></time>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>
<details class="surface dashboard-section">
    <summary class="panel-title">Rincian harian <span class="text-body-secondary ms-2"><?= e(count($days)) ?> hari</span></summary>
    <div class="table-responsive">
        <table class="table farm-table">
            <thead><tr>
                <?php foreach (['Tanggal', 'Populasi (ekor)', 'Panen (butir)', 'Pakan keluar (kg)', 'HDP', 'HHP demo', 'FCR Estimasi',
                    ...($financial === null ? [] : ['Pemasukan', 'Pengeluaran'])] as $label): ?>
                    <th scope="col"><?= e($label) ?></th>
                <?php endforeach ?>
            </tr></thead>
            <tbody>
            <?php foreach ($days as $day): ?>
                <tr>
                    <th scope="row"><?= e(dateLabel($day['tanggal'])) ?></th>
                    <td><?= e(decimalLabel($day['population'])) ?></td>
                    <td><?= $day['recorded'] ? e(decimalLabel($day['eggs'])) : '—' ?></td>
                    <td><?= e(decimalLabel(number_format($day['feedKg'], 3, '.', ''), 3)) ?></td>
                    <td><?= e($rate($day['hdp'], '%')) ?></td>
                    <td><?= e($rate($day['hhp'], '%')) ?></td>
                    <td><?= e($rate($day['fcr'])) ?></td>
                    <?php if ($financial !== null): ?>
                        <td><?= e(rupiah($financial['daily'][$day['tanggal']]['income'] ?? '0')) ?></td>
                        <td><?= e(rupiah($financial['daily'][$day['tanggal']]['expense'] ?? '0')) ?></td>
                    <?php endif ?>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</details>
