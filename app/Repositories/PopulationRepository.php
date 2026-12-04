<?php

declare(strict_types=1);

namespace Farmtech\Repositories;

use PDO;

final class PopulationRepository
{
    public function cohort(PDO $db, string $id): ?array
    {
        $statement = $db->prepare(<<<'SQL'
            SELECT p.*, k.nama_kandang, t.nama_kategori
            FROM public.v_populasi_aktif p JOIN public.kandang k USING (id_kandang)
            JOIN public.kategori_ternak t USING (id_kategori_ternak)
            WHERE p.id_populasi = :id
            SQL);
        $statement->execute(['id' => $id]);
        return $statement->fetch() ?: null;
    }

    public function mutations(PDO $db, string $id, int $page): array
    {
        $count = $db->prepare('SELECT count(*) FROM public.mutasi_populasi WHERE id_populasi = :id');
        $count->execute(['id' => $id]);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / SectionRepository::PAGE_SIZE));
        $page = min($pages, $page);
        $statement = $db->prepare('SELECT * FROM public.mutasi_populasi WHERE id_populasi = :id
            ORDER BY tanggal DESC, no_mutasi DESC LIMIT ' . SectionRepository::PAGE_SIZE . ' OFFSET '
            . (($page - 1) * SectionRepository::PAGE_SIZE));
        $statement->execute(['id' => $id]);
        return ['rows' => $statement->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }
}
