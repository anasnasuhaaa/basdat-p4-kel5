<?php

declare(strict_types=1);

namespace Farmtech\Core;

use Throwable;

final class Application
{
    public function __construct(
        private readonly Router $router,
        private readonly View $view,
        private readonly bool $debug,
    ) {
    }

    public function handle(Request $request): Response
    {
        try {
            return $this->router->dispatch($request);
        } catch (HttpException $error) {
            return $this->view->page('errors/http', [
                'title' => (string) $error->status, 'message' => $error->getMessage(), 'code' => $error->status,
            ], $error->status, $error->headers);
        } catch (Throwable $error) {
            $source = $this->debug ? ' ' . basename($error->getFile()) . ':' . $error->getLine() : '';
            error_log('Farmtech ' . $error::class . ' ' . $error->getCode() . $source);
            return $this->view->page('errors/http', [
                'title' => '500', 'message' => 'Terjadi gangguan. Silakan coba lagi.', 'code' => 500,
            ], 500);
        }
    }
}
