<?php

declare(strict_types=1);

namespace Farmtech\Core;

final class Session
{
    public function __construct(array $config)
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) $config['sessionLifetime']);
        session_cache_limiter('');
        session_name($config['sessionName']);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            // Render terminates public HTTPS before forwarding to Apache over HTTP.
            'secure' => ($config['environment'] ?? null) === 'production'
                || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || str_starts_with($config['url'], 'https://'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        if (!session_start()) {
            throw new \RuntimeException('Sesi tidak dapat dimulai.');
        }

        if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] >= $config['sessionLifetime']) {
            $this->clear();
        }
        $_SESSION['last_activity'] = time();
    }

    public function userId(): ?string
    {
        return $_SESSION['user_id'] ?? null;
    }

    public function login(string $id): void
    {
        $this->clear();
        $_SESSION['user_id'] = $id;
    }

    public function clear(): void
    {
        $_SESSION = ['last_activity' => time()];
        if (!session_regenerate_id(true)) {
            throw new \RuntimeException('ID sesi tidak dapat diperbarui.');
        }
    }

    public function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public function issueForm(string $scope): string
    {
        $key = bin2hex(random_bytes(16));
        $forms = array_slice($_SESSION['forms'] ?? [], -63, null, true);
        $forms[$key] = ['scope' => $scope, 'expires' => time() + 7200];
        $_SESSION['forms'] = $forms;
        return $key;
    }

    public function formAvailable(string $scope, string $key): bool
    {
        $form = $_SESSION['forms'][$key] ?? null;
        return is_array($form) && $form['scope'] === $scope && $form['expires'] >= time();
    }

    public function completeForm(string $key): void
    {
        unset($_SESSION['forms'][$key]);
    }

    public function flash(string $message, string $kind = 'success'): void
    {
        $_SESSION['flash'] = ['message' => $message, 'kind' => $kind];
    }

    public function takeFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
