<?php

declare(strict_types=1);

namespace Farmtech\Middleware;

use Closure;
use Farmtech\Core\HttpException;
use Farmtech\Core\Request;
use Farmtech\Core\Response;
use Farmtech\Services\AuthService;

final class RoleMiddleware
{
    public function __construct(private readonly AuthService $auth, private readonly array $allowed)
    {
    }

    public function __invoke(Request $request, Closure $next): Response
    {
        if (!in_array($this->auth->user()['role'] ?? '', $this->allowed, true)) {
            throw new HttpException(403, 'Peran Anda tidak memiliki akses ke halaman ini.');
        }
        return $next();
    }
}
