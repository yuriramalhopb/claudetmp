<?php
declare(strict_types=1);

namespace Lnk\Auth;

use Lnk\Auditoria\Auditoria;
use Lnk\Nucleo\{ErroHttp, ErroValidacao, Sessao, Texto};
use Lnk\Rede\IpCliente;
use Lnk\Seguranca\{Cofre, Totp};

final class Autenticacao
{
    private const MAX_FALHAS = 5;
    private const JANELA_MIN = 15;

    private ?array $usuario = null;

    public function __construct(
        private Usuarios $usuarios,
        private Sessao $sessao,
        private Auditoria $auditoria,
        private IpCliente $ip,
        private Cofre $cofre,
    ) {}

    /** Conferido no banco a cada requisição: desativar ou trocar a senha vale na hora. */
    public function usuario(): ?array
    {
        if ($this->usuario === null && $this->sessao->ativa() && ($s = $this->sessao->get('usuario'))) {
            $u = $this->usuarios->ativoPorId((int) $s['id']);
            if ($u && hash_equals($s['marca'], $this->marca($u['senha_hash']))) {
                $this->usuario = $u;
                $this->auditoria->usuario = $u['login'];
            }
        }
        return $this->usuario;
    }

    public function entrar(string $login, string $senha, string $codigo = ''): array
    {
        $login = Texto::corta($login, 64);
        if ($this->auditoria->falhasDeLogin($this->ip->ip, self::JANELA_MIN) >= self::MAX_FALHAS) {
            $this->auditoria->registrar('login_bloqueado', null, ['login' => $login]);
            throw new ErroValidacao('Muitas tentativas. Aguarde ' . self::JANELA_MIN . ' minutos.');
        }

        $u = $this->usuarios->porLogin($login);
        // Confere sempre um hash, para o tempo de resposta não revelar se o login existe.
        $hash = $u['senha_hash'] ?? '$2y$10$usesomesillystringforeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee';
        if (!Senha::confere($senha, $hash) || !$u || !$u['ativo']) {
            $this->auditoria->registrar('login_falha', null, ['login' => $login]);
            throw new ErroValidacao('Usuário, senha ou código inválidos.');
        }
        if ($u['totp_segredo'] !== null && !$this->segundoFator($u, $codigo)) {
            $this->auditoria->registrar('login_falha', null, ['login' => $login, 'motivo' => 'segundo fator']);
            throw new ErroValidacao('Usuário, senha ou código inválidos.');
        }

        // Converte o hash do sistema antigo no primeiro acesso.
        if (Senha::precisaConverter($u['senha_hash'])) {
            $u['senha_hash'] = password_hash($senha, PASSWORD_DEFAULT);
            $this->usuarios->definirSenha((int) $u['id'], $u['senha_hash']);
        }

        $this->sessao->renovar();
        $this->manter($u);
        $this->usuarios->marcarAcesso((int) $u['id']);
        $this->auditoria->usuario = $u['login'];
        $this->auditoria->registrar('login');
        return $this->usuario = $u;
    }

    /** Confere o código do autenticador e não aceita o mesmo duas vezes. */
    public function segundoFator(array $u, string $codigo): bool
    {
        $segredo = $this->cofre->abrir((string) $u['totp_segredo']);
        $periodo = $segredo === null ? null : Totp::conferir($segredo, $codigo, (int) $u['totp_ultimo']);
        return $periodo !== null && $this->usuarios->usarTotp((int) $u['id'], $periodo);
    }

    /** Grava o usuário na sessão atual (após entrar ou trocar a própria senha). */
    public function manter(array $u): void
    {
        $this->sessao->definir('usuario', ['id' => $u['id'], 'marca' => $this->marca($u['senha_hash'])]);
    }

    public function sair(): void
    {
        if ($this->usuario()) {
            $this->auditoria->registrar('logout');
        }
        $this->sessao->destruir();
    }

    public function exigirAdmin(): array
    {
        $u = $this->usuario();
        if (($u['perfil'] ?? '') !== 'admin') {
            throw new ErroHttp(403, 'Acesso negado', 'Esta área é só para administradores.');
        }
        return $u;
    }

    private function marca(string $hash): string
    {
        return hash('sha256', $hash);
    }
}
