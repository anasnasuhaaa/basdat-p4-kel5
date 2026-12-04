<?php

declare(strict_types=1);

namespace Farmtech\Services;

use Farmtech\Core\DatabaseContext;
use Farmtech\Core\HttpException;
use Farmtech\Core\Validator;
use Farmtech\Repositories\SectionRepository;
use Farmtech\Repositories\UserRepository;
use PDO;
use PDOException;

final class UserService
{
    public const FIELDS = [
        'nama' => ['label' => 'Nama', 'type' => 'text', 'required' => true],
        'status_akun' => ['label' => 'Status akun', 'type' => 'select', 'required' => true,
            'options' => ['AKTIF' => 'Aktif', 'NONAKTIF' => 'Nonaktif']],
        'role' => ['label' => 'Peran', 'type' => 'select', 'required' => true,
            'options' => ['Administrator' => 'Administrator', 'Pemilik' => 'Pemilik', 'ABK' => 'ABK']],
    ];

    public function __construct(
        private readonly DatabaseContext $database,
        private readonly UserRepository $users,
        private readonly SectionRepository $sections,
    ) {
    }

    public function list(array $user, string $search, int $page): array
    {
        $this->requireAdministrator($user);
        return $this->database->forUser($user['id_pengguna'], fn (PDO $db): array => $this->users->list($db, $search, $page));
    }

    public function save(array $user, string $id, array $input): void
    {
        $this->requireAdministrator($user);
        [$values, $errors] = Validator::fields(self::FIELDS, $input);
        if (!Validator::uuid($id) || $errors !== []) {
            throw new OperationError('Periksa data pengguna yang dipilih.', $errors);
        }
        try {
            $this->database->forUser($user['id_pengguna'],
                fn (PDO $db) => $this->sections->call($db, 'update_pengguna', [$id, ...array_values($values)]), false);
        } catch (PDOException $error) {
            throw OperationError::fromDatabase($error);
        }
    }

    private function requireAdministrator(array $user): void
    {
        if ($user['role'] !== 'Administrator') {
            throw new HttpException(403, 'Hanya Administrator yang dapat mengelola akun.');
        }
    }
}
