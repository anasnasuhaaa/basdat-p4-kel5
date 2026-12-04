<?php

declare(strict_types=1);

use Farmtech\Controllers\AuthController;
use Farmtech\Core\Application;
use Farmtech\Core\DatabaseContext;
use Farmtech\Core\Router;
use Farmtech\Core\Session;
use Farmtech\Core\View;
use Farmtech\Middleware\AuthMiddleware;
use Farmtech\Middleware\CsrfMiddleware;
use Farmtech\Middleware\RoleMiddleware;
use Farmtech\Repositories\UserRepository;
use Farmtech\Services\AuthService;
use Farmtech\Services\LoginRateLimiter;

$root = dirname(__DIR__);
$databaseConfig = require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
$config = require $root . '/config/app.php';
$permissions = require $root . '/config/permissions.php';

date_default_timezone_set($config['timezone']);
$session = new Session($config);
$database = new DatabaseContext($databaseConfig);
$auth = new AuthService($database, new UserRepository(), $session);
$view = new View($root . '/resources/views', $session);
$authController = new AuthController($auth, $session, $view, new LoginRateLimiter($root . '/storage/private/login-attempts.json'));
$router = new Router();
$authenticated = new AuthMiddleware($auth);
$csrfProtected = new CsrfMiddleware($session);
$roles = static fn (string $group): RoleMiddleware => new RoleMiddleware($auth, $permissions[$group]);

require $root . '/routes/web.php';

return new Application($router, $view, $config['debug']);
