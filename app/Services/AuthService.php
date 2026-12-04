<?php

declare(strict_types=1);

namespace Farmtech\Services;

use Farmtech\Core\DatabaseContext;
use Farmtech\Core\Session;
use Farmtech\Repositories\UserRepository;

final class AuthService
{
    private const TIMING_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    private bool $resolved = false;
    private ?array $profile = null;

    public function __construct(
        private readonly DatabaseContext $database,
        private readonly UserRepository $repository,
        private readonly Session $session,
    ) {
    }

    public function user(): ?array
    {
        if (!$this->resolved) {
            $id = $this->session->userId();
            if ($id !== null) {
                $this->profile = $this->database->forUser($id, $this->repository->activeProfile(...));
                if ($this->profile === null) {
                    $this->session->clear();
                }
            }
            $this->resolved = true;
        }

        return $this->profile;
    }

    public function login(string $email, string $password): bool
    {
        $credentials = $this->database->forLogin(fn (\PDO $db) => $this->repository->credentials($db, $email));
        $hash = $credentials['encrypted_password'] ?? null;
        if (!password_verify($password, $hash ?? self::TIMING_HASH) || $hash === null) {
            return false;
        }
        $this->profile = $this->database->forUser($credentials['id'], $this->repository->activeProfile(...));
        if ($this->profile === null) {
            return false;
        }
        $this->session->login($credentials['id']);
        $this->resolved = true;
        return true;
    }
}
