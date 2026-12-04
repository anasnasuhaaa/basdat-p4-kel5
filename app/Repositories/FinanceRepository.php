<?php

declare(strict_types=1);

namespace Farmtech\Repositories;

use Farmtech\Core\DateRange;
use PDO;

final class FinanceRepository
{
    public function totals(PDO $db, string $from = '', string $to = '', string $type = '', string $search = ''): array
    {
        $where = [];
        $values = [];
        foreach (['from' => [$from, '>='], 'to' => [$to, '<=']] as $key => [$date, $operator]) {
            if ($date !== '') {
                $where[] = "tanggal {$operator} :{$key}";
                $values[$key] = $date;
            }
        }
        if ($type !== '') {
            $where[] = 'tipe = :type';
            $values['type'] = $type;
        }
        if ($search !== '') {
            $where[] = "(nama_kategori ILIKE :category ESCAPE '!' OR keterangan ILIKE :note ESCAPE '!'
                OR p.sumber_pemasukan ILIKE :income_source ESCAPE '!' OR e.sumber_pengeluaran ILIKE :expense_source ESCAPE '!')";
            $escaped = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $values += ['category' => $escaped, 'note' => $escaped, 'income_source' => $escaped, 'expense_source' => $escaped];
        }
        $sql = <<<'SQL'
            SELECT coalesce(sum(nominal) FILTER (WHERE tipe = 'PEMASUKAN'), 0) AS income,
                   coalesce(sum(nominal) FILTER (WHERE tipe = 'PENGELUARAN'), 0) AS expense,
                   coalesce(sum(nominal_bertanda), 0) AS net,
                   count(*) AS count
            FROM public.v_buku_keuangan t
            LEFT JOIN public.pemasukan p USING (id_transaksi)
            LEFT JOIN public.pengeluaran e USING (id_transaksi)
            SQL;
        $statement = $db->prepare($sql . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where)));
        $statement->execute($values);
        return $statement->fetch();
    }

    public function daily(PDO $db, DateRange $range): array
    {
        $statement = $db->prepare(<<<'SQL'
            SELECT tanggal, coalesce(sum(nominal) FILTER (WHERE tipe = 'PEMASUKAN'), 0) AS income,
                            coalesce(sum(nominal) FILTER (WHERE tipe = 'PENGELUARAN'), 0) AS expense
            FROM public.v_buku_keuangan WHERE tanggal BETWEEN :from AND :to GROUP BY tanggal ORDER BY tanggal
            SQL);
        $statement->execute($range->parameters());
        $rows = [];
        foreach ($statement->fetchAll() as $row) {
            $rows[$row['tanggal']] = $row;
        }
        return $rows;
    }

    public function breakdown(PDO $db, DateRange $range): array
    {
        $statement = $db->prepare(<<<'SQL'
            SELECT nama_kategori, tipe, sum(nominal) AS nominal, count(*) AS jumlah
            FROM public.v_buku_keuangan WHERE tanggal BETWEEN :from AND :to
            GROUP BY id_kategori_keuangan, nama_kategori, tipe ORDER BY tipe, nama_kategori
            SQL);
        $statement->execute($range->parameters());
        return $statement->fetchAll();
    }

    public function ledger(PDO $db, DateRange $range): array
    {
        $statement = $db->prepare(<<<'SQL'
            SELECT t.tanggal, t.tipe, t.nama_kategori, t.nominal, t.keterangan,
                   coalesce(p.sumber_pemasukan, e.sumber_pengeluaran) AS sumber
            FROM public.v_buku_keuangan t
            LEFT JOIN public.pemasukan p USING (id_transaksi)
            LEFT JOIN public.pengeluaran e USING (id_transaksi)
            WHERE t.tanggal BETWEEN :from AND :to ORDER BY t.tanggal, t.id_transaksi
            SQL);
        $statement->execute($range->parameters());
        return $statement->fetchAll();
    }
}
