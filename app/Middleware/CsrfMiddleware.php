<?php

declare(strict_types=1);

namespace Farmtech\Middleware;

use Closure;
use Farmtech\Core\HttpException;
use Farmtech\Core\Request;
use Farmtech\Core\Response;
use Farmtech\Core\Session;

final class CsrfMiddleware
{
    public function __construct(private readonly Session $session)
    {
    }

    public function __invoke(Request $request, Closure $next): Response
    {
        if (!hash_equals($this->session->token(), $request->input('_csrf'))) {
            throw new HttpException(403, 'Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }
        return $next();
    }
}
