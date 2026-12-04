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
use Farmtech\Services\SectionService;

final class SectionController
{
    public function __construct(
        private readonly array $catalog,
        private readonly SectionService $service,
        private readonly AuthService $auth,
        private readonly View $view,
        private readonly Session $session,
    ) {
    }

    public function page(Request $request, string $moduleKey, string $tab, array $feedback = []): Response
    {
        $module = $this->catalog[$moduleKey];
        $section = $module['tabs'][$tab];
        $user = $this->auth->user();
        $canWrite = $this->service->canWrite($section, $user['role']);
        $query = [];
        foreach (['q', 'from', 'to', 'filter', 'page'] as $key) {
            $query[$key] = $request->query($key);
        }
        $filters = $this->service->filters($section, $query);
        $list = $this->service->listing($user['id_pengguna'], $moduleKey, $section, $filters, $canWrite);
        $path = '/' . $moduleKey . '/' . $tab;
        return $this->view->page('sections/listing', [
            'title' => $module['title'], 'active' => $moduleKey, 'user' => $user, 'module' => $module, 'tab' => $tab,
            'moduleKey' => $moduleKey, 'section' => $section, 'canWrite' => $canWrite, 'path' => $path,
            'formKey' => $canWrite ? $this->session->issueForm($path) : '', 'filters' => $filters,
            'feedback' => $feedback,
        ] + $list, $feedback === [] ? 200 : 422);
    }

    public function save(Request $request, string $moduleKey, string $tab): Response
    {
        $path = '/' . $moduleKey . '/' . $tab;
        $section = $this->catalog[$moduleKey]['tabs'][$tab];
        $formKey = $request->input('_form');
        $action = $request->input('_action', 'create');
        $id = $request->input('_id');
        $user = $this->auth->user();
        if (!$this->service->canWrite($section, $user['role']) || ($action === 'cancel' && $user['role'] !== 'Administrator')) {
            throw new HttpException(403, 'Peran Anda tidak memiliki izin untuk operasi ini.');
        }
        try {
            if (!$this->session->formAvailable($path, $formKey)) {
                throw new OperationError('Formulir sudah dikirim atau kedaluwarsa. Periksa daftar sebelum mencoba lagi.');
            }
            $this->service->save($user, $section, $action, $id, $request->fields());
        } catch (OperationError $error) {
            return $this->page($request, $moduleKey, $tab, [
                'message' => $error->getMessage(),
                'errors' => $error->errors, 'detailErrors' => $error->detailErrors, 'action' => $action,
                'id' => $id, 'input' => $request->fields(),
            ]);
        }

        $this->session->completeForm($formKey);
        $this->session->flash(match ($action) {
            'cancel' => 'Transaksi berhasil dibatalkan.',
            'delete' => 'Data berhasil dihapus.',
            default => 'Data berhasil disimpan.',
        });
        return Response::redirect($path);
    }
}
