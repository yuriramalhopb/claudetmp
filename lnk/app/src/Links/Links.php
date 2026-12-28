<?php
declare(strict_types=1);

namespace Lnk\Links;

use Lnk\Nucleo\{Banco, Pagina, Texto};
use PDOException;

/** Tabela <prefixo>url do sistema atual. */
final class Links
{
    public function __construct(private Banco $banco) {}

    public function buscar(string $keyword): ?array
    {
        if ($keyword === '' || !mb_check_encoding($keyword, 'UTF-8') || mb_strlen($keyword) > 100) {
            return null;
        }
        return $this->banco->linha("SELECT * FROM {$this->banco->tabela('url')} WHERE keyword = ?", [$keyword]);
    }

    /** @return bool false quando a chave já existe */
    public function inserir(string $keyword, string $url, string $titulo, string $ip): bool
    {
        try {
            $this->banco->executar(
                "INSERT INTO {$this->banco->tabela('url')} (keyword, url, title, timestamp, ip, clicks) VALUES (?,?,?,?,?,0)",
                [$keyword, $url, $titulo, date('Y-m-d H:i:s'), $ip]
            );
            return true;
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? 0) === 1062) {
                return false;
            }
            throw $ex;
        }
    }

    /** Quem criou, quando e de onde. Null para links criados pelo sistema antigo. */
    public function autoria(string $keyword): ?array
    {
        return $this->banco->linha(
            "SELECT usuario, data_hora, ip FROM lnk_auditoria WHERE keyword = ? AND acao = 'url_criada' ORDER BY id LIMIT 1",
            [$keyword]
        );
    }

    public function atualizarDestino(string $keyword, string $url, ?string $titulo): void
    {
        $this->banco->executar("UPDATE {$this->banco->tabela('url')} SET url = ?, title = ? WHERE keyword = ?", [$url, $titulo, $keyword]);
    }

    /** URLs criadas por um usuário nesta versão (o sistema antigo não guardava o autor). */
    public function criadasPor(string $usuario, int $pagina): Pagina
    {
        $agora = date('Y-m-d H:i:s');
        return $this->banco->pagina(
            'SELECT u.keyword, u.url, u.title, u.timestamp, u.clicks, ' . Regras::sqlVigente('bloqueio') . ' AS bloqueada, '
            . Regras::sqlVigente('inativacao') . " AS inativa
               FROM lnk_auditoria a JOIN {$this->banco->tabela('url')} u ON u.keyword = a.keyword
              WHERE a.usuario = ? AND a.acao = 'url_criada' AND NOT " . Regras::sqlExcluida() . "
              ORDER BY a.id DESC",
            [$agora, $agora, $agora, $agora, $usuario, $agora],
            $pagina
        );
    }

    /** Só conta quem criou pela versão nova; links do sistema antigo e da API não têm dono. */
    public function criadoPor(string $keyword, string $usuario): bool
    {
        return (bool) $this->banco->valor(
            "SELECT 1 FROM lnk_auditoria WHERE keyword = ? AND acao = 'url_criada' AND usuario = ? LIMIT 1",
            [$keyword, $usuario]
        );
    }

    public function contarClique(string $keyword): void
    {
        $this->banco->executar("UPDATE {$this->banco->tabela('url')} SET clicks = clicks + 1 WHERE keyword = ?", [$keyword]);
    }

    public function totais(): array
    {
        return $this->banco->linha("SELECT COUNT(*) AS urls, COALESCE(SUM(clicks),0) AS cliques FROM {$this->banco->tabela('url')}");
    }

    public function maisAcessadas(int $limite = 10): array
    {
        return $this->banco->linhas(
            "SELECT keyword, url, clicks FROM {$this->banco->tabela('url')} ORDER BY clicks DESC LIMIT " . $limite
        );
    }

    /**
     * @param string $status '', 'bloqueada', 'inativa' ou 'excluida'
     * @param string $ordem  'recentes' ou 'acessos'
     */
    public function listar(string $busca, string $status, string $ordem, int $pagina, string $criador = ''): Pagina
    {
        $agora = date('Y-m-d H:i:s');
        $sql = 'SELECT u.keyword, u.url, u.title, u.timestamp, u.clicks, u.ip, '
             . "(SELECT a.usuario FROM lnk_auditoria a WHERE a.keyword = u.keyword AND a.acao = 'url_criada' ORDER BY a.id LIMIT 1) AS criador, "
             . Regras::sqlVigente('bloqueio') . ' AS bloqueada, '
             . Regras::sqlVigente('inativacao') . ' AS inativa, '
             . Regras::sqlExcluida() . " AS excluida FROM {$this->banco->tabela('url')} u WHERE 1=1";
        $params = [$agora, $agora, $agora, $agora, $agora];

        if ($busca !== '') {
            // As colunas são utf8mb4_bin; o COLLATE faz a busca ignorar maiúsculas.
            $sql .= ' AND (u.keyword COLLATE utf8mb4_unicode_ci LIKE ? OR u.url COLLATE utf8mb4_unicode_ci LIKE ? OR u.title LIKE ?)';
            array_push($params, Texto::like($busca), Texto::like($busca), Texto::like($busca));
        }
        if ($criador !== '') {
            $sql .= " AND u.keyword IN (SELECT keyword FROM lnk_auditoria WHERE usuario = ? AND acao = 'url_criada')";
            $params[] = $criador;
        }
        if ($status === 'bloqueada' || $status === 'inativa') {
            $sql .= ' AND ' . Regras::sqlVigente($status === 'bloqueada' ? 'bloqueio' : 'inativacao');
            array_push($params, $agora, $agora);
        }
        if ($status === 'excluida') {
            $sql .= ' AND ' . Regras::sqlExcluida();
            $params[] = $agora;
        }
        $sql .= $ordem === 'acessos' ? ' ORDER BY u.clicks DESC, u.keyword' : ' ORDER BY u.timestamp DESC, u.keyword';

        return $this->banco->pagina($sql, $params, $pagina);
    }
}
