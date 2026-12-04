<?php

declare(strict_types=1);

namespace Farmtech\Controllers;

use Farmtech\Core\HttpException;
use Farmtech\Core\Request;
use Farmtech\Core\Response;
use Farmtech\Core\Session;
use Farmtech\Core\View;
use Farmtech\Services\AuthService;
use Farmtech\Services\DemoAccounts;
use Farmtech\Services\LoginRateLimiter;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly Session $session,
        private readonly View $view,
        private readonly LoginRateLimiter $limiter,
        private readonly DemoAccounts $demo,
    ) {
    }

    public function form(): Response
    {
        if ($this->auth->user() !== null) {
            return Response::redirect('/dashboard');
        }
        return $this->loginPage();
    }

    public function login(Request $request): Response
    {
        if ($this->auth->user() !== null) {
            return Response::redirect('/dashboard');
        }
        $email = strtolower(trim($request->input('email')));
        $password = $request->input('password');
        $validEmail = strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        if (!$this->limiter->attempt($request->ip, $validEmail ? $email : '')) {
            return $this->loginPage([
                'email' => $validEmail ? $email : '',
                'error' => 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.',
            ], 429, ['Retry-After' => '600']);
        }
        if (!$validEmail || $password === '' || strlen($password) > 1024 || !$this->auth->login($email, $password)) {
            return $this->loginPage([
                'email' => $validEmail ? $email : '',
                'error' => 'Email atau kata sandi tidak cocok.',
            ], 422);
        }
        return Response::redirect('/dashboard');
    }

    public function loginDemo(Request $request): Response
    {
        if ($this->auth->user() !== null) {
            return Response::redirect('/dashboard');
        }

        $account = $this->demo->credentials($request->input('role'));
        if ($account === null) {
            throw new HttpException(404, 'Akun demo tidak tersedia.');
        }
        if (!$this->limiter->attempt($request->ip, $account['email'])) {
            return $this->loginPage([
                'flash' => ['kind' => 'error', 'message' => 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.'],
            ], 429, ['Retry-After' => '600']);
        }
        if (!$this->auth->login($account['email'], $account['password'], $account['role'])) {
            return $this->loginPage([
                'flash' => ['kind' => 'error', 'message' => 'Akun demo tidak dapat digunakan.'],
            ], 422);
        }

        $this->session->flash('Anda masuk sebagai ' . $account['role'] . '.');
        return Response::redirect('/dashboard');
    }

    public function logout(): Response
    {
        $this->session->clear();
        $this->session->flash('Anda telah keluar.');
        return Response::redirect('/login');
    }

    private function loginPage(array $data = [], int $status = 200, array $headers = []): Response
    {
        return $this->view->page('auth/login', $data + ['title' => 'Masuk', 'demoRoles' => $this->demo->roles()], $status, $headers);
    }
}
