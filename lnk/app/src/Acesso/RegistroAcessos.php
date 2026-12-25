<?php
declare(strict_types=1);

namespace Lnk\Acesso;

use Lnk\Links\Links;
use Lnk\Nucleo\{Banco, Pagina, Requisicao, Texto};
use Lnk\Rede\IpCliente;
use DateTimeImmutable;
use Generator;

/** Pessoas vão para <prefixo>log + lnk_acesso_ip; robôs e prévias, para lnk_acesso_robo (não contam). */
final class RegistroAcessos
{
    public function __construct(private Banco $banco, private Links $links) {}

    public function registrar(string $keyword, IpCliente $ip, Requisicao $req): void
    {
        $origem = Texto::corta($req->servidor('HTTP_REFERER') ?: 'direct', 200);
        if (Robo::reconhece($req->navegador())) {
            $this->banco->executar(
                'INSERT INTO lnk_acesso_robo (click_time, shorturl, referrer, user_agent, ip_address, ip_conexao, cadeia_proxy)
                 VALUES (?,?,?,?,?,?,?)',
                [date('Y-m-d H:i:s'), $keyword, $origem, $req->navegador(), $ip->ip, $ip->conexao, $ip->cadeia]
            );
            return;
        }
        $this->banco->transacao(function () use ($keyword, $ip, $req, $origem) {
            $this->banco->executar(
                "INSERT INTO {$this->banco->tabela('log')}
                    (click_time, shorturl, referrer, user_agent, ip_address, country_code) VALUES (?,?,?,?,?,'')",
                [
                    date('Y-m-d H:i:s'),
                    $keyword,
                    $origem,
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

    /**
     * Hoje, 7 e 30 dias, cada um contra o mesmo intervalo imediatamente anterior (até a mesma hora).
     * @return array<int,array{atual:int,antes:int}>
     */
    public function comparativo(): array
    {
        $agora = new DateTimeImmutable();
        $hoje = $agora->setTime(0, 0);
        $formato = 'Y-m-d H:i:s';
        $colunas = $params = [];
        foreach ([1, 7, 30] as $n) {
            $inicio = $hoje->modify('-' . ($n - 1) . ' days');
            $colunas[] = "SUM(click_time BETWEEN ? AND ?) AS atual$n, SUM(click_time BETWEEN ? AND ?) AS antes$n";
            array_push(
                $params,
                $inicio->format($formato), $agora->format($formato),
                $inicio->modify("-$n days")->format($formato), $agora->modify("-$n days")->format($formato)
            );
        }
        $params[] = $hoje->modify('-59 days')->format($formato);
        $r = $this->banco->linha(
            'SELECT ' . implode(', ', $colunas) . " FROM {$this->banco->tabela('log')} WHERE click_time >= ?",
            $params
        );
        $saida = [];
        foreach ([1, 7, 30] as $n) {
            $saida[$n] = ['atual' => (int) $r["atual$n"], 'antes' => (int) $r["antes$n"]];
        }
        return $saida;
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

    public function robosDaUrl(string $keyword): int
    {
        return (int) $this->banco->valor('SELECT COUNT(*) FROM lnk_acesso_robo WHERE shorturl = ?', [$keyword]);
    }

    /** @param array{tipo?:string,k?:string,ip?:string,de?:string,ate?:string} $filtro */
    public function buscar(array $filtro, int $pagina): Pagina
    {
        [$sql, $params] = $this->consulta($filtro);
        return $this->banco->pagina($sql, $params, $pagina);
    }

    public function exportar(array $filtro): Generator
    {
        [$sql, $params] = $this->consulta($filtro);
        yield from $this->banco->fluxo($sql, $params);
    }

    private function consulta(array $filtro): array
    {
        $sql = ($filtro['tipo'] ?? '') === 'robos'
            ? 'SELECT l.* FROM lnk_acesso_robo l WHERE 1=1'
            : "SELECT l.*, a.ip_conexao, a.cadeia_proxy FROM {$this->banco->tabela('log')} l
               LEFT JOIN lnk_acesso_ip a ON a.click_id = l.click_id WHERE 1=1";
        $params = [];
        $condicoes = ['k' => 'l.shorturl = ?', 'ip' => 'l.ip_address = ?', 'de' => 'l.click_time >= ?', 'ate' => 'l.click_time <= ?'];
        foreach ($condicoes as $campo => $condicao) {
            if (($filtro[$campo] ?? '') !== '') {
                $sql .= " AND $condicao";
                $params[] = $filtro[$campo] . match ($campo) { 'de' => ' 00:00:00', 'ate' => ' 23:59:59', default => '' };
            }
        }
        $ordem = ($filtro['tipo'] ?? '') === 'robos' ? 'l.id' : 'l.click_id';
        return ["$sql ORDER BY $ordem DESC", $params];
    }
}
