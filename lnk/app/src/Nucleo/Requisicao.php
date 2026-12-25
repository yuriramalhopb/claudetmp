<?php
declare(strict_types=1);

namespace Lnk\Nucleo;

final class Requisicao
{
    public function __construct(
        private array $get,
        private array $post,
        private array $server,
        private string $corpo = '',
    ) {}

    public static function atual(): self
    {
        return new self($_GET, $_POST, $_SERVER, (string) file_get_contents('php://input', false, null, 0, 200000));
    }

    public function metodo(): string
    {
        return $this->server['REQUEST_METHOD'] ?? 'GET';
    }

    public function ehPost(): bool
    {
        return $this->metodo() === 'POST';
    }

    public function caminho(): string
    {
        return rawurldecode((string) parse_url($this->server['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    }

    /** Parâmetro GET como texto (ignora arrays enviados de propósito). */
    public function get(string $nome): string
    {
        return is_string($this->get[$nome] ?? null) ? trim($this->get[$nome]) : '';
    }

    public function post(string $nome): string
    {
        return is_string($this->post[$nome] ?? null) ? trim($this->post[$nome]) : '';
    }

    /** Senhas não sofrem trim. */
    public function senha(string $nome): string
    {
        return is_string($this->post[$nome] ?? null) ? $this->post[$nome] : '';
    }

    /** Data AAAA-MM-DD ou vazio. */
    public function data(string $nome): string
    {
        $v = $this->get($nome);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
    }

    public function todosGet(): array
    {
        return array_filter($this->get, 'is_string');
    }

    public function servidor(string $nome): string
    {
        return (string) ($this->server[$nome] ?? '');
    }

    /** Campos de texto enviados à API, em formulário ou JSON. @return array<string,string> */
    public function dados(): array
    {
        $json = str_contains($this->servidor('CONTENT_TYPE'), 'json') ? json_decode($this->corpo, true) : null;
        $dados = is_array($json) ? $json : $this->post;
        return array_map(
            fn ($v) => trim((string) $v),
            array_filter($dados, fn ($v) => is_string($v) || is_int($v) || is_bool($v))
        );
    }

    public function tokenApi(): string
    {
        // No Apache com CGI/FastCGI o cabeçalho chega como REDIRECT_HTTP_AUTHORIZATION.
        $auth = $this->servidor('HTTP_AUTHORIZATION') ?: $this->servidor('REDIRECT_HTTP_AUTHORIZATION');
        return preg_match('/^Bearer\s+(\S+)$/i', $auth, $m) ? $m[1] : $this->servidor('HTTP_X_API_TOKEN');
    }

    public function navegador(): string
    {
        return Texto::corta($this->servidor('HTTP_USER_AGENT'), 255);
    }
}
