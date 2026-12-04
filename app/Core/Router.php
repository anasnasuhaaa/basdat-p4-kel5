<?php

declare(strict_types=1);

namespace Farmtech\Core;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, callable $handler, callable ...$middleware): void
    {
        $pattern = preg_replace_callback('/\\\{([a-z][a-z_0-9]*)\\\}/i', static function (array $part): string {
            return '(?P<' . $part[1] . '>[^/]+)';
        }, preg_quote($path, '~'));
        $this->routes[] = [$method, '~^' . $pattern . '$~D', $handler, $middleware];
    }

    public function dispatch(Request $request): Response
    {
        $allowed = [];
        foreach ($this->routes as [$method, $pattern, $handler, $middleware]) {
            if (!preg_match($pattern, $request->path, $matches)) {
                continue;
            }
            $allowed[] = $method;
            if ($method !== $request->method && !($method === 'GET' && $request->method === 'HEAD')) {
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $next = static fn (): Response => $handler($request, $params);
            foreach (array_reverse($middleware) as $layer) {
                $next = static fn (): Response => $layer($request, $next);
            }
            return $next();
        }
        if ($allowed !== []) {
            if (in_array('GET', $allowed, true)) {
                $allowed[] = 'HEAD';
            }

            throw new HttpException(405, 'Metode permintaan tidak didukung.', ['Allow' => implode(', ', array_unique($allowed))]);
        }
        throw new HttpException(404, 'Halaman tidak ditemukan.');
    }
}
