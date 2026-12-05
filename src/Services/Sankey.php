<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Monta a geometria de um diagrama de fluxo (Sankey) de 3 colunas: operador -> atributo -> conta.
 * Só calcula posições; o desenho é feito em SVG na view (sem JS, compatível com CSP).
 */
final class Sankey
{
    public const W = 1000;
    public const H = 380;
    private const NODE_W = 14;
    private const GAP = 9;
    private const X = [190, 500, 796];

    /**
     * @param list<array{op:string,opn:string,attr:string,acct:string,n:int|string}> $rows
     * @return array{nodes:list<array<string,mixed>>,links:list<array<string,mixed>>,total:int}
     */
    public static function build(array $rows, array $limits = [5, 7, 6]): array
    {
        $total = 0;
        $names = [];
        $tot = [[], [], []];
        foreach ($rows as $r) {
            $n = (int) $r['n'];
            $total += $n;
            $names[$r['op']] = $r['opn'] ?: $r['op'];
            $tot[0][$r['op']] = ($tot[0][$r['op']] ?? 0) + $n;
            $tot[1][$r['attr']] = ($tot[1][$r['attr']] ?? 0) + $n;
            $tot[2][$r['acct']] = ($tot[2][$r['acct']] ?? 0) + $n;
        }
        if ($total === 0) {
            return ['nodes' => [], 'links' => [], 'total' => 0];
        }
        // top-K por coluna; o resto vira "Outros"
        $keep = [];
        foreach ($tot as $c => $t) {
            arsort($t);
            $keep[$c] = array_slice(array_keys($t), 0, $limits[$c]);
        }
        $other = ['Outros operadores', 'Outros atributos', 'Outras contas'];
        $k = static fn(int $c, string $v): string => in_array($v, $keep[$c], true) ? $v : "\0other";

        $val = [[], [], []];
        $m01 = [];
        $m12 = [];
        foreach ($rows as $r) {
            $n = (int) $r['n'];
            $a = $k(0, $r['op']); $b = $k(1, $r['attr']); $c = $k(2, $r['acct']);
            $val[0][$a] = ($val[0][$a] ?? 0) + $n;
            $val[1][$b] = ($val[1][$b] ?? 0) + $n;
            $val[2][$c] = ($val[2][$c] ?? 0) + $n;
            $m01[$a][$b] = ($m01[$a][$b] ?? 0) + $n;
            $m12[$b][$c] = ($m12[$b][$c] ?? 0) + $n;
        }
        // ordem: maiores primeiro, "Outros" por último
        $order = [];
        foreach ($val as $c => $v) {
            $keys = array_keys($v);
            usort($keys, static fn($x, $y) => ($x === "\0other") <=> ($y === "\0other") ?: $v[$y] <=> $v[$x]);
            $order[$c] = $keys;
        }
        $maxN = max(array_map('count', $order));
        $scale = (self::H - ($maxN - 1) * self::GAP) / $total;

        $nodes = [];
        $pos = [];
        foreach ($order as $c => $keys) {
            $used = array_sum($val[$c]) * $scale + (count($keys) - 1) * self::GAP;
            $y = (self::H - $used) / 2;
            foreach ($keys as $i => $key) {
                $h = max(3.0, $val[$c][$key] * $scale);
                $isOther = $key === "\0other";
                $label = $isOther ? $other[$c] : ($c === 0 ? $names[$key] : $key);
                $pos[$c][$key] = ['i' => count($nodes), 'y' => $y, 'h' => $h, 'out' => $y, 'in' => $y, 'idx' => $i];
                $nodes[] = ['col' => $c, 'key' => $isOther ? '' : $key, 'label' => $label, 'value' => $val[$c][$key], 'x' => self::X[$c], 'y' => round($y, 1), 'w' => self::NODE_W,
                            'h' => round($h, 1), 'other' => $isOther, 'ci' => $c === 0 ? ($isOther ? 3 : min($i, 2)) : 0];
                $y += $h + self::GAP;
            }
        }

        $links = [];
        foreach ([[0, 1, $m01], [1, 2, $m12]] as [$c0, $c1, $m]) {
            // saída: ordenada pelo destino; entrada: ordenada pela origem (menos cruzamentos)
            $pairs = [];
            foreach ($m as $s => $ts) {
                foreach ($ts as $t => $n) {
                    $pairs[] = [$s, $t, $n];
                }
            }
            usort($pairs, static fn($p, $q) => [$pos[$c0][$p[0]]['idx'], $pos[$c1][$p[1]]['idx']] <=> [$pos[$c0][$q[0]]['idx'], $pos[$c1][$q[1]]['idx']]);
            $outOff = [];
            foreach ($pairs as [$s, $t, $n]) {
                $outOff[$s . '|' . $t] = $pos[$c0][$s]['out'];
                $pos[$c0][$s]['out'] += $n * $scale;
            }
            usort($pairs, static fn($p, $q) => [$pos[$c1][$p[1]]['idx'], $pos[$c0][$p[0]]['idx']] <=> [$pos[$c1][$q[1]]['idx'], $pos[$c0][$q[0]]['idx']]);
            foreach ($pairs as [$s, $t, $n]) {
                $w = max(1.0, $n * $scale);
                $y1 = $outOff[$s . '|' . $t] + $w / 2;
                $y2 = $pos[$c1][$t]['in'] + $w / 2;
                $pos[$c1][$t]['in'] += $n * $scale;
                $x1 = self::X[$c0] + self::NODE_W;
                $x2 = self::X[$c1];
                $xm = ($x1 + $x2) / 2;
                $sl = $s === "\0other" ? $other[$c0] : ($c0 === 0 ? $names[$s] : $s);
                $tl = $t === "\0other" ? $other[$c1] : $t;
                $links[] = [
                    'd' => sprintf('M%.1f %.1fC%.1f %.1f %.1f %.1f %.1f %.1f', $x1, $y1, $xm, $y1, $xm, $y2, $x2, $y2),
                    'w' => round($w, 1), 'col' => $c0, 'ci' => $c0 === 0 ? ($s === "\0other" ? 3 : min($pos[0][$s]['idx'], 2)) : 9,
                    'tip' => "{$sl} → {$tl}: {$n} " . ($n === 1 ? 'alteração' : 'alterações'),
                ];
            }
        }
        return ['nodes' => $nodes, 'links' => $links, 'total' => $total];
    }
}
