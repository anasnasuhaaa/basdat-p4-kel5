<?php

declare(strict_types=1);

namespace Farmtech\Repositories;

use PDO;

final class UserRepository
{
    public function credentials(PDO $db, string $email): ?array
    {
        $statement = $db->prepare(
            'SELECT id, encrypted_password FROM auth.users WHERE lower(email) = :email AND email_confirmed_at IS NOT NULL',
        );
        $statement->execute(['email' => $email]);
        return $statement->fetch() ?: null;
    }

    public function activeProfile(PDO $db): ?array
    {
        $user = $db->query(
            'SELECT id_pengguna, nama, email, public."current_role"() AS role FROM public.pengguna WHERE id_pengguna = auth.uid()',
        )->fetch();
        return is_array($user) && in_array($user['role'], ['Administrator', 'Pemilik', 'ABK'], true) ? $user : null;
    }

    public function list(PDO $db, string $query, int $page): array
    {
        $query = '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $parameters = ['name' => $query, 'email' => $query];
        $where = "WHERE p.nama ILIKE :name ESCAPE '!' OR p.email ILIKE :email ESCAPE '!'";
        $count = $db->prepare('SELECT count(*) FROM public.pengguna p ' . $where);
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / SectionRepository::PAGE_SIZE));
        $page = min($page, $pages);
        $sql = <<<'SQL'
            SELECT p.id_pengguna, p.nama, p.email, p.status_akun,
                   CASE WHEN a.id_pengguna IS NOT NULL THEN 'Administrator'
                        WHEN m.id_pengguna IS NOT NULL THEN 'Pemilik'
                        WHEN b.id_pengguna IS NOT NULL THEN 'ABK' END AS role
            FROM public.pengguna p
            LEFT JOIN public.administrator a USING (id_pengguna)
            LEFT JOIN public.pemilik m USING (id_pengguna)
            LEFT JOIN public.abk b USING (id_pengguna)
            SQL;
        $statement = $db->prepare($sql . ' ' . $where . ' ORDER BY p.email, p.id_pengguna LIMIT ' . SectionRepository::PAGE_SIZE
            . ' OFFSET ' . (($page - 1) * SectionRepository::PAGE_SIZE));
        $statement->execute($parameters);
        return ['rows' => $statement->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }
}
