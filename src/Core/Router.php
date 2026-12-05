<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var list<array{0:string,1:string,2:callable,3:bool}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler, bool $public = false): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = [$method, $regex, $handler, $public];
    }

    public function dispatch(string $method, string $path): void
    {
        $allowed = false;
        foreach ($this->routes as [$m, $regex, $handler, $public]) {
            if (!preg_match($regex, $path, $mm)) {
                continue;
            }
            $allowed = true;
            if ($m !== $method) {
                continue;
            }
            $params = array_map('urldecode', array_filter($mm, 'is_string', ARRAY_FILTER_USE_KEY));
            if ($method === 'POST' && !Session::checkCsrf($_POST['_csrf'] ?? null)) {
                throw new HttpError(419, 'Sessão expirada ou formulário inválido. Volte e tente de novo.');
            }
            if (!$public && !\App\Services\Auth::check()) {
                header('Location: ' . url('/login'));
                return;
            }
            $handler($params);
            return;
        }
        throw new HttpError($allowed ? 405 : 404, $allowed ? 'Método não permitido.' : 'Página não encontrada.');
    }
}
