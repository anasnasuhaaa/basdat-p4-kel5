<?php

declare(strict_types=1);

use Farmtech\Core\HttpException;
use Farmtech\Core\Request;
use Farmtech\Core\Response;
use Farmtech\Core\Router;
use Farmtech\Core\Session;
use Farmtech\Core\Validator;
use Farmtech\Middleware\CsrfMiddleware;
use Farmtech\Services\LoginRateLimiter;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/bootstrap/helpers.php';
$checks = [];
$assert = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $checks[] = $message;
};
$expectHttp = static function (callable $run, int $status) use ($assert): void {
    try {
        $run();
        throw new RuntimeException("Status {$status} tidak diterima");
    } catch (HttpException $error) {
        $assert($error->status === $status, "Status {$status}");
    }
};
$router = new Router();
$router->add('GET', '/populasi/{id}', static fn (Request $request, array $params): Response => new Response($params['id']));
$_SERVER['REQUEST_URI'] = '/populasi/abc';
$_SERVER['REQUEST_METHOD'] = 'GET';
$assert($router->dispatch(new Request())->body === 'abc', 'Router meneruskan parameter ke controller');
$_SERVER['REQUEST_METHOD'] = 'POST';
$expectHttp(static fn () => $router->dispatch(new Request()), 405);
$_SERVER['REQUEST_URI'] = '/tidak-ada';
$expectHttp(static fn () => $router->dispatch(new Request()), 404);
try {
    Response::redirect('//example.test');
    throw new RuntimeException('Redirect luar host diterima');
} catch (InvalidArgumentException) {
    $assert(true, 'Redirect luar host ditolak');
}
$_GET['q'] = "a\0";
$assert((new Request())->query('q') === '', 'Filter dengan byte NUL ditangani secara aman');
$assert(e('<b>"data"&</b>') === '&lt;b&gt;&quot;data&quot;&amp;&lt;/b&gt;', 'Karakter HTML di-escape saat ditampilkan');
$assert(decimalLabel('12345678901234.09', 2) === '12.345.678.901.234,09', 'Nominal desimal ditampilkan tanpa konversi floating point');

$field = ['type' => 'number', 'scale' => 2, 'digits' => 14, 'positive' => true, 'required' => true];
$assert(Validator::fields(['nominal' => $field], ['nominal' => '12345678901234.09'])[0]['nominal'] === '12345678901234.09',
    'Validasi mempertahankan presisi PostgreSQL numeric');
foreach (['1e3', '-1', '0.00', '4.321', ['5']] as $input) {
    $assert(isset(Validator::fields(['nominal' => $field], ['nominal' => $input])[1]['nominal']), 'Format atau batas nominal yang salah ditolak');
}
$assert(Validator::date('2024-02-29') && !Validator::date('2026-02-29'), 'Validasi kalender termasuk tahun kabisat');

$sessionDirectory = sys_get_temp_dir() . '/farmtech-unit-' . bin2hex(random_bytes(6));
mkdir($sessionDirectory, 0700);
session_save_path($sessionDirectory);
$sessionConfig = ['sessionLifetime' => 120, 'sessionName' => 'farmtech_unit_session', 'url' => 'http://localhost'];
$session = new Session($sessionConfig);
try {
    $middleware = new CsrfMiddleware($session);
    unset($_POST['_csrf']);
    $expectHttp(static fn () => $middleware(new Request(), static fn () => new Response()), 403);
    $_POST['_csrf'] = $session->token();
    $assert($middleware(new Request(), static fn () => new Response('aman'))->body === 'aman', 'Token CSRF valid diterima');
    $form = $session->issueForm('/pakan/masuk');
    $assert($session->formAvailable('/pakan/masuk', $form) && !$session->formAvailable('/produksi-telur/panen', $form),
        'Token pencatatan dibatasi menurut formulir');
    $session->completeForm($form);
    $assert(!$session->formAvailable('/pakan/masuk', $form), 'Formulir yang selesai tidak dapat dikirim ulang');
    $beforeLogin = session_id();
    $session->login('user-test');
    $assert($session->userId() === 'user-test' && $beforeLogin !== session_id(), 'Login mengganti ID sesi');
    $previous = session_id();
    $_SESSION['last_activity'] = time() - 121;
    session_write_close();
    session_id($previous);
    $expired = new Session($sessionConfig);
    $assert($expired->userId() === null && session_id() !== $previous, 'Sesi kedaluwarsa kehilangan identitas');
    $limiter = new LoginRateLimiter($sessionDirectory . '/attempts.json');
    for ($i = 0; $i < 8; $i++) {
        if (!$limiter->attempt('127.0.0.1', 'demo@example.test')) {
            throw new RuntimeException('Pembatas login aktif sebelum ambang');
        }
    }
    $assert(!$limiter->attempt('127.0.0.2', 'demo@example.test'), 'Percobaan login dibatasi untuk akun lintas IP');
} finally {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    foreach (glob($sessionDirectory . '/*') as $file) {
        unlink($file);
    }
    rmdir($sessionDirectory);
}

foreach ($checks as $message) {
    echo "LULUS: {$message}\n";
}
