<?php

declare(strict_types=1);

namespace Farmtech\Services;

use Farmtech\Core\DatabaseContext;
use Farmtech\Core\Session;
use Farmtech\Repositories\UserRepository;

final class AuthService
{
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

    public function login(string $email, string $password, ?string $expectedRole = null): bool
    {
        $credentials = $this->database->forLogin(fn (\PDO $db) => $this->repository->credentials($db, $email));
        $hash = $credentials['encrypted_password'] ?? null;
        // A bcrypt-shaped dummy value gives a missing account the same verification cost.
        $dummy = '$2y$12$' . str_repeat('.', 53);
        if (!password_verify($password, $hash ?? $dummy) || $hash === null) {
            return false;
        }
        $profile = $this->database->forUser($credentials['id'], $this->repository->activeProfile(...));
        if ($profile === null || ($expectedRole !== null && $profile['role'] !== $expectedRole)) {
            return false;
        }
        $this->session->login($credentials['id']);
        $this->profile = $profile;
        $this->resolved = true;
        return true;
    }
}
