<?php

declare(strict_types=1);

use Farmtech\Controllers\AuthController;
use Farmtech\Controllers\DashboardController;
use Farmtech\Controllers\IncomeController;
use Farmtech\Controllers\PopulationController;
use Farmtech\Controllers\ReportController;
use Farmtech\Controllers\SectionController;
use Farmtech\Controllers\SettingsController;
use Farmtech\Core\Application;
use Farmtech\Core\DatabaseContext;
use Farmtech\Core\Router;
use Farmtech\Core\Session;
use Farmtech\Core\View;
use Farmtech\Middleware\AuthMiddleware;
use Farmtech\Middleware\CsrfMiddleware;
use Farmtech\Middleware\RoleMiddleware;
use Farmtech\Repositories\UserRepository;
use Farmtech\Repositories\DashboardRepository;
use Farmtech\Repositories\FinanceRepository;
use Farmtech\Repositories\PopulationRepository;
use Farmtech\Repositories\ReportRepository;
use Farmtech\Repositories\SectionRepository;
use Farmtech\Services\AuthService;
use Farmtech\Services\DashboardService;
use Farmtech\Services\DemoAccounts;
use Farmtech\Services\LoginRateLimiter;
use Farmtech\Services\PopulationService;
use Farmtech\Services\ProductionMetrics;
use Farmtech\Services\ReportService;
use Farmtech\Services\SectionService;
use Farmtech\Services\UserService;

$root = dirname(__DIR__);
$databaseConfig = require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
$config = require $root . '/config/app.php';
$permissions = require $root . '/config/permissions.php';
$catalog = require $root . '/config/sections.php';

date_default_timezone_set($config['timezone']);
$session = new Session($config);
$database = new DatabaseContext($databaseConfig);
$userRepository = new UserRepository();
$auth = new AuthService($database, $userRepository, $session);
$view = new View($root . '/resources/views', $session);
$authController = new AuthController(
    $auth,
    $session,
    $view,
    new LoginRateLimiter($root . '/storage/private/login-attempts.json'),
    new DemoAccounts($config['demoLogin'], $root . '/storage/private/DEMO_ACCOUNTS.txt'),
);
$sectionRepository = new SectionRepository();
$financeRepository = new FinanceRepository();
$dashboardRepository = new DashboardRepository();
$sectionService = new SectionService($database, $sectionRepository, $financeRepository);
$sectionController = new SectionController($catalog, $sectionService, $auth, $view, $session);
$populationController = new PopulationController(
    new PopulationService($database, new PopulationRepository(), $sectionRepository), $auth, $view, $session,
);
$dashboardController = new DashboardController(
    new DashboardService($database, $dashboardRepository, $financeRepository, new ProductionMetrics()), $auth, $view,
);
$reportController = new ReportController(
    new ReportService($database, $dashboardRepository, $financeRepository, new ReportRepository()), $auth, $view,
);
$incomeController = new IncomeController($sectionService, $auth, $view, $session);
$settingsController = new SettingsController(new UserService($database, $userRepository, $sectionRepository), $auth, $view, $session);
$router = new Router();
$authenticated = new AuthMiddleware($auth);
$csrfProtected = new CsrfMiddleware($session);
$roles = static fn (string $group): RoleMiddleware => new RoleMiddleware($auth, $permissions[$group]);

require $root . '/routes/web.php';

return new Application($router, $view, $config['debug']);
