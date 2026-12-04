<?php

declare(strict_types=1);

namespace Farmtech\Core;

final class Request
{
    public readonly string $method;
    public readonly string $path;
    public readonly string $ip;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $this->path = is_string($path) ? (rtrim($path, '/') ?: '/') : '/';
        $this->ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    public function query(string $key, string $fallback = ''): string
    {
        $value = $_GET[$key] ?? $fallback;
        return $this->text($value, $fallback);
    }

    public function input(string $key, string $fallback = ''): string
    {
        $value = $_POST[$key] ?? $fallback;
        return $this->text($value, $fallback);
    }

    public function fields(): array
    {
        return $_POST;
    }

    private function text(mixed $value, string $fallback): string
    {
        return is_string($value) && !str_contains($value, "\0") && mb_check_encoding($value, 'UTF-8') ? $value : $fallback;
    }
}
