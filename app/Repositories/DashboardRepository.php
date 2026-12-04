<?php

declare(strict_types=1);

namespace Farmtech\Repositories;

use Farmtech\Core\DateRange;
use PDO;

final class DashboardRepository
{
    public function latestOperationalDate(PDO $db): ?string
    {
        return $db->query(<<<'SQL'
            SELECT max(tanggal) FROM (
                SELECT max(tanggal) AS tanggal FROM public.panen WHERE tanggal <= current_date
                UNION ALL SELECT max(tanggal) FROM public.pakan_masuk WHERE tanggal <= current_date
                UNION ALL SELECT max(tanggal) FROM public.pengeluaran_pakan WHERE tanggal <= current_date
                UNION ALL SELECT max(tanggal) FROM public.distribusi_telur WHERE tanggal <= current_date
                UNION ALL SELECT max(tanggal) FROM public.mutasi_populasi WHERE tanggal <= current_date
                UNION ALL SELECT max(tanggal_masuk) FROM public.populasi_ternak WHERE tanggal_masuk <= current_date
                UNION ALL SELECT max(tanggal) FROM public.mix_pakan WHERE tanggal <= current_date
            ) days
            SQL)->fetchColumn() ?: null;
    }

    public function sourceData(PDO $db, DateRange $range): array
    {
        return [
            'populations' => $this->rows($db,
                'SELECT id_populasi, id_kandang, id_kategori_ternak, tanggal_masuk, jumlah_awal
                 FROM public.populasi_ternak WHERE tanggal_masuk <= :to', ['to' => $range->to]),
            'mutations' => $this->rows($db,
                "SELECT id_populasi, tanggal, jenis_mutasi, jumlah FROM public.mutasi_populasi
                 WHERE tanggal <= :to AND jenis_mutasi <> 'PEMINDAHAN'", ['to' => $range->to]),
            'harvest' => $this->rows($db,
                'SELECT tanggal, id_kandang, jumlah_utuh, jumlah_retak, berat_utuh_kg
                 FROM public.panen WHERE tanggal BETWEEN :from AND :to', $range->parameters()),
            'issues' => $this->rows($db,
                'SELECT tanggal, id_kandang, jumlah_kg FROM public.pengeluaran_pakan WHERE tanggal BETWEEN :from AND :to',
                $range->parameters()),
            'layerIds' => $db->query("SELECT id_kategori_ternak FROM public.kategori_ternak WHERE nama_kategori = 'Ayam Petelur'")
                ->fetchAll(PDO::FETCH_COLUMN),
        ];
    }

    public function stock(PDO $db): array
    {
        return $db->query(<<<'SQL'
            SELECT (SELECT coalesce(sum(stok_kg), 0) FROM public.v_stok_pakan) AS feed,
                   (SELECT coalesce(sum(stok_telur), 0) FROM public.v_stok_telur) AS eggs
            SQL)->fetch();
    }

    public function activity(PDO $db, DateRange $range): array
    {
        return $this->rows($db, <<<'SQL'
            WITH activity AS (
                SELECT p.tanggal, p.created_at, p.id_panen AS id, 'Panen telur' AS type,
                       k.nama_kandang || ' · ' || (p.jumlah_utuh::bigint + p.jumlah_retak) || ' butir' AS description,
                       '/produksi-telur/panen' AS path, 'egg' AS icon
                FROM public.panen p JOIN public.kandang k USING (id_kandang)
                UNION ALL
                SELECT m.tanggal, m.created_at, m.id_populasi, 'Mutasi populasi',
                       initcap(m.jenis_mutasi) || ' · ' || m.jumlah || ' ekor', '/populasi/' || m.id_populasi, 'bird'
                FROM public.mutasi_populasi m
                UNION ALL
                SELECT e.tanggal, e.created_at, e.id_pakan_keluar, 'Pakan keluar', p.nama_pakan,
                       '/pakan/keluar', 'boxes'
                FROM public.pengeluaran_pakan e JOIN public.pakan p USING (id_pakan)
                UNION ALL
                SELECT e.tanggal, e.created_at, e.id_pakan_masuk, 'Pakan masuk', p.nama_pakan,
                       '/pakan/masuk', 'wheat'
                FROM public.pakan_masuk e JOIN public.pakan p USING (id_pakan)
                UNION ALL
                SELECT tanggal, created_at, id_distribusi, 'Distribusi telur', tujuan_pembeli,
                       '/produksi-telur/distribusi', 'receipt-text'
                FROM public.distribusi_telur
                UNION ALL
                SELECT tanggal, created_at, id_mix, 'Campuran pakan', nama_mix, '/pakan/campuran', 'layers'
                FROM public.mix_pakan
            )
            SELECT tanggal, type, description, path, icon FROM activity
            WHERE tanggal BETWEEN :from AND :to
            ORDER BY tanggal DESC, created_at DESC, type, id LIMIT 8
            SQL, $range->parameters());
    }

    private function rows(PDO $db, string $sql, array $values): array
    {
        $statement = $db->prepare($sql);
        $statement->execute($values);
        return $statement->fetchAll();
    }
}
