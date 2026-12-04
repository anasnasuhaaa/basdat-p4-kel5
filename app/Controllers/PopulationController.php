<?php

declare(strict_types=1);

namespace Farmtech\Controllers;

use Farmtech\Core\Request;
use Farmtech\Core\Response;
use Farmtech\Core\Session;
use Farmtech\Core\View;
use Farmtech\Core\HttpException;
use Farmtech\Services\AuthService;
use Farmtech\Services\OperationError;
use Farmtech\Services\PopulationService;

final class PopulationController
{
    public function __construct(
        private readonly PopulationService $service,
        private readonly AuthService $auth,
        private readonly View $view,
        private readonly Session $session,
    ) {
    }

    public function detail(Request $request, string $id, array $feedback = []): Response
    {
        $user = $this->auth->user();
        $path = '/populasi/' . $id;
        $page = max(1, (int) $request->query('page'));
        return $this->view->page('population/detail', [
            'title' => 'Detail populasi', 'active' => 'populasi', 'user' => $user, 'path' => $path,
            'crumb' => ['path' => '/populasi', 'title' => 'Populasi Ternak'], 'feedback' => $feedback,
            'formKey' => $user['role'] !== 'Pemilik' ? $this->session->issueForm($path) : '',
            'mutationFields' => PopulationService::MUTATION_FIELDS, 'moveFields' => PopulationService::MOVEMENT_FIELDS,
        ] + $this->service->detail($user, $id, $page), $feedback === [] ? 200 : 422);
    }

    public function save(Request $request, string $id): Response
    {
        $path = '/populasi/' . $id;
        $action = $request->input('_action');
        $formKey = $request->input('_form');
        $user = $this->auth->user();
        if ($action === 'move' && $user['role'] !== 'Administrator') {
            throw new HttpException(403, 'Hanya Administrator yang dapat memindahkan kandang.');
        }
        try {
            if (!$this->session->formAvailable($path, $formKey)) {
                throw new OperationError('Formulir sudah dikirim atau kedaluwarsa. Periksa riwayat mutasi sebelum mencoba lagi.');
            }
            $this->service->save($user, $id, $action, $request->fields());
        } catch (OperationError $error) {
            return $this->detail($request, $id, [
                'message' => $error->getMessage(), 'errors' => $error->errors, 'action' => $action, 'input' => $request->fields(),
            ]);
        }
        $this->session->completeForm($formKey);
        $this->session->flash($action === 'move' ? 'Kandang kelompok diperbarui.' : 'Mutasi berhasil dicatat.');
        return Response::redirect($path);
    }
}
