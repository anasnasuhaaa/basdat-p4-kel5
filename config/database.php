<?php

declare(strict_types=1);

$env = static fn (string $key, string $default = ''): string => $_ENV[$key] ?? $_SERVER[$key] ?? $default;

return [
    'host' => $env('DB_HOST', '127.0.0.1'),
    'port' => $env('DB_PORT', '5432'),
    'database' => $env('DB_DATABASE', 'basdat_fase4'),
    'username' => $env('DB_USERNAME'),
    'password' => $env('DB_PASSWORD'),
    'timezone' => $env('APP_TIMEZONE', 'Asia/Jakarta'),
];
