<?php

declare(strict_types=1);

use Farmtech\Core\Response;

$router->add('GET', '/', static fn (): Response => Response::redirect('/dashboard'));
$router->add('GET', '/login', $authController->form(...));
$router->add('POST', '/login', $authController->login(...), $csrfProtected);
$router->add('POST', '/logout', $authController->logout(...), $authenticated, $csrfProtected);
$router->add('GET', '/dashboard', static fn (): Response => $view->page('dashboard/index', [
    'title' => 'Dashboard', 'active' => 'dashboard', 'user' => $auth->user(),
]), $authenticated, $roles('operational'));
