<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\Installer;

final class App
{
    public static function run(): void
    {
        Session::start();
        SecurityHeaders::send();
        $req = Request::capture();

        try {
            // Antes da instalação, tudo cai no assistente.
            if (!Installer::installed() && !str_starts_with($req->path, '/instalar') && !self::dbReady()) {
                header('Location: ' . url('/instalar'));
                exit;
            }
            $router = new Router();
            require APP_PATH . '/routes.php';
            $router->dispatch($req);
        } catch (HttpException $e) {
            self::error($e->status, $e->getMessage(), $req);
        } catch (\Throwable $e) {
            error_log('[' . date('c') . '] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            if (env('APP_DEBUG', '0') === '1') {
                self::error(500, $e::class . ': ' . $e->getMessage() . "\n" . $e->getTraceAsString(), $req);
            }
            self::error(500, 'Algo deu errado do nosso lado. Tente de novo em instantes.', $req);
        }
    }

    private static function dbReady(): bool
    {
        try {
            DB::val('SELECT 1 FROM users LIMIT 1');
            @file_put_contents(STORAGE_PATH . '/installed.lock', date('c') . "\n");
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function error(int $status, string $message, Request $req): never
    {
        http_response_code($status);
        $titles = [401 => 'Faça login', 403 => 'Acesso negado', 404 => 'Página não encontrada', 405 => 'Método não permitido', 419 => 'Sessão expirada', 500 => 'Erro inesperado'];
        $message = $message !== '' ? $message : ($status === 404 ? 'Não encontramos o que você procurou.' : '');
        if (str_starts_with($req->path, '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => $message ?: ($titles[$status] ?? 'Erro')], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $layout = str_starts_with($req->path, '/admin') && Auth::user() ? 'layouts/admin' : 'layouts/site';
        try {
            echo View::render('error', ['title' => $titles[$status] ?? 'Erro', 'status' => $status, 'message' => $message, 'nav' => ''], $layout);
        } catch (\Throwable) {
            echo '<h1>' . (int)$status . '</h1><p>' . e($message) . '</p>';
        }
        exit;
    }
}
