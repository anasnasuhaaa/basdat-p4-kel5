<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$decoded = is_string($path) ? rawurldecode($path) : '';
$file = str_starts_with($decoded, '/assets/') && !str_contains($decoded, "\0") ? realpath(__DIR__ . $decoded) : false;
if (
    $file !== false && str_starts_with($file, __DIR__ . '/assets/')
    && is_file($file) && in_array(pathinfo($file, PATHINFO_EXTENSION), ['css', 'js', 'woff2', 'svg', 'png', 'ico', 'txt'], true)
) {
    return false;
}
require __DIR__ . '/index.php';
