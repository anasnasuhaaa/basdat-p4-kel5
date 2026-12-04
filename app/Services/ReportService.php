<?php

declare(strict_types=1);

namespace Farmtech\Services;

use Farmtech\Core\DatabaseContext;
use Farmtech\Core\DateRange;
use Farmtech\Core\HttpException;
use Farmtech\Repositories\DashboardRepository;
use Farmtech\Repositories\FinanceRepository;
use Farmtech\Repositories\ReportRepository;
use PDO;

final class ReportService
{
    public function __construct(
        private readonly DatabaseContext $database,
        private readonly DashboardRepository $dashboard,
        private readonly FinanceRepository $finance,
        private readonly ReportRepository $reports,
    ) {
    }

    public function report(array $user, bool $financial, string $period, string $from, string $to): array
    {
        if ($financial && $user['role'] === 'ABK') {
            throw new HttpException(403, 'Peran Anda tidak memiliki akses ke laporan keuangan.');
        }
        return $this->database->forUser($user['id_pengguna'], function (PDO $db) use ($financial, $period, $from, $to): array {
            $latest = $financial ? null : $this->dashboard->latestOperationalDate($db);
            $range = DateRange::resolve($period, $from, $to, 3660, latestRecord: $latest);
            $view = ['range' => $range, 'latestRecord' => $latest];
            if ($financial) {
                return $view + [
                    'totals' => $this->finance->totals($db, $range->from, $range->to),
                    'breakdown' => $this->finance->breakdown($db, $range),
                    'rows' => $this->finance->ledger($db, $range),
                ];
            }
            return $view + $this->reports->operations($db, $range);
        });
    }
}
