<?php

declare(strict_types=1);

namespace Farmtech\Controllers;

use Farmtech\Core\Request;
use Farmtech\Core\Response;
use Farmtech\Core\Session;
use Farmtech\Core\View;
use Farmtech\Services\AuthService;
use Farmtech\Services\LoginRateLimiter;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly Session $session,
        private readonly View $view,
        private readonly LoginRateLimiter $limiter,
    ) {
    }

    public function form(): Response
    {
        if ($this->auth->user() !== null) {
            return Response::redirect('/dashboard');
        }
        return $this->view->page('auth/login', ['title' => 'Masuk']);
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
            return $this->view->page('auth/login', [
                'title' => 'Masuk', 'email' => $validEmail ? $email : '',
                'error' => 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.',
            ], 429, ['Retry-After' => '600']);
        }
        if (!$validEmail || $password === '' || strlen($password) > 1024 || !$this->auth->login($email, $password)) {
            return $this->view->page('auth/login', [
                'title' => 'Masuk', 'email' => $validEmail ? $email : '',
                'error' => 'Email atau kata sandi tidak cocok.',
            ], 422);
        }
        return Response::redirect('/dashboard');
    }

    public function logout(): Response
    {
        $this->session->clear();
        $this->session->flash('Anda telah keluar.');
        return Response::redirect('/login');
    }
}
