<?php

declare(strict_types=1);

use Farmtech\Core\DateRange;
use Farmtech\Services\ProductionMetrics;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "LULUS: {$message}\n";
};

$day = '2026-09-01';
$metrics = new ProductionMetrics();
$flock = static fn (string $id, string $date, int $count, string $cage, string $category = 'layer'): array =>
    ['id_populasi' => $id, 'id_kategori_ternak' => $category, 'id_kandang' => $cage, 'tanggal_masuk' => $date, 'jumlah_awal' => $count];
$harvest = static fn (int $whole, int $cracked, string $weight, string $cage = 'one'): array =>
    ['tanggal' => '2026-09-01', 'id_kandang' => $cage, 'jumlah_utuh' => $whole, 'jumlah_retak' => $cracked, 'berat_utuh_kg' => $weight];
$mutation = static fn (int $count, string $date = '2026-09-01', string $kind = 'KEMATIAN'): array =>
    ['id_populasi' => 'a', 'tanggal' => $date, 'jenis_mutasi' => $kind, 'jumlah' => $count];
$issue = static fn (string $weight, ?string $cage = 'one'): array =>
    ['tanggal' => '2026-09-01', 'id_kandang' => $cage, 'jumlah_kg' => $weight];
$birds = [$flock('a', $day, 1000, 'one')];
$calculate = static fn (array $cohorts, array $mutations = [], array $harvests = [], array $issues = [], string $until = '2026-09-01'): array =>
    $metrics->daily($day, $until, $cohorts, $mutations, $harvests, $issues, ['layer']);

$result = $calculate($birds, [], [$harvest(900, 0, '60')], [$issue('120')])[0];
$assert($result['hdp'] === 90.0 && $result['fcr'] == 2.0, 'HDP memakai ternak hidup; FCR estimasi 120 kg / 60 kg');
$result = $calculate($birds, [$mutation(100), $mutation(50, $day, 'PEMINDAHAN')], [$harvest(810, 0, '60')])[0];
$assert($result['hdp'] === 90.0 && $result['hhp'] === 81.0 && $result['population'] === 900, 'HHP demo memakai jumlah awal dan pemindahan tidak mengurangi populasi');
$result = $calculate($birds)[0];
$assert($result['fcr'] === null && $result['recorded'] === false, 'FCR dengan berat telur nol tidak tersedia');
$assert($calculate([], [], [$harvest(50, 0, '10')])[0]['hdp'] === null, 'HDP tidak tersedia tanpa penyebut');
$result = $calculate([$birds[0], $flock('b', $day, 20, 'two', 'broiler')], [],
    [$harvest(80, 10, '5'), $harvest(30, 0, '2', 'two')], [$issue('10'), $issue('2', null)])[0];
$assert($result['eggs'] === 90 && $result['layerPopulation'] === 1000 && $result['fcr'] == 2.0 && $result['partial'],
    'Ayam nonpetelur dan pakan tanpa kandang dikecualikan; telur retak menandai data parsial');
$result = $calculate([$birds[0], $flock('b', $day, 20, 'one', 'broiler')], [], [$harvest(90, 0, '5')], [$issue('10')])[0];
$assert($result['eggs'] === 0 && $result['fcr'] === null && $result['partial'], 'Kandang dengan kategori campuran dikecualikan');
$days = $calculate([$flock('a', $day, 100, 'one'), $flock('b', '2026-09-15', 100, 'two')],
    [$mutation(20, '2026-09-20')], [], [], '2026-09-30');
$assert(count($days) === 30 && $days[0]['layerPopulation'] === 100 && $days[14]['layerPopulation'] === 200
    && $days[19]['layerPopulation'] === 180 && $days[19]['layerInitial'] === 200 && $days[19]['hdp'] == 0,
    'Kohort masuk dan mutasi diterapkan pada tanggalnya dalam rentang inklusif');
$result = $calculate([$flock('a', $day, 10, 'one')], [$mutation(11)])[0];
$assert($result['populationInconsistent'] && $result['hdp'] === null && $result['hhp'] === null, 'Populasi negatif menyembunyikan HDP dan HHP');
$today = '2026-09-30';
$assert(DateRange::resolve('7', today: $today)->from === '2026-09-24', 'Periode tujuh hari inklusif');
foreach ([['2026-09-05', '2026-09-01'], ['2026-09-29', '2026-10-01'], ['2026-01-01', '2026-09-30'], ['2026-02-30', '2026-09-30']] as [$from, $to]) {
    $assert(DateRange::resolve('custom', $from, $to, today: $today)->invalid, "Periode {$from} sampai {$to} ditolak");
}
