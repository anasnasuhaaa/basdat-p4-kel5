<?php

declare(strict_types=1);

namespace Farmtech\Repositories;

use PDO;

final class SectionRepository
{
    public const PAGE_SIZE = 15;

    public function overview(PDO $db, string $module): array
    {
        return match ($module) {
            'populasi' => [
                ['label' => 'Populasi aktif', 'symbol' => 'bird', 'value' => decimalLabel($db->query(
                    'SELECT coalesce(sum(jumlah_aktif), 0) FROM public.v_populasi_aktif',
                )->fetchColumn()) . ' ekor', 'tone' => 'success'],
                ['label' => 'Kandang terdaftar', 'symbol' => 'warehouse', 'value' => decimalLabel($db->query(
                    'SELECT count(*) FROM public.kandang',
                )->fetchColumn())],
            ],
            'pakan' => [
                ['label' => 'Stok pakan saat ini', 'symbol' => 'wheat', 'value' => decimalLabel($db->query(
                    'SELECT coalesce(sum(stok_kg), 0) FROM public.v_stok_pakan',
                )->fetchColumn(), 3) . ' kg', 'tone' => 'earth'],
                ['label' => 'Jenis pakan', 'symbol' => 'boxes', 'value' => decimalLabel($db->query(
                    'SELECT count(*) FROM public.pakan',
                )->fetchColumn())],
            ],
            'produksi-telur' => [
                ['label' => 'Stok telur saat ini', 'symbol' => 'egg', 'value' => decimalLabel($db->query(
                    'SELECT coalesce(sum(stok_telur), 0) FROM public.v_stok_telur',
                )->fetchColumn()) . ' butir', 'tone' => 'earth'],
                ['label' => 'Panen menunggu sortir', 'symbol' => 'layers', 'value' => decimalLabel($db->query(
                    'SELECT count(*) FROM public.panen p WHERE jumlah_utuh + jumlah_retak > 0
                     AND NOT EXISTS (SELECT 1 FROM public.detail_sortir s WHERE s.id_panen = p.id_panen)',
                )->fetchColumn()), 'tone' => 'warning'],
            ],
            default => [],
        };
    }

    public function page(PDO $db, array $section, array $filters): array
    {
        $parameters = [];
        $where = [];
        if ($filters['q'] !== '') {
            $whereSearch = [];
            foreach ($section['search'] as $index => $column) {
                $key = 'q' . $index;
                $whereSearch[] = $column . " ILIKE :" . $key . " ESCAPE '!'";
                $parameters[$key] = '%' . strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            }
            $where[] = '(' . implode(' OR ', $whereSearch) . ')';
        }
        if (isset($section['date'])) {
            foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
                if ($filters[$key] !== '') {
                    $where[] = 't.' . $section['date'] . " {$operator} :{$key}";
                    $parameters[$key] = $filters[$key];
                }
            }
        }
        if ($filters['filter'] !== '' && isset($section['filter'])) {
            $where[] = 't.' . $section['filter'][0] . ' = :filter';
            $parameters['filter'] = $filters['filter'];
        }
        $from = $section['from'] ?? 'public.' . $section['master'] . ' t';
        $source = ' FROM ' . $from . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));
        $count = $db->prepare('SELECT count(*)' . $source);
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($filters['page'], $pages);
        $select = implode(', ', ['t.*', ...($section['extra'] ?? [])]);
        $order = $section['order'] ?? 't.' . $section['date'] . ' DESC';
        $items = $db->prepare('SELECT ' . $select . $source . ' ORDER BY ' . $order . ', t.' . $section['id']
            . ' LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . (($page - 1) * self::PAGE_SIZE));
        $items->execute($parameters);

        return ['rows' => $items->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function options(PDO $db, string $source): array
    {
        $sql = match ($source) {
            'kandang' => 'SELECT id_kandang AS id, nama_kandang AS label FROM public.kandang',
            'kategori_ternak' => 'SELECT id_kategori_ternak AS id, nama_kategori AS label FROM public.kategori_ternak',
            'pakan' => 'SELECT id_pakan AS id, nama_pakan AS label FROM public.pakan',
            'pakan_hasil' => "SELECT id_pakan AS id, nama_pakan AS label FROM public.pakan WHERE jenis_pakan = 'HASIL_CAMPURAN'",
            'kategori_telur' => 'SELECT id_kategori_telur AS id, nama_kategori AS label FROM public.kategori_telur',
            'kategori_keuangan' => 'SELECT id_kategori_keuangan AS id, nama_kategori AS label, tipe AS option_type FROM public.kategori_keuangan',
            'panen_belum_disortir' => "SELECT p.id_panen AS id,
                to_char(p.tanggal, 'YYYY-MM-DD') || ' · ' || k.nama_kandang || ' · ' || (p.jumlah_utuh + p.jumlah_retak) || ' butir' AS label
                FROM public.panen p JOIN public.kandang k USING (id_kandang)
                WHERE p.jumlah_utuh + p.jumlah_retak > 0
                  AND NOT EXISTS (SELECT 1 FROM public.detail_sortir s WHERE s.id_panen = p.id_panen)",
        };
        return $db->query($sql . ' ORDER BY label, id')->fetchAll();
    }

    public function details(PDO $db, array $section, array $rows): array
    {
        if (!isset($section['details']) || $rows === []) {
            return [];
        }
        [$parent, $from, $columns] = $section['details'];
        $ids = array_column($rows, $section['id']);
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $select = [$parent . ' AS parent_id'];
        foreach (array_keys($columns) as $column) {
            $select[] = $column;
        }
        $statement = $db->prepare('SELECT ' . implode(', ', $select) . ' FROM ' . $from
            . ' WHERE ' . $parent . ' IN (' . $placeholders . ') ORDER BY ' . $parent . ', d.no_detail');
        $statement->execute($ids);
        $grouped = [];
        foreach ($statement->fetchAll() as $item) {
            $grouped[$item['parent_id']][] = $item;
        }
        return $grouped;
    }

    public function call(PDO $db, string $function, array $parameters): mixed
    {
        $arguments = implode(', ', array_fill(0, count($parameters), '?'));
        $statement = $db->prepare('SELECT public.' . $function . '(' . $arguments . ')');
        $statement->execute($parameters);
        return $statement->fetchColumn();
    }

    public function saveMaster(PDO $db, array $section, string $action, ?string $id, array $values): bool
    {
        $table = 'public.' . $section['master'];
        $key = $section['id'];
        if ($action === 'delete') {
            $statement = $db->prepare('DELETE FROM ' . $table . ' WHERE ' . $key . ' = :id');
            $statement->execute(['id' => $id]);
            return $statement->rowCount() === 1;
        }

        $fields = array_keys($section['fields']);
        if ($action === 'edit') {
            $assignments = array_map(static fn (string $field): string => $field . ' = :' . $field, $fields);
            $statement = $db->prepare('UPDATE ' . $table . ' SET ' . implode(', ', $assignments) . ' WHERE ' . $key . ' = :id');
            $values['id'] = $id;
        } else {
            $statement = $db->prepare('INSERT INTO ' . $table . ' (' . implode(', ', $fields) . ') VALUES (:' . implode(', :', $fields) . ')');
        }
        $statement->execute($values);
        return $statement->rowCount() === 1;
    }
}
