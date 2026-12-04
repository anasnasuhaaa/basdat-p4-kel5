<?php

declare(strict_types=1);

namespace Farmtech\Services;

use Farmtech\Core\DatabaseContext;
use Farmtech\Core\DateRange;
use Farmtech\Repositories\DashboardRepository;
use Farmtech\Repositories\FinanceRepository;
use PDO;

final class DashboardService
{
    public function __construct(
        private readonly DatabaseContext $database,
        private readonly DashboardRepository $repository,
        private readonly FinanceRepository $finance,
        private readonly ProductionMetrics $metrics,
    ) {
    }

    public function overview(array $user, string $period, string $from, string $to): array
    {
        return $this->database->forUser($user['id_pengguna'], function (PDO $db) use ($user, $period, $from, $to): array {
            $latest = $this->repository->latestOperationalDate($db);
            $today = date('Y-m-d');
            if ($period === '') {
                $period = $latest !== null && $latest < DateRange::shift($today, -29) ? 'recent' : '30';
            }
            $range = DateRange::resolve($period, $from, $to, latestRecord: $latest);
            $source = $this->repository->sourceData($db, $range);
            $days = $this->metrics->daily($range->from, $range->to, $source['populations'], $source['mutations'],
                $source['harvest'], $source['issues'], $source['layerIds']);
            $financial = $user['role'] === 'ABK' ? null : [
                'totals' => $this->finance->totals($db, $range->from, $range->to),
                'running' => $this->finance->totals($db, to: $range->to)['net'],
                'daily' => $this->finance->daily($db, $range),
            ];
            return [
                'range' => $range, 'days' => $days, 'last' => $days[array_key_last($days)],
                'stock' => $this->repository->stock($db), 'activity' => $this->repository->activity($db, $range),
                'financial' => $financial, 'latestRecord' => $latest,
            ];
        });
    }
}
