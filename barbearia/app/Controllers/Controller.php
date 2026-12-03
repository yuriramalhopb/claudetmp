<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Session;
use App\Core\View;

abstract class Controller
{
    protected string $layout = 'layouts/site';

    public function __construct(protected Request $req)
    {
    }

    protected function view(string $template, array $data = []): string
    {
        $html = View::render($template, $data, $this->layout);
        Session::forget('old');
        return $html;
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
        exit;
    }

    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** Volta para a página anterior (só se for do mesmo site). */
    protected function back(string $fallback = '/'): never
    {
        $ref = $this->req->header('Referer');
        $host = $this->req->server['HTTP_HOST'] ?? '';
        if ($ref !== '' && $host !== '' && parse_url($ref, PHP_URL_HOST) === explode(':', $host)[0]) {
            $this->redirect($ref);
        }
        $this->redirect($fallback);
    }

    /** Guarda o que foi digitado (menos senhas) para repopular o formulário. */
    protected function remember(): void
    {
        $post = $this->req->post;
        unset($post['password'], $post['password2'], $post['current_password'], $post['_token']);
        Session::put('old', $post);
    }

    protected function fail(string $message, string $to = ''): never
    {
        flash('error', $message);
        $this->remember();
        $to === '' ? $this->back('/') : $this->redirect($to);
    }

    /** Só aceita caminhos internos (evita open redirect). */
    protected function safeNext(string $next, string $default): string
    {
        return ($next !== '' && $next[0] === '/' && !str_starts_with($next, '//') && !str_contains($next, '\\')) ? $next : $default;
    }
}
