<?php
declare(strict_types=1);

namespace Lnk\Relatorio;

use Lnk\Nucleo\Banco;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;

/** Números de um período escolhido. */
final class Relatorios
{
    public function __construct(private Banco $banco) {}

    public function resumo(DateTimeImmutable $de, DateTimeImmutable $ate): array
    {
        $intervalo = $this->intervalo($de, $ate);
        return $this->banco->linha(
            "SELECT COUNT(*) AS acessos, COUNT(DISTINCT ip_address) AS ips, COUNT(DISTINCT shorturl) AS acessadas
               FROM {$this->banco->tabela('log')} WHERE click_time BETWEEN ? AND ?",
            $intervalo
        ) + [
            'criadas' => (int) $this->banco->valor(
                "SELECT COUNT(*) FROM {$this->banco->tabela('url')} WHERE timestamp BETWEEN ? AND ?",
                $intervalo
            ),
            'robos' => (int) $this->banco->valor('SELECT COUNT(*) FROM lnk_acesso_robo WHERE click_time BETWEEN ? AND ?', $intervalo),
        ];
    }

    /** Por dia; acima de 92 dias, por mês. @return array<string,int> */
    public function serie(DateTimeImmutable $de, DateTimeImmutable $ate): array
    {
        $mensal = self::porMes($de, $ate);
        [$formatoSql, $formato, $passo] = $mensal ? ['%Y-%m', 'Y-m', 'P1M'] : ['%Y-%m-%d', 'Y-m-d', 'P1D'];
        $inicio = $mensal ? $de->modify('first day of this month') : $de;

        $serie = [];
        foreach (new DatePeriod($inicio, new DateInterval($passo), $ate->modify('+1 day')) as $d) {
            $serie[$d->format($formato)] = 0;
        }
        $linhas = $this->banco->linhas(
            "SELECT DATE_FORMAT(click_time, ?) AS periodo, COUNT(*) AS n FROM {$this->banco->tabela('log')}
              WHERE click_time BETWEEN ? AND ? GROUP BY periodo",
            [$formatoSql, ...$this->intervalo($de, $ate)]
        );
        foreach ($linhas as $r) {
            if (isset($serie[$r['periodo']])) {
                $serie[$r['periodo']] = (int) $r['n'];
            }
        }
        return $serie;
    }

    public static function porMes(DateTimeImmutable $de, DateTimeImmutable $ate): bool
    {
        return $de->diff($ate)->days > 92;
    }

    /** @return iterable<array{keyword:string,url:?string,title:?string,acessos:int,ips:int}> */
    public function porUrl(DateTimeImmutable $de, DateTimeImmutable $ate, int $limite = 0): iterable
    {
        $sql = "SELECT t.shorturl AS keyword, u.url, u.title, t.acessos, t.ips
                  FROM (SELECT shorturl, COUNT(*) AS acessos, COUNT(DISTINCT ip_address) AS ips
                          FROM {$this->banco->tabela('log')} WHERE click_time BETWEEN ? AND ?
                         GROUP BY shorturl ORDER BY acessos DESC" . ($limite ? " LIMIT $limite" : '') . ") t
                  LEFT JOIN {$this->banco->tabela('url')} u ON u.keyword = t.shorturl
                 ORDER BY t.acessos DESC";
        return $limite
            ? $this->banco->linhas($sql, $this->intervalo($de, $ate))
            : $this->banco->fluxo($sql, $this->intervalo($de, $ate));
    }

    private function intervalo(DateTimeImmutable $de, DateTimeImmutable $ate): array
    {
        return [$de->format('Y-m-d 00:00:00'), $ate->format('Y-m-d 23:59:59')];
    }
}
