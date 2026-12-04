<?php

declare(strict_types=1);

namespace Farmtech\Middleware;

use Closure;
use Farmtech\Core\Request;
use Farmtech\Core\Response;
use Farmtech\Services\AuthService;

final class AuthMiddleware
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function __invoke(Request $request, Closure $next): Response
    {
        return $this->auth->user() === null ? Response::redirect('/login') : $next();
    }
}
