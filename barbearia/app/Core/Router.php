<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{0:string,1:string,2:array,3:?array}> */
    private array $routes = [];

    /**
     * $roles: null = público; [] = qualquer usuário logado; ['admin', ...] = só esses perfis.
     */
    public function add(string $method, string $path, array $handler, ?array $roles = null): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '/?$#';
        $this->routes[] = [$method, $regex, $handler, $roles];
    }

    public function get(string $path, array $handler, ?array $roles = null): void
    {
        $this->add('GET', $path, $handler, $roles);
    }

    public function post(string $path, array $handler, ?array $roles = null): void
    {
        $this->add('POST', $path, $handler, $roles);
    }

    public function dispatch(Request $req): void
    {
        $pathMatched = false;
        foreach ($this->routes as [$method, $regex, $handler, $roles]) {
            if (!preg_match($regex, $req->path, $m)) {
                continue;
            }
            $pathMatched = true;
            if ($method !== $req->method) {
                continue;
            }
            if ($roles !== null) {
                $user = Auth::user();
                if (!$user) {
                    if ($req->method === 'GET' && !str_starts_with($req->path, '/api/')) {
                        header('Location: ' . url('/login?next=' . rawurlencode($req->path)));
                        exit;
                    }
                    throw new HttpException(401, 'Faça login para continuar.');
                }
                if ($roles && !in_array($user['role'], $roles, true)) {
                    throw new HttpException(403, 'Você não tem permissão para acessar esta área.');
                }
            }
            if ($req->method === 'POST') {
                Csrf::verify($req);
            }
            $params = [];
            foreach ($m as $k => $v) {
                if (is_string($k)) {
                    $params[] = ($k === 'id' || str_ends_with($k, 'Id')) && ctype_digit($v) ? (int)$v : $v;
                }
            }
            [$class, $action] = $handler;
            $controller = new $class($req);
            $out = $controller->$action(...$params);
            if (is_string($out)) {
                echo $out;
            }
            return;
        }
        throw new HttpException($pathMatched ? 405 : 404);
    }
}
