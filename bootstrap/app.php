<?php

declare(strict_types=1);

use Farmtech\Controllers\AuthController;
use Farmtech\Controllers\PopulationController;
use Farmtech\Controllers\SectionController;
use Farmtech\Core\Application;
use Farmtech\Core\DatabaseContext;
use Farmtech\Core\Router;
use Farmtech\Core\Session;
use Farmtech\Core\View;
use Farmtech\Middleware\AuthMiddleware;
use Farmtech\Middleware\CsrfMiddleware;
use Farmtech\Middleware\RoleMiddleware;
use Farmtech\Repositories\UserRepository;
use Farmtech\Repositories\PopulationRepository;
use Farmtech\Repositories\SectionRepository;
use Farmtech\Services\AuthService;
use Farmtech\Services\LoginRateLimiter;
use Farmtech\Services\PopulationService;
use Farmtech\Services\SectionService;

$root = dirname(__DIR__);
$databaseConfig = require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
$config = require $root . '/config/app.php';
$permissions = require $root . '/config/permissions.php';
$catalog = require $root . '/config/sections.php';

date_default_timezone_set($config['timezone']);
$session = new Session($config);
$database = new DatabaseContext($databaseConfig);
$auth = new AuthService($database, new UserRepository(), $session);
$view = new View($root . '/resources/views', $session);
$authController = new AuthController($auth, $session, $view, new LoginRateLimiter($root . '/storage/private/login-attempts.json'));
$sectionRepository = new SectionRepository();
$sectionController = new SectionController($catalog, new SectionService($database, $sectionRepository), $auth, $view, $session);
$populationController = new PopulationController(
    new PopulationService($database, new PopulationRepository(), $sectionRepository), $auth, $view, $session,
);
$router = new Router();
$authenticated = new AuthMiddleware($auth);
$csrfProtected = new CsrfMiddleware($session);
$roles = static fn (string $group): RoleMiddleware => new RoleMiddleware($auth, $permissions[$group]);

require $root . '/routes/web.php';

return new Application($router, $view, $config['debug']);
