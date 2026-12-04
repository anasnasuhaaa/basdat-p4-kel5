<?php

declare(strict_types=1);

namespace Farmtech\Controllers;

use Farmtech\Core\Request;
use Farmtech\Core\Response;
use Farmtech\Core\Session;
use Farmtech\Core\View;
use Farmtech\Services\AuthService;
use Farmtech\Services\OperationError;
use Farmtech\Services\SectionService;

final class IncomeController
{
    private const FIELDS = [
        'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => true],
        'nominal' => ['label' => 'Nominal (Rp)', 'type' => 'number', 'scale' => 2, 'digits' => 14, 'positive' => true, 'required' => true],
        'keterangan' => ['label' => 'Keterangan', 'type' => 'textarea', 'required' => false],
    ];

    public function __construct(
        private readonly SectionService $service,
        private readonly AuthService $auth,
        private readonly View $view,
        private readonly Session $session,
    ) {
    }

    public function page(array $feedback = []): Response
    {
        return $this->view->page('finance/income', [
            'title' => 'Catat Pemasukan', 'active' => 'pemasukan', 'user' => $this->auth->user(),
            'fields' => self::FIELDS, 'formKey' => $this->session->issueForm('/pemasukan'), 'feedback' => $feedback,
        ], $feedback === [] ? 200 : 422);
    }

    public function save(Request $request): Response
    {
        $formKey = $request->input('_form');
        try {
            if (!$this->session->formAvailable('/pemasukan', $formKey)) {
                throw new OperationError('Formulir sudah dikirim atau kedaluwarsa.');
            }
            $this->service->save($this->auth->user(), [
                'fields' => self::FIELDS, 'call' => ['create_abk_income', ['tanggal', 'nominal', 'keterangan']],
            ], 'create', '', $request->fields());
        } catch (OperationError $error) {
            return $this->page(['message' => $error->getMessage(), 'errors' => $error->errors, 'input' => $request->fields()]);
        }
        $this->session->completeForm($formKey);
        $this->session->flash('Pemasukan lainnya berhasil dicatat.');
        return Response::redirect('/pemasukan');
    }
}
