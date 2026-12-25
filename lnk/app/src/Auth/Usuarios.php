<?php
declare(strict_types=1);

namespace Lnk\Auth;

use Lnk\Nucleo\{Banco, ErroValidacao};

/** Usuários são desativados, nunca apagados. */
final class Usuarios
{
    public function __construct(private Banco $banco) {}

    public function ativoPorId(int $id): ?array
    {
        return $this->banco->linha('SELECT * FROM lnk_usuario WHERE id = ? AND ativo = 1', [$id]);
    }

    public function porId(int $id): ?array
    {
        return $this->banco->linha('SELECT * FROM lnk_usuario WHERE id = ?', [$id]);
    }

    public function porLogin(string $login): ?array
    {
        return $this->banco->linha('SELECT * FROM lnk_usuario WHERE login = ?', [$login]);
    }

    public function todos(): array
    {
        return $this->banco->linhas('SELECT * FROM lnk_usuario ORDER BY ativo DESC, login');
    }

    public function criar(string $login, string $hash, string $perfil): void
    {
        if (!preg_match('/^[A-Za-z0-9._-]{2,64}$/', $login)) {
            throw new ErroValidacao('Login: de 2 a 64 letras, números, ponto, hífen ou _.');
        }
        if ($this->porLogin($login)) {
            throw new ErroValidacao('Esse login já existe.');
        }
        $this->banco->executar(
            'INSERT INTO lnk_usuario (login, senha_hash, perfil, ativo, criado_em) VALUES (?,?,?,1,?)',
            [$login, $hash, $perfil === 'admin' ? 'admin' : 'usuario', date('Y-m-d H:i:s')]
        );
    }

    public function definirSenha(int $id, string $hash): void
    {
        $this->banco->executar('UPDATE lnk_usuario SET senha_hash = ? WHERE id = ?', [$hash, $id]);
    }

    public function definirAtivo(int $id, bool $ativo): void
    {
        $this->banco->executar('UPDATE lnk_usuario SET ativo = ? WHERE id = ?', [(int) $ativo, $id]);
    }

    public function definirPerfil(int $id, string $perfil): void
    {
        $this->banco->executar('UPDATE lnk_usuario SET perfil = ? WHERE id = ?', [$perfil === 'admin' ? 'admin' : 'usuario', $id]);
    }

    /** @param string|null $segredoCifrado null desliga o segundo fator */
    public function definirTotp(int $id, ?string $segredoCifrado, int $ultimo = 0): void
    {
        $this->banco->executar('UPDATE lnk_usuario SET totp_segredo = ?, totp_ultimo = ? WHERE id = ?', [$segredoCifrado, $ultimo, $id]);
    }

    /** Marca o código como usado; false se outra requisição usou antes. */
    public function usarTotp(int $id, int $periodo): bool
    {
        return $this->banco->executar(
            'UPDATE lnk_usuario SET totp_ultimo = ? WHERE id = ? AND totp_ultimo < ?',
            [$periodo, $id, $periodo]
        )->rowCount() === 1;
    }

    public function marcarAcesso(int $id): void
    {
        $this->banco->executar('UPDATE lnk_usuario SET ultimo_login = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    }
}
