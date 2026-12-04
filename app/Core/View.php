<?php

declare(strict_types=1);

namespace Farmtech\Core;

use Throwable;

final class View
{
    public function __construct(private readonly string $directory, private readonly Session $session)
    {
    }

    public function page(string $template, array $data = [], int $status = 200, array $headers = []): Response
    {
        $data += ['title' => 'Farmtech', 'user' => null, 'active' => '', 'crumb' => null];
        $data['csrf'] = $this->session->token();
        $data['flash'] = $data['flash'] ?? $this->session->takeFlash();
        $data['content'] = $this->render($template, $data);
        return new Response($this->render('layouts/application', $data), $status, $headers);
    }

    public function partial(string $template, array $data = []): void
    {
        echo $this->render('components/' . $template, $data);
    }

    private function render(string $template, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $this->directory . '/' . $template . '.php';
            return (string) ob_get_clean();
        } catch (Throwable $error) {
            ob_end_clean();
            throw $error;
        }
    }
}
