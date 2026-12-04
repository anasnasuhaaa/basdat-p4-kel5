<?php

declare(strict_types=1);

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icon(string $name): string
{
    if (preg_match('/^[a-z][a-z0-9-]*$/D', $name) !== 1) {
        return '';
    }
    $path = dirname(__DIR__) . '/public/assets/vendor/lucide/' . $name . '.svg';
    return is_file($path) ? str_replace('<svg', '<svg aria-hidden="true" focusable="false"', file_get_contents($path)) : '';
}

function pathWithQuery(string $path, array $query): string
{
    $query = array_filter($query, static fn ($value): bool => $value !== '' && $value !== null);
    return $path . ($query === [] ? '' : '?' . http_build_query($query));
}

function dateLabel(string $value): string
{
    if (!Farmtech\Core\Validator::date($value)) {
        return '—';
    }
    [$year, $month, $day] = explode('-', $value);
    $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return (int) $day . ' ' . $months[(int) $month] . ' ' . $year;
}

function decimalLabel(string|int|float $value, int $places = 0, bool $fixed = false): string
{
    $parts = explode('.', (string) $value, 2);
    $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $parts[0]);
    $fraction = substr($parts[1] ?? '', 0, $places);
    $fraction = $fixed ? str_pad($fraction, $places, '0') : rtrim($fraction, '0');
    return $whole . ($fraction === '' ? '' : ',' . $fraction);
}

function rupiah(string|int $value): string
{
    return 'Rp ' . decimalLabel($value, 2);
}

function displayCell(string $column, mixed $value): string
{
    $column = substr($column, (strrpos($column, '.') ?: -1) + 1);
    if ($value === null || $value === '') {
        return '<span class="text-body-secondary">—</span>';
    }
    $statuses = [
        'BAHAN_BAKU' => ['Bahan baku', 'earth'], 'PAKAN_JADI' => ['Pakan jadi', 'info'],
        'HASIL_CAMPURAN' => ['Hasil campuran', 'adjustment'], 'KEMATIAN' => ['Kematian', 'danger'],
        'PENJUALAN' => ['Penjualan', 'success'], 'AFKIR' => ['Afkir', 'warning'],
        'PEMINDAHAN' => ['Pemindahan', 'info'], 'DISORTIR' => ['Disortir', 'success'],
        'MENUNGGU_SORTIR' => ['Menunggu sortir', 'warning'], 'PEMASUKAN' => ['Pemasukan', 'success'],
        'PENGELUARAN' => ['Pengeluaran', 'earth'], 'AKTIF' => ['Aktif', 'success'], 'NONAKTIF' => ['Nonaktif', 'neutral'],
    ];
    if (in_array($column, ['status', 'status_akun', 'jenis_pakan', 'jenis_mutasi', 'tipe'], true) && isset($statuses[$value])) {
        [$label, $tone] = $statuses[$value];
        return '<span class="status-badge tone-' . $tone . '">' . e($label) . '</span>';
    }
    if (str_starts_with($column, 'tanggal')) {
        return e(dateLabel((string) $value));
    }
    if (preg_match('/harga|biaya|nominal|subtotal/', $column) && is_numeric($value)) {
        return e(rupiah((string) $value));
    }
    if (preg_match('/^(jumlah|berat|stok|total_berat|usia)/', $column) && is_numeric($value)) {
        return e(decimalLabel($value, 3));
    }
    return e($value);
}
