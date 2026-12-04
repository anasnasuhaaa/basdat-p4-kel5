<?php

declare(strict_types=1);

$env = static fn (string $name, string $fallback): string => $_ENV[$name] ?? $_SERVER[$name] ?? $fallback;

return [
    'name' => $env('APP_NAME', 'Farmtech'),
    'environment' => $env('APP_ENV', 'production'),
    'debug' => filter_var($env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
    'url' => $env('APP_URL', 'http://localhost:8000'),
    'timezone' => $env('APP_TIMEZONE', 'Asia/Jakarta'),
    'sessionName' => $env('SESSION_NAME', 'farmtech_session'),
    'sessionLifetime' => max(1, (int) $env('SESSION_LIFETIME', '120')) * 60,
];
