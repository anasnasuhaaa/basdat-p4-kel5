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
}
