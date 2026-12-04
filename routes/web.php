<?php

declare(strict_types=1);

use Farmtech\Core\Request;
use Farmtech\Core\Response;

$router->add('GET', '/', static fn (): Response => Response::redirect('/dashboard'));
$router->add('GET', '/login', $authController->form(...));
$router->add('POST', '/login', $authController->login(...), $csrfProtected);
$router->add('POST', '/logout', $authController->logout(...), $authenticated, $csrfProtected);
$router->add('GET', '/dashboard', static fn (): Response => $view->page('dashboard/index', [
    'title' => 'Dashboard', 'active' => 'dashboard', 'user' => $auth->user(),
]), $authenticated, $roles('operational'));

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
