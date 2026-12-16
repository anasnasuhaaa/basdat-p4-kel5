<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$sql = file_get_contents(dirname(__DIR__, 2) . '/database/scripts/05_pengguna_peran.sql');
if ($sql === false) {
    throw new RuntimeException('Berkas migrasi tidak tersedia');
}

// Bandingkan semua kolom lama, termasuk UUID, timestamp, created_by dan hash.
// Hanya sidik data yang keluar dari PostgreSQL.
$snapshot = static function () use ($db): array {
    $tables = $db->query(<<<'SQL'
        SELECT format('%I.%I', schemaname, tablename)
        FROM pg_catalog.pg_tables
        WHERE schemaname IN ('auth', 'public') AND tablename NOT IN ('administrator', 'pemilik', 'abk')
        ORDER BY 1
        SQL)->fetchAll(PDO::FETCH_COLUMN);
    $rows = [];
    foreach ($tables as $table) {
        $record = $table === 'public.pengguna' ? "to_jsonb(t) - 'peran'" : 'to_jsonb(t)';
        $rows[$table] = $db->query("SELECT encode(sha256(convert_to(($record)::text, 'UTF8')), 'hex')
            FROM $table t ORDER BY 1")->fetchAll(PDO::FETCH_COLUMN);
    }
    return $rows;
};

$db->beginTransaction();
try {
    $roles = $db->query(<<<'SQL'
        SELECT id_pengguna, 'Administrator' FROM public.administrator
        UNION ALL SELECT id_pengguna, 'Pemilik' FROM public.pemilik
        UNION ALL SELECT id_pengguna, 'ABK' FROM public.abk
        ORDER BY 1
        SQL)->fetchAll(PDO::FETCH_KEY_PAIR);
    $assert(count(array_unique($roles)) === 3, 'Arsip lama mencakup semua peran');

    foreach ([
        'DELETE FROM public.abk',
        'INSERT INTO public.pemilik SELECT id_pengguna FROM public.abk',
        'ALTER TABLE public.abk DROP CONSTRAINT abk_id_pengguna_fkey; INSERT INTO public.abk VALUES (gen_random_uuid())',
    ] as $invalid) {
        $reject(static function () use ($db, $invalid, $sql): void {
            $db->exec($invalid);
            $db->exec($sql);
        }, 'tepat satu peran');
    }

    // Paksa kegagalan DROP TABLE setelah penyalinan agar rollback DDL ikut diuji.
    $reject(static function () use ($db, $sql): void {
        $db->exec('CREATE TEMP VIEW dependensi_uji AS SELECT * FROM public.abk');
        $db->exec($sql);
    }, 'dependensi_uji');
    $assert(!$db->query("SELECT EXISTS (SELECT FROM pg_attribute
        WHERE attrelid = 'public.pengguna'::regclass AND attname = 'peran')")->fetchColumn(),
        'Rollback mengembalikan struktur pengguna');

    $db->exec("UPDATE public.pengguna SET status_akun = 'NONAKTIF' WHERE id_pengguna IN (SELECT id_pengguna FROM public.abk)");
    $db->exec('SET CONSTRAINTS ALL IMMEDIATE');
    $before = $snapshot();
    $db->exec($sql);
    $assert($db->query('SELECT id_pengguna, peran FROM public.pengguna ORDER BY 1')->fetchAll(PDO::FETCH_KEY_PAIR) === $roles,
        'Peran setiap UUID cocok, termasuk akun nonaktif');
    $assert($snapshot() === $before, 'Seluruh data lama tetap identik pada ' . count($before) . ' tabel');
    $assert((bool) $db->query(<<<'SQL'
        SELECT to_regclass('public.administrator') IS NULL AND to_regclass('public.pemilik') IS NULL
           AND to_regclass('public.abk') IS NULL AND to_regprocedure('public.check_user_subclass()') IS NULL
        SQL)->fetchColumn(), 'Tabel dan fungsi pemeriksa lama dihapus');

    $db->exec($sql);
    $assert($snapshot() === $before, 'Eksekusi ulang mempertahankan data');
    $reject(static function () use ($db, $sql): void {
        $db->exec('ALTER TABLE public.pengguna DROP CONSTRAINT pengguna_peran_check');
        $db->exec($sql);
    }, 'Constraint peran pengguna belum lengkap');
} finally {
    $db->rollBack();
}
