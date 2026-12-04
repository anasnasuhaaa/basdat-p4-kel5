<?php

declare(strict_types=1);

namespace Farmtech\Repositories;

use Farmtech\Core\DateRange;
use PDO;

final class ReportRepository
{
    public function operations(PDO $db, DateRange $range): array
    {
        $statement = $db->prepare(<<<'SQL'
            WITH period AS (SELECT CAST(:from AS date) AS first_day, CAST(:to AS date) AS last_day),
            events AS (
                SELECT tanggal, 'panen' AS kind, jumlah_utuh::numeric + jumlah_retak AS quantity
                FROM public.panen, period WHERE tanggal BETWEEN first_day AND last_day
                UNION ALL
                SELECT tanggal, 'masuk', berat_kg FROM public.pakan_masuk, period WHERE tanggal BETWEEN first_day AND last_day
                UNION ALL
                SELECT tanggal, 'keluar', jumlah_kg FROM public.pengeluaran_pakan, period WHERE tanggal BETWEEN first_day AND last_day
                UNION ALL
                SELECT t.tanggal, 'distribusi', d.jumlah_telur FROM public.distribusi_telur t
                JOIN public.detail_distribusi d USING (id_distribusi), period WHERE t.tanggal BETWEEN first_day AND last_day
                UNION ALL
                SELECT tanggal, 'mutasi', jumlah FROM public.mutasi_populasi, period WHERE tanggal BETWEEN first_day AND last_day
            )
            SELECT tanggal, coalesce(sum(quantity) FILTER (WHERE kind = 'panen'), 0) AS jumlah_panen,
                   coalesce(sum(quantity) FILTER (WHERE kind = 'masuk'), 0) AS berat_masuk,
                   coalesce(sum(quantity) FILTER (WHERE kind = 'keluar'), 0) AS berat_keluar,
                   coalesce(sum(quantity) FILTER (WHERE kind = 'distribusi'), 0) AS jumlah_distribusi,
                   count(*) FILTER (WHERE kind = 'mutasi') AS jumlah_mutasi
            FROM events GROUP BY GROUPING SETS ((tanggal), ()) ORDER BY tanggal DESC NULLS FIRST
            SQL);
        $statement->execute($range->parameters());
        $rows = $statement->fetchAll();
        return ['totals' => array_shift($rows), 'rows' => $rows];
    }
}
