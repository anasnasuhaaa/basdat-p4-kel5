<?php

declare(strict_types=1);

use Farmtech\Core\Database;
use Farmtech\Services\DemoAccounts;

$root = dirname(__DIR__);
$config = require $root . '/bootstrap/config.php';
$appConfig = require $root . '/config/app.php';
if ($appConfig['environment'] !== 'local') {
    fwrite(STDERR, "Perintah ini hanya tersedia untuk APP_ENV=local.\n");
    exit(1);
}

$directory = $root . '/storage/private';
$previousUmask = umask(0077);
if (!is_dir($directory) && !mkdir($directory, 0700, true)) {
    exit(1);
}
$target = $directory . '/DEMO_ACCOUNTS.txt';
$file = @fopen($target, 'x');
umask($previousUmask);
if ($file === false) {
    fwrite(STDERR, "Berkas kredensial sudah ada atau direktori penyimpanan tidak dapat ditulis.\n");
    exit(1);
}

$db = null;
try {
    $db = Database::connect($config);
    $db->beginTransaction();
    $update = $db->prepare(<<<'SQL'
        UPDATE auth.users
        SET encrypted_password = :password_hash, email_confirmed_at = now()
        WHERE lower(email) = :email AND encrypted_password IS NULL
        RETURNING id
        SQL);
    $credentials = "Akun demonstrasi Farmtech — simpan berkas ini secara lokal.\n\n";
    foreach (array_keys(DemoAccounts::ROLES) as $name) {
        $email = $name . '@farmtech.test';
        $password = bin2hex(random_bytes(12));
        $update->execute(['email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        if ($update->fetchColumn() === false) {
            throw new RuntimeException('Akun demo tidak tersedia atau sudah memiliki kata sandi.');
        }
        $credentials .= "{$email}\t{$password}\n";
    }
    if (fwrite($file, $credentials) !== strlen($credentials) || !fflush($file)) {
        throw new RuntimeException('Berkas kredensial tidak dapat ditulis.');
    }
    $db->commit();
    fclose($file);
    fwrite(STDOUT, "Kredensial tersimpan di storage/private/DEMO_ACCOUNTS.txt.\n");
} catch (Throwable) {
    if ($db?->inTransaction()) {
        $db->rollBack();
    }
    fclose($file);
    unlink($target);
    fwrite(STDERR, "Inisialisasi akun demo gagal. Periksa akun dan hak akses PostgreSQL.\n");
    exit(1);
}
