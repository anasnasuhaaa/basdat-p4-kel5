<?php

declare(strict_types=1);

if ($argc !== 3 || !is_file($argv[1]) || !is_readable($argv[1])) {
    fwrite(STDERR, "Penggunaan: composer db:restore -- /lokasi/backup.dump nama_database\n");
    exit(1);
}

$config = require dirname(__DIR__) . '/bootstrap/config.php';
if ($config['database'] !== $argv[2]) {
    fwrite(STDERR, "Nama target harus sama dengan DB_DATABASE.\n");
    exit(1);
}

$dump = realpath($argv[1]);
$sql = tmpfile();
$list = tmpfile();
if ($sql === false || $list === false) {
    fwrite(STDERR, "Gagal menyiapkan tempat sementara untuk pemulihan.\n");
    exit(1);
}

$listing = proc_open(['pg_restore', '--list', $dump], [0 => STDIN, 1 => ['pipe', 'w'], 2 => STDERR], $pipes);
if (!is_resource($listing)) {
    exit(1);
}
while (($line = fgets($pipes[1])) !== false) {
    if (preg_match('/^\d+;\s+\d+\s+\d+\s+SCHEMA - public(?:\s|$)/', $line) !== 1) {
        fwrite($list, $line);
    }
}
fclose($pipes[1]);
if (proc_close($listing) !== 0) {
    exit(1);
}
$listPath = stream_get_meta_data($list)['uri'];

$directory = dirname(__DIR__) . '/database/scripts';
fwrite($sql, "BEGIN;\n");
foreach ([
    '01_prepare_restore.sql', 'pre-data', 'data', '02_restore_auth_identities.sql',
    'post-data', '05_pengguna_peran.sql', '03_restore_permissions.sql', '04_edit_feed_operations.sql',
] as $step) {
    if (str_ends_with($step, '.sql')) {
        fwrite($sql, file_get_contents($directory . '/' . $step) . "\n");
        continue;
    }

    $restore = proc_open(
        [
            'pg_restore', '--no-owner', '--no-privileges', '--no-tablespaces',
            "--use-list=$listPath", "--section=$step", '--file=-', $dump,
        ],
        [0 => STDIN, 1 => $sql, 2 => STDERR],
        $pipes,
    );
    if (!is_resource($restore) || proc_close($restore) !== 0) {
        fclose($sql);
        exit(1);
    }
    fseek($sql, 0, SEEK_END);
}
fwrite($sql, "\nCOMMIT;\n");
rewind($sql);

$environment = getenv();
$environment['PGPASSWORD'] = $config['password'];
$environment['PGCONNECT_TIMEOUT'] = '5';
$psql = proc_open(
    [
        'psql', '-X', '--no-password', '--quiet', '--set=ON_ERROR_STOP=1',
        '--host=' . $config['host'], '--port=' . $config['port'],
        '--dbname=' . $config['database'], '--username=' . $config['username'],
    ],
    [0 => $sql, 1 => STDOUT, 2 => STDERR],
    $pipes,
    null,
    $environment,
);
$status = is_resource($psql) ? proc_close($psql) : 1;
fclose($sql);
if ($status === 0) {
    fwrite(STDOUT, "Pemulihan PostgreSQL berhasil.\n");
}
exit($status);
