<?php
declare(strict_types=1);

namespace App\Services;

/** Treemap por partição binária (soma balanceada), sem dependências. */
final class Treemap
{
    /**
     * @param list<array{label:string,value:int}> $items ordenados do maior para o menor
     * @return list<array{label:string,value:int,x:float,y:float,w:float,h:float}>
     */
    public static function layout(array $items, float $x, float $y, float $w, float $h): array
    {
        $items = array_values(array_filter($items, static fn($i) => $i['value'] > 0));
        if (!$items) {
            return [];
        }
        if (count($items) === 1) {
            return [$items[0] + ['x' => $x, 'y' => $y, 'w' => $w, 'h' => $h]];
        }
        $total = array_sum(array_column($items, 'value'));
        $acc = 0;
        $cut = 1;
        foreach ($items as $i => $it) {
            $acc += $it['value'];
            if ($acc >= $total / 2 || $i === count($items) - 2) {
                $cut = $i + 1;
                break;
            }
        }
        $a = array_slice($items, 0, $cut);
        $b = array_slice($items, $cut);
        $share = array_sum(array_column($a, 'value')) / $total;
        if ($w >= $h) {
            return array_merge(self::layout($a, $x, $y, $w * $share, $h), self::layout($b, $x + $w * $share, $y, $w * (1 - $share), $h));
        }
        return array_merge(self::layout($a, $x, $y, $w, $h * $share), self::layout($b, $x, $y + $h * $share, $w, $h * (1 - $share)));
    }
}
