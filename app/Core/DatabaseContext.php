<?php

declare(strict_types=1);

namespace Farmtech\Core;

use PDO;
use Throwable;

final class DatabaseContext
{
    private ?PDO $pdo = null;

    public function __construct(private readonly array $config)
    {
    }

    public function forLogin(callable $callback): mixed
    {
        return $this->run('farmtech_login', null, $callback, true);
    }

    public function forUser(string $id, callable $callback, bool $readOnly = true): mixed
    {
        return $this->run('authenticated', $id, $callback, $readOnly);
    }

    private function run(string $role, ?string $id, callable $callback, bool $readOnly): mixed
    {
        $pdo = $this->pdo ??= Database::connect($this->config);
        $pdo->beginTransaction();
        try {
            if ($readOnly) {
                $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
            }
            // The role comes only from the two fixed entry points above.
            $pdo->exec('SET LOCAL ROLE ' . $role);
            if ($id !== null) {
                $identity = $pdo->prepare("SELECT pg_catalog.set_config('request.jwt.claim.sub', :id, true)");
                $identity->execute(['id' => $id]);
            }
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
