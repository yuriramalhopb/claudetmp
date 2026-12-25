<?php
declare(strict_types=1);

namespace Lnk\Nucleo;

final class Sessao
{
    private const MAX_PARADA = 3600;

    public function __construct(private Config $config) {}

    public function iniciar(): void
    {
        session_name('lnk_sessao');
        session_set_cookie_params([
            'path'     => $this->config->caminhoBase() . '/',
            'httponly' => true,
            'secure'   => str_starts_with($this->config->get('SITE_URL'), 'https://'),
            'samesite' => 'Lax',
        ]);
        session_start();
        if (isset($_SESSION['visto']) && time() - $_SESSION['visto'] > self::MAX_PARADA) {
            $_SESSION = [];
        }
        $_SESSION['visto'] = time();
    }

    public function ativa(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    public function get(string $chave): mixed
    {
        return $_SESSION[$chave] ?? null;
    }

    public function definir(string $chave, mixed $valor): void
    {
        $_SESSION[$chave] = $valor;
    }

    public function renovar(): void
    {
        session_regenerate_id(true);
    }

    public function destruir(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public function aviso(string $mensagem, string $tipo = 'ok'): void
    {
        $_SESSION['avisos'][] = [$tipo, $mensagem];
    }

    public function avisos(): array
    {
        $avisos = $_SESSION['avisos'] ?? [];
        unset($_SESSION['avisos']);
        return $avisos;
    }

    public function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public function csrfConferir(string $recebido): void
    {
        if (!hash_equals($this->csrf(), $recebido)) {
            throw new ErroHttp(400, 'Sessão expirada', 'Volte, atualize a página e tente de novo.');
        }
    }
}
