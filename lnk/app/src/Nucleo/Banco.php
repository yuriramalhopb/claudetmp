<?php
declare(strict_types=1);

namespace Lnk\Nucleo;

use PDO;
use PDOStatement;
use Throwable;

final class Banco
{
    private ?PDO $pdo = null;

    public function __construct(private Config $config) {}

    public function pdo(): PDO
    {
        return $this->pdo ??= new PDO(
            sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $this->config->get('DB_HOST', '127.0.0.1'),
                $this->config->get('DB_PORT', '3306'),
                $this->config->get('DB_NAME')
            ),
            $this->config->get('DB_USER'),
            $this->config->get('DB_PASS'),
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }

    /** Tabelas que já existem (url, log, options), com o prefixo do sistema atual. */
    public function tabela(string $nome): string
    {
        return preg_replace('/[^A-Za-z0-9_]/', '', $this->config->get('DB_PREFIX', 'yourls_')) . $nome;
    }

    public function executar(string $sql, array $params = []): PDOStatement
    {
        $st = $this->pdo()->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public function linha(string $sql, array $params = []): ?array
    {
        return $this->executar($sql, $params)->fetch() ?: null;
    }

    public function linhas(string $sql, array $params = []): array
    {
        return $this->executar($sql, $params)->fetchAll();
    }

    public function valor(string $sql, array $params = []): mixed
    {
        $v = $this->executar($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Busca uma linha a mais para saber se há próxima página, sem contar a tabela inteira. */
    public function pagina(string $sql, array $params, int $numero, int $porPagina = 50): Pagina
    {
        $numero = max(1, min($numero, 100000));
        $linhas = $this->linhas($sql . ' LIMIT ' . ($porPagina + 1) . ' OFFSET ' . (($numero - 1) * $porPagina), $params);
        return new Pagina(array_slice($linhas, 0, $porPagina), $numero, count($linhas) > $porPagina);
    }

    /** Lê linha a linha, sem carregar o resultado inteiro na memória. */
    public function fluxo(string $sql, array $params = []): PDOStatement
    {
        $this->pdo()->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        return $this->executar($sql, $params);
    }

    public function transacao(callable $fn): void
    {
        if ($this->pdo()->inTransaction()) { // já dentro de uma: participa dela
            $fn();
            return;
        }
        $this->pdo()->beginTransaction();
        try {
            $fn();
            $this->pdo()->commit();
        } catch (Throwable $ex) {
            $this->pdo()->rollBack();
            throw $ex;
        }
    }
}
