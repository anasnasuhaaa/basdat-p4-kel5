<?php

declare(strict_types=1);

namespace Farmtech\Core;

use InvalidArgumentException;
use PDO;

final class Database
{
    public static function connect(array $config): PDO
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;connect_timeout=5',
            $config['host'],
            $config['port'],
            $config['database'],
        );
        $sslmode = $config['sslmode'] ?? '';
        if ($sslmode !== '') {
            if (!in_array($sslmode, ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true)) {
                throw new InvalidArgumentException('DB_SSLMODE tidak valid.');
            }
            $dsn .= ';sslmode=' . $sslmode;
        }

        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $pdo->exec("SET client_encoding TO 'UTF8'");
        $pdo->exec("SET DateStyle TO 'ISO, YMD'");
        $timezone = $pdo->prepare("SELECT pg_catalog.set_config('TimeZone', :timezone, false)");
        $timezone->execute(['timezone' => $config['timezone']]);

        return $pdo;
    }
}
