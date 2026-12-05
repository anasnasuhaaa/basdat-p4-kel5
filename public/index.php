<?php

declare(strict_types=1);

use Farmtech\Core\Request;

ini_set('display_errors', '0');
header_remove('X-Powered-By');
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

if (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) === '/healthz') {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    header('Content-Type: text/plain; charset=UTF-8');
    if ($method !== 'GET' && $method !== 'HEAD') {
        http_response_code(405);
        header('Allow: GET, HEAD');
    } elseif ($method === 'GET') {
        echo "ok\n";
    }
    return;
}

try {
    $app = require dirname(__DIR__) . '/bootstrap/app.php';
    $app->handle(new Request())->send();
} catch (Throwable $error) {
    error_log('Farmtech bootstrap ' . $error::class . ' ' . $error->getCode());
    http_response_code(500);
    echo 'Farmtech tidak dapat dimulai. Periksa konfigurasi aplikasi.';
}
