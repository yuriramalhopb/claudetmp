<?php
declare(strict_types=1);

namespace Lnk\Acesso;

use Lnk\Nucleo\{Banco, Config};

/** De onde vêm, com que aparelho e em que horário. Calculado do log que já existe. */
final class Perfil
{
    private const MAXIMO = 8;

    public function __construct(private Banco $banco, private Config $config) {}

    /** @return array{total:int, horas:array<int,int>, grupos:array<string,array<string,int>>} */
    public function montar(string $de, string $ate, ?string $keyword = null): array
    {
        $horas = array_fill(0, 24, 0);
        foreach ($this->contar('HOUR(click_time)', $de, $ate, $keyword) as $r) {
            $horas[(int) $r['v']] = (int) $r['n'];
        }

        $origens = [];
        foreach ($this->contar('referrer', $de, $ate, $keyword) as $r) {
            $this->somar($origens, $this->origem((string) $r['v']), (int) $r['n']);
        }

        $aparelhos = $navegadores = $sistemas = [];
        foreach ($this->contar('user_agent', $de, $ate, $keyword) as $r) {
            $ua = (string) $r['v'];
            $this->somar($aparelhos, Navegador::aparelho($ua), (int) $r['n']);
            $this->somar($navegadores, Navegador::navegador($ua), (int) $r['n']);
            $this->somar($sistemas, Navegador::sistema($ua), (int) $r['n']);
        }

        return [
            'total'  => array_sum($horas),
            'horas'  => $horas,
            'grupos' => [
                'Origem'    => $this->maiores($origens),
                'Aparelho'  => $this->maiores($aparelhos),
                'Navegador' => $this->maiores($navegadores),
                'Sistema'   => $this->maiores($sistemas),
            ],
        ];
    }

    private function contar(string $expressao, string $de, string $ate, ?string $keyword): array
    {
        $sql = "SELECT $expressao AS v, COUNT(*) AS n FROM {$this->banco->tabela('log')} WHERE click_time BETWEEN ? AND ?";
        $params = [$de, $ate];
        if ($keyword !== null) {
            $sql .= ' AND shorturl = ?';
            $params[] = $keyword;
        }
        return $this->banco->linhas("$sql GROUP BY v", $params);
    }

    private function origem(string $referencia): string
    {
        if ($referencia === '' || $referencia === 'direct') {
            return 'Direto, app ou QR code';
        }
        $host = preg_replace('/^www\./', '', strtolower((string) parse_url($referencia, PHP_URL_HOST)));
        if ($host === '') {
            return 'Outra';
        }
        return $host === strtolower((string) parse_url($this->config->get('SITE_URL'), PHP_URL_HOST)) ? 'Este encurtador' : $host;
    }

    private function somar(array &$lista, string $nome, int $n): void
    {
        $lista[$nome] = ($lista[$nome] ?? 0) + $n;
    }

    /** Os maiores; o restante vira "Demais". */
    private function maiores(array $lista): array
    {
        arsort($lista);
        $maiores = array_slice($lista, 0, self::MAXIMO, true);
        if ($resto = array_sum($lista) - array_sum($maiores)) {
            $maiores['Demais'] = $resto;
        }
        return $maiores;
    }
}
