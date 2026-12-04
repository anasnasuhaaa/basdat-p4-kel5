<?php

declare(strict_types=1);

namespace Farmtech\Controllers;

use Farmtech\Core\Request;
use Farmtech\Core\Response;
use Farmtech\Core\Session;
use Farmtech\Core\View;
use Farmtech\Services\AuthService;
use Farmtech\Services\OperationError;
use Farmtech\Services\UserService;

final class SettingsController
{
    public function __construct(
        private readonly UserService $users,
        private readonly AuthService $auth,
        private readonly View $view,
        private readonly Session $session,
    ) {
    }

    public function profile(): Response
    {
        return $this->view->page('settings/profile', [
            'title' => 'Pengaturan', 'active' => 'pengaturan', 'user' => $this->auth->user(),
        ]);
    }

    public function accounts(Request $request, array $feedback = []): Response
    {
        $user = $this->auth->user();
        $search = mb_substr(trim($request->query('q')), 0, 120);
        $data = $this->users->list($user, $search, max(1, (int) $request->query('page')));
        return $this->view->page('settings/users', [
            'title' => 'Pengguna', 'active' => 'pengaturan', 'crumb' => ['path' => '/pengaturan', 'title' => 'Pengaturan'],
            'user' => $user, 'search' => $search, 'feedback' => $feedback, 'path' => '/pengguna',
            'fields' => UserService::FIELDS, 'formKey' => $this->session->issueForm('/pengguna'),
        ] + $data, $feedback === [] ? 200 : 422);
    }

    public function saveUser(Request $request): Response
    {
        $formKey = $request->input('_form');
        $id = $request->input('_id');
        try {
            if (!$this->session->formAvailable('/pengguna', $formKey)) {
                throw new OperationError('Formulir sudah dikirim atau kedaluwarsa.');
            }
            $this->users->save($this->auth->user(), $id, $request->fields());
        } catch (OperationError $error) {
            return $this->accounts($request, [
                'message' => $error->getMessage(), 'errors' => $error->errors, 'action' => 'edit',
                'id' => $id, 'input' => $request->fields(),
            ]);
        }
        $this->session->completeForm($formKey);
        $this->session->flash('Akun pengguna berhasil diperbarui.');
        return Response::redirect('/pengguna');
    }
}
