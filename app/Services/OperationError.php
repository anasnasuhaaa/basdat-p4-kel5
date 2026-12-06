<?php

declare(strict_types=1);

namespace Farmtech\Services;

use PDOException;
use RuntimeException;

final class OperationError extends RuntimeException
{
    public function __construct(string $message, public readonly array $errors = [], public readonly array $detailErrors = [])
    {
        parent::__construct($message);
    }

    public static function fromDatabase(PDOException $error): self
    {
        $message = (string) ($error->errorInfo[2] ?? '');
        return new self(match ((string) $error->getCode()) {
            '23503' => 'Data rujukan tidak tersedia atau masih dipakai oleh transaksi lain.',
            '23505' => 'Data dengan nilai yang sama sudah tercatat.',
            '23514', '22003' => 'Nilai di luar batas yang diizinkan.',
            '42501' => 'Peran Anda tidak memiliki izin untuk operasi ini.',
            'P0001' => self::businessMessage($message),
            default => 'Penyimpanan gagal. Periksa data lalu coba lagi.',
        });
    }

    private static function businessMessage(string $message): string
    {
        foreach ([
            'Stok pakan tidak mencukupi', 'Stok telur tidak mencukupi', 'Panen sudah disortir',
            'Jumlah sortir harus sama dengan jumlah panen', 'Populasi aktif tidak mencukupi atau tanggal tidak valid',
            'Catat mutasi PEMINDAHAN terlebih dahulu', 'Batalkan transaksi operasional sumber terlebih dahulu',
            'Kategori keuangan tidak sesuai', 'Pakan hasil harus bertipe HASIL_CAMPURAN',
            'Kategori Pembelian Pakan belum tersedia', 'Kategori Penjualan Telur belum tersedia',
            'Kategori Pemasukan Lainnya belum tersedia', 'Administrator tidak dapat mencabut aksesnya sendiri',
            'Pakan masuk tidak ditemukan', 'Pakan keluar tidak ditemukan',
            'Data pakan masuk tidak valid', 'Data pengeluaran pakan tidak valid',
        ] as $businessRule) {
            if (str_contains($message, $businessRule)) {
                return $businessRule . '.';
            }
        }
        return 'Penyimpanan gagal. Periksa data lalu coba lagi.';
    }
}
