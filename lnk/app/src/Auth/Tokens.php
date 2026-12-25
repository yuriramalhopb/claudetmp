<?php
declare(strict_types=1);

namespace Lnk\Auth;

use Lnk\Nucleo\{Banco, ErroValidacao};

/** Tokens da API. O banco guarda só o hash; tokens são desativados, nunca apagados. */
final class Tokens
{
    public function __construct(private Banco $banco) {}

    /** @return string o token, mostrado uma única vez */
    public function criar(string $nome, string $autor): string
    {
        if (!preg_match('/^[A-Za-z0-9._-]{2,50}$/', $nome)) {
            throw new ErroValidacao('Nome: de 2 a 50 letras, números, ponto, hífen ou _.');
        }
        if ($this->banco->valor('SELECT 1 FROM lnk_token WHERE nome = ?', [$nome])) {
            throw new ErroValidacao('Já existe um token com esse nome.');
        }
        $token = 'lnk_' . bin2hex(random_bytes(32));
        $this->banco->executar(
            'INSERT INTO lnk_token (nome, token_hash, ativo, criado_por, criado_em) VALUES (?,?,1,?,?)',
            [$nome, hash('sha256', $token), $autor, date('Y-m-d H:i:s')]
        );
        return $token;
    }

    public function autenticar(string $token): ?array
    {
        $t = $this->banco->linha('SELECT * FROM lnk_token WHERE token_hash = ? AND ativo = 1', [hash('sha256', $token)]);
        if ($t) {
            $this->banco->executar('UPDATE lnk_token SET ultimo_uso = ? WHERE id = ?', [date('Y-m-d H:i:s'), $t['id']]);
        }
        return $t;
    }

    public function porId(int $id): ?array
    {
        return $this->banco->linha('SELECT * FROM lnk_token WHERE id = ?', [$id]);
    }

    public function todos(): array
    {
        return $this->banco->linhas('SELECT * FROM lnk_token ORDER BY ativo DESC, nome');
    }

    public function definirAtivo(int $id, bool $ativo): void
    {
        $this->banco->executar('UPDATE lnk_token SET ativo = ? WHERE id = ?', [(int) $ativo, $id]);
    }
}
