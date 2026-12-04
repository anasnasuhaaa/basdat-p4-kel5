<?php

declare(strict_types=1);

namespace Farmtech\Services;

use Farmtech\Core\DateRange;

final class ProductionMetrics
{
    public function daily(
        string $from,
        string $to,
        array $populations,
        array $mutations,
        array $harvests,
        array $issues,
        array $layerIds,
    ): array {
        $result = [];
        $mutations = $this->group($mutations, 'id_populasi');
        $harvests = $this->group($harvests, 'tanggal');
        $issues = $this->group($issues, 'tanggal');
        $layerIds = array_fill_keys($layerIds, true);
        for ($day = $from; $day <= $to; $day = DateRange::shift($day, 1)) {
            $population = $initial = $layerPopulation = $layerInitial = 0;
            $layerCages = [];
            $otherCages = [];
            $inconsistent = false;
            foreach ($populations as $cohort) {
                if ($cohort['tanggal_masuk'] > $day) {
                    continue;
                }

                $count = (int) $cohort['jumlah_awal'];
                $living = $count;
                foreach ($mutations[$cohort['id_populasi']] ?? [] as $mutation) {
                    if ($mutation['tanggal'] <= $day && $mutation['jenis_mutasi'] !== 'PEMINDAHAN') {
                        $living -= (int) $mutation['jumlah'];
                    }
                }

                $inconsistent = $inconsistent || $living < 0;
                $population += $living;
                $initial += $count;
                if (isset($layerIds[$cohort['id_kategori_ternak']])) {
                    $layerPopulation += $living;
                    $layerInitial += $count;
                    $layerCages[$cohort['id_kandang']] = true;
                } else {
                    $otherCages[$cohort['id_kandang']] = true;
                }
            }
            $cages = array_diff_key($layerCages, $otherCages);
            $eggs = 0;
            $intactWeight = $issued = 0.0;
            $partial = $otherCages !== [];
            $recorded = false;
            foreach ($harvests[$day] ?? [] as $row) {
                if (!isset($cages[$row['id_kandang']])) {
                    $partial = true;
                    continue;
                }
                $recorded = true;
                $cracked = (int) ($row['jumlah_retak'] ?? 0);
                $eggs += (int) ($row['jumlah_utuh'] ?? 0) + $cracked;
                $intactWeight += (float) ($row['berat_utuh_kg'] ?? 0);
                $partial = $partial || $cracked > 0;
            }
            foreach ($issues[$day] ?? [] as $row) {
                if ($row['id_kandang'] === null || !isset($cages[$row['id_kandang']])) {
                    $partial = true;
                    continue;
                }
                $issued += (float) ($row['jumlah_kg'] ?? 0);
            }
            $result[] = [
                'tanggal' => $day, 'population' => $population, 'initial' => $initial,
                'layerPopulation' => $layerPopulation, 'layerInitial' => $layerInitial,
                'eggs' => $eggs, 'recorded' => $recorded, 'feedKg' => $issued, 'wholeWeightKg' => $intactWeight,
                'partial' => $partial, 'populationInconsistent' => $inconsistent,
                'hdp' => !$inconsistent && $layerPopulation > 0 ? $eggs / $layerPopulation * 100 : null,
                'hhp' => !$inconsistent && $layerInitial > 0 ? $eggs / $layerInitial * 100 : null,
                'fcr' => $intactWeight > 0 ? $issued / $intactWeight : null,
            ];
        }
        return $result;
    }

    private function group(array $rows, string $key): array
    {
        $result = [];
        foreach ($rows as $row) {
            $result[$row[$key]][] = $row;
        }
        return $result;
    }
}
