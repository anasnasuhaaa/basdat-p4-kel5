<?php

declare(strict_types=1);

use Farmtech\Core\Database;

try {
    $config = require dirname(__DIR__) . '/bootstrap/config.php';
} catch (Throwable) {
    fwrite(STDERR, "Konfigurasi belum dapat dimuat. Periksa sintaks .env dan jalankan composer install.\n");
    exit(1);
}

if ($config['username'] === '' || $config['password'] === '') {
    fwrite(STDERR, "Isi DB_USERNAME dan DB_PASSWORD dalam .env sebelum memeriksa koneksi.\n");
    exit(1);
}

try {
    $pdo = Database::connect($config);
    $connectedDatabase = $pdo->query('SELECT pg_catalog.current_database()')->fetchColumn();
    if ($connectedDatabase !== $config['database']) {
        throw new RuntimeException('Unexpected PostgreSQL database');
    }
} catch (Throwable) {
    fwrite(STDERR, "Koneksi PostgreSQL gagal. Periksa alamat, port, nama basis data, dan kredensial dalam .env.\n");
    exit(1);
}

fwrite(STDOUT, "Koneksi PostgreSQL berhasil.\n");
