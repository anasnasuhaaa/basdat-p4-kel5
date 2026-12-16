<?php

declare(strict_types=1);

use Farmtech\Core\Database;

$config = require dirname(__DIR__, 2) . '/bootstrap/config.php';
if (($argv[1] ?? '') !== '--isolated' || !str_starts_with($config['database'], 'farmtech_verifikasi')) {
    fwrite(STDERR, "Gunakan --isolated dengan database khusus bernama farmtech_verifikasi*.\n");
    exit(1);
}

$db = Database::connect($config);
$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "LULUS: {$message}\n";
};
$reject = static function (callable $action, string $reason) use ($db, $assert): void {
    $db->exec('SAVEPOINT invalid_request');
    $actual = '';
    try {
        $action();
    } catch (PDOException $error) {
        $actual = $error->getMessage();
    } finally {
        $db->exec('ROLLBACK TO SAVEPOINT invalid_request');
        $db->exec('RELEASE SAVEPOINT invalid_request');
    }
    $assert(str_contains($actual, $reason), $reason);
};
