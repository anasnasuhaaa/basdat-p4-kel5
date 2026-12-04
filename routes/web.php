<?php

declare(strict_types=1);

use Farmtech\Core\Request;
use Farmtech\Core\Response;

$router->add('GET', '/', static fn (): Response => Response::redirect('/dashboard'));
$router->add('GET', '/login', $authController->form(...));
$router->add('POST', '/login', $authController->login(...), $csrfProtected);
if ($config['demoLogin']) {
    $router->add('POST', '/login/demo', $authController->loginDemo(...), $csrfProtected);
}
$router->add('POST', '/logout', $authController->logout(...), $authenticated, $csrfProtected);
$router->add('GET', '/dashboard', $dashboardController, $authenticated, $roles('operational'));
$router->add('GET', '/pemasukan', static fn (): Response => $incomeController->page(), $authenticated, $roles('otherIncome'));
$router->add('POST', '/pemasukan', $incomeController->save(...), $authenticated, $roles('otherIncome'), $csrfProtected);
$router->add('GET', '/laporan', static fn (Request $request): Response => $reportController->page($request, false),
    $authenticated, $roles('operational'));
$router->add('GET', '/laporan/keuangan', static fn (Request $request): Response => $reportController->page($request, true),
    $authenticated, $roles('finance'));
$router->add('GET', '/keuangan/laporan', static fn (Request $request): Response => $reportController->page($request, true),
    $authenticated, $roles('finance'));
$router->add('GET', '/pengaturan', $settingsController->profile(...), $authenticated, $roles('operational'));
$router->add('GET', '/pengguna', $settingsController->accounts(...), $authenticated, $roles('admin'));
$router->add('POST', '/pengguna', $settingsController->saveUser(...), $authenticated, $roles('admin'), $csrfProtected);

foreach ($catalog as $module => $moduleConfig) {
    $group = $moduleConfig['permission'] ?? 'operational';
    $first = array_key_first($moduleConfig['tabs']);
    $router->add('GET', '/' . $module, static fn (): Response => Response::redirect('/' . $module . '/' . $first), $authenticated, $roles($group));
    foreach ($moduleConfig['tabs'] as $slug => $section) {
        $path = '/' . $module . '/' . $slug;
        $router->add('GET', $path, static fn (Request $request): Response => $sectionController->page($request, $module, $slug),
            $authenticated, $roles($group));
        if (isset($section['fields'])) {
            $writeGroup = isset($section['master']) || !empty($section['adminOnly']) ? 'admin' : 'writeOperations';
            $router->add('POST', $path, static fn (Request $request): Response => $sectionController->save($request, $module, $slug),
                $authenticated, $roles($writeGroup), $csrfProtected);
        }
    }
}
$router->add('GET', '/populasi/{id}', static fn (Request $request, array $params): Response => $populationController->detail($request, $params['id']),
    $authenticated, $roles('operational'));
$router->add('POST', '/populasi/{id}', static fn (Request $request, array $params): Response => $populationController->save($request, $params['id']),
    $authenticated, $roles('writeOperations'), $csrfProtected);
