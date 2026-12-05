<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Controllers\{AuditController, AuthController, DashboardController, NotificationController, UserController};
use App\Core\{HttpError, Router, Session, View};

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with((string) env('APP_URL'), 'https://');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
if ($https) {
    header('Strict-Transport-Security: max-age=31536000');
}

set_exception_handler(static function (Throwable $e): void {
    $status = $e instanceof HttpError ? $e->status : 500;
    if ($status >= 500) {
        app_log($e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    }
    $msg = $status >= 500 ? (env_bool('APP_DEBUG') ? $e->getMessage() : 'Erro interno. Tente novamente; se persistir, avise o administrador.') : $e->getMessage();
    View::render('errors/error', ['title' => "Erro {$status}", 'status' => $status, 'message' => $msg, 'user' => \App\Services\Auth::user(), 'nav' => '', 'canEdit' => \App\Services\Auth::canEdit(), 'isFull' => \App\Services\Auth::isFull()], 'layout', $status);
});

Session::start();

$r = new Router();
$r->add('GET', '/healthz', static function (): void { header('Content-Type: text/plain'); echo "ok\n"; }, true);
$r->add('GET', '/readyz', static function (): void {
    header('Content-Type: text/plain');
    try {
        \App\Core\Db::val('SELECT 1');
        echo "ok\n";
    } catch (Throwable $e) {
        http_response_code(503);
        app_log('readyz: ' . $e->getMessage());
        echo "banco indisponível\n";
    }
}, true);
$r->add('GET', '/login', [new AuthController(), 'form'], true);
$r->add('POST', '/login', [new AuthController(), 'login'], true);
$r->add('POST', '/logout', [new AuthController(), 'logout']);
$r->add('GET', '/', [new DashboardController(), 'index']);
$r->add('GET', '/usuarios', [new UserController(), 'index']);
$r->add('GET', '/usuarios/{sam}', [new UserController(), 'show']);
$r->add('GET', '/usuarios/{sam}/editar', [new UserController(), 'edit']);
$r->add('POST', '/usuarios/{sam}/editar', [new UserController(), 'update']);
$r->add('GET', '/auditoria', [new AuditController(), 'index']);
$r->add('GET', '/auditoria/exportar', [new AuditController(), 'export']);
$r->add('GET', '/notificacoes', [new NotificationController(), 'index']);
$r->add('POST', '/notificacoes', [new NotificationController(), 'store']);
$r->add('POST', '/notificacoes/teste', [new NotificationController(), 'test']);
$r->add('POST', '/notificacoes/reenviar', [new NotificationController(), 'flush']);
$r->add('POST', '/notificacoes/{id}/alternar', [new NotificationController(), 'toggle']);
$r->add('POST', '/notificacoes/{id}/remover', [new NotificationController(), 'delete']);

$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
$r->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
