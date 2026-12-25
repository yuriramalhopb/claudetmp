<?php
declare(strict_types=1);

namespace Lnk\Acesso;

use Lnk\Links\Links;
use Lnk\Nucleo\{Banco, Pagina, Requisicao, Texto};
use Lnk\Rede\IpCliente;
use DateTimeImmutable;
use Generator;
use PDO;

/** Tabela <prefixo>log do sistema atual + lnk_acesso_ip (conexão e cadeia de proxy). */
final class RegistroAcessos
{
    public function __construct(private Banco $banco, private Links $links) {}

    public function registrar(string $keyword, IpCliente $ip, Requisicao $req): void
    {
        $this->banco->transacao(function () use ($keyword, $ip, $req) {
            $this->banco->executar(
                "INSERT INTO {$this->banco->tabela('log')}
                    (click_time, shorturl, referrer, user_agent, ip_address, country_code) VALUES (?,?,?,?,?,'')",
                [
                    date('Y-m-d H:i:s'),
                    $keyword,
                    Texto::corta($req->servidor('HTTP_REFERER') ?: 'direct', 200),
                    $req->navegador() ?: '-',
                    $ip->ip,
                ]
            );
            $this->banco->executar(
                'INSERT INTO lnk_acesso_ip (click_id, ip_conexao, cadeia_proxy) VALUES (?,?,?)',
                [$this->banco->pdo()->lastInsertId(), $ip->conexao, $ip->cadeia]
            );
            $this->links->contarClique($keyword);
        });
    }

    /** @return array<string,int> últimos 30 dias, incluindo os zerados */
    public function porDia(?string $keyword = null): array
    {
        $inicio = new DateTimeImmutable('today -29 days');
        $dias = [];
        for ($i = 0; $i < 30; $i++) {
            $dias[$inicio->modify("+$i days")->format('Y-m-d')] = 0;
        }
        $sql = "SELECT DATE(click_time) AS dia, COUNT(*) AS n FROM {$this->banco->tabela('log')} WHERE click_time >= ?";
        $params = [$inicio->format('Y-m-d 00:00:00')];
        if ($keyword !== null) {
            $sql .= ' AND shorturl = ?';
            $params[] = $keyword;
        }
        foreach ($this->banco->linhas("$sql GROUP BY dia", $params) as $r) {
            if (isset($dias[$r['dia']])) {
                $dias[$r['dia']] = (int) $r['n'];
            }
        }
        return $dias;
    }

    public function maisAcessadasDesde(string $desde, int $limite = 10): array
    {
        return $this->banco->linhas(
            "SELECT t.shorturl AS keyword, u.url, t.n AS clicks
               FROM (SELECT shorturl, COUNT(*) AS n FROM {$this->banco->tabela('log')} WHERE click_time >= ?
                      GROUP BY shorturl ORDER BY n DESC LIMIT $limite) t
               LEFT JOIN {$this->banco->tabela('url')} u ON u.keyword = t.shorturl ORDER BY t.n DESC",
            [$desde]
        );
    }

    public function resumo(string $keyword): array
    {
        return $this->banco->linha(
            "SELECT COUNT(*) AS acessos, COUNT(DISTINCT ip_address) AS ips, MAX(click_time) AS ultimo
               FROM {$this->banco->tabela('log')} WHERE shorturl = ?",
            [$keyword]
        );
    }

    public function porIp(string $keyword, int $limite = 10): array
    {
        return $this->banco->linhas(
            "SELECT ip_address, COUNT(*) AS n, MAX(click_time) AS ultimo FROM {$this->banco->tabela('log')}
              WHERE shorturl = ? GROUP BY ip_address ORDER BY n DESC LIMIT $limite",
            [$keyword]
        );
    }

    /** @param array{k?:string,ip?:string,de?:string,ate?:string} $filtro */
    public function buscar(array $filtro, int $pagina): Pagina
    {
        [$sql, $params] = $this->consulta($filtro);
        return $this->banco->pagina($sql, $params, $pagina);
    }

    /** Lê linha a linha, sem carregar tudo na memória. */
    public function exportar(array $filtro, int $maximo = 100000): Generator
    {
        [$sql, $params] = $this->consulta($filtro);
        $this->banco->pdo()->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        yield from $this->banco->executar("$sql LIMIT $maximo", $params);
    }

    private function consulta(array $filtro): array
    {
        $sql = "SELECT l.*, a.ip_conexao, a.cadeia_proxy FROM {$this->banco->tabela('log')} l
                LEFT JOIN lnk_acesso_ip a ON a.click_id = l.click_id WHERE 1=1";
        $params = [];
        $condicoes = ['k' => 'l.shorturl = ?', 'ip' => 'l.ip_address = ?', 'de' => 'l.click_time >= ?', 'ate' => 'l.click_time <= ?'];
        foreach ($condicoes as $campo => $condicao) {
            if (($filtro[$campo] ?? '') !== '') {
                $sql .= " AND $condicao";
                $params[] = $filtro[$campo] . match ($campo) { 'de' => ' 00:00:00', 'ate' => ' 23:59:59', default => '' };
            }
        }
        return [$sql . ' ORDER BY l.click_id DESC', $params];
    }
}
