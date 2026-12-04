<?php

declare(strict_types=1);

namespace Farmtech\Controllers;

use Farmtech\Core\Request;
use Farmtech\Core\Response;
use Farmtech\Core\View;
use Farmtech\Services\AuthService;
use Farmtech\Services\DashboardService;

final class DashboardController
{
    public function __construct(
        private readonly DashboardService $service,
        private readonly AuthService $auth,
        private readonly View $view,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $user = $this->auth->user();
        $data = $this->service->overview($user, $request->query('period'), $request->query('from'), $request->query('to'));
        return $this->view->page('dashboard/index', [
            'title' => 'Dashboard', 'active' => 'dashboard', 'user' => $user, 'charts' => true,
        ] + $data);
    }
}
