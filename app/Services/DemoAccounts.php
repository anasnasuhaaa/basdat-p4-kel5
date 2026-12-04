<?php

declare(strict_types=1);

namespace Farmtech\Services;

final class DemoAccounts
{
    public const ROLES = ['admin' => 'Administrator', 'pemilik' => 'Pemilik', 'abk' => 'ABK'];

    public function __construct(private readonly bool $enabled, private readonly string $file)
    {
    }

    public function roles(): array
    {
        return array_intersect_key(self::ROLES, $this->passwords());
    }

    public function credentials(string $key): ?array
    {
        $password = $this->passwords()[$key] ?? null;
        if ($password === null) {
            return null;
        }

        return ['email' => $key . '@farmtech.test', 'password' => $password, 'role' => self::ROLES[$key]];
    }

    private function passwords(): array
    {
        if (!$this->enabled || !is_readable($this->file)) {
            return [];
        }

        $passwords = [];
        foreach (@file($this->file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            [$email, $password] = array_pad(explode("\t", $line, 2), 2, '');
            $key = explode('@', $email, 2)[0];
            if (isset(self::ROLES[$key]) && $email === $key . '@farmtech.test' && $password !== '') {
                $passwords[$key] = $password;
            }
        }

        return $passwords;
    }
}
