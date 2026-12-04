<?php

declare(strict_types=1);

namespace Farmtech\Controllers;

use Farmtech\Core\Request;
use Farmtech\Core\Response;
use Farmtech\Core\View;
use Farmtech\Services\AuthService;
use Farmtech\Services\ReportService;

final class ReportController
{
    public function __construct(
        private readonly ReportService $service,
        private readonly AuthService $auth,
        private readonly View $view,
    ) {
    }

    public function page(Request $request, bool $financial): Response
    {
        $user = $this->auth->user();
        $data = $this->service->report($user, $financial, $request->query('period'), $request->query('from'), $request->query('to'));
        return $this->view->page('reports/index', [
            'title' => $financial ? 'Laporan keuangan' : 'Laporan operasional', 'active' => 'laporan',
            'user' => $user, 'financial' => $financial, 'path' => $financial ? '/laporan/keuangan' : '/laporan',
        ] + $data);
    }
}
