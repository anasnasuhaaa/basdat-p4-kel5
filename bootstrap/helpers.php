<?php

declare(strict_types=1);

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icon(string $name): string
{
    if (preg_match('/^[a-z][a-z0-9-]*$/D', $name) !== 1) {
        return '';
    }
    $path = dirname(__DIR__) . '/public/assets/vendor/lucide/' . $name . '.svg';
    return is_file($path) ? str_replace('<svg', '<svg aria-hidden="true" focusable="false"', file_get_contents($path)) : '';
}

function pathWithQuery(string $path, array $query): string
{
    $query = array_filter($query, static fn ($value): bool => $value !== '' && $value !== null);
    return $path . ($query === [] ? '' : '?' . http_build_query($query));
}
