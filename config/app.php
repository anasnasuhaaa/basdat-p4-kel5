<?php

declare(strict_types=1);

$env = static function (string $key, string $default): string {
    $value = getenv($key, true);
    return $value === false ? ($_ENV[$key] ?? $_SERVER[$key] ?? $default) : $value;
};

$environment = $env('APP_ENV', 'production');

return [
    'name' => $env('APP_NAME', 'Farmtech'),
    'environment' => $environment,
    'demoLogin' => $environment === 'local' && filter_var($env('APP_DEMO_LOGIN', 'false'), FILTER_VALIDATE_BOOL),
    'debug' => $environment !== 'production' && filter_var($env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
    'url' => $env('APP_URL', 'http://localhost:8000'),
    'timezone' => $env('APP_TIMEZONE', 'Asia/Jakarta'),
    'sessionName' => $env('SESSION_NAME', 'farmtech_session'),
    'sessionLifetime' => max(1, (int) $env('SESSION_LIFETIME', '120')) * 60,
];
