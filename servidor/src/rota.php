<?php
declare(strict_types=1);

const PRECISAO_MAXIMA_M = 100;  // ignora pontos com erro maior que isso
const MOVIMENTO_MINIMO_M = 30;  // abaixo disso é "tremida" do GPS
const VELOCIDADE_MAXIMA_KMH = 300;
const PARADA_MINIMA_S = 300;
const LACUNA_S = 600;           // sem sinal por mais que isso...
const LACUNA_M = 1000;          // ...e reaparecendo longe: não liga os pontos

function distancia_m(array $a, array $b): float
{
    $la = deg2rad((float) $a['lat']);
    $lb = deg2rad((float) $b['lat']);
    $h = sin(($lb - $la) / 2) ** 2
        + cos($la) * cos($lb) * sin(deg2rad((float) $b['lon'] - (float) $a['lon']) / 2) ** 2;
    return 12742000 * asin(min(1.0, sqrt($h)));
}

function kmh(array $a, array $b): float
{
    return distancia_m($a, $b) / max(1, (int) $b['ts'] - (int) $a['ts']) * 3.6;
}

/** Transforma os pontos brutos (em ordem de tempo) em trechos, paradas e distância. */
function montar_rota(array $pontos): array
{
    $bons = array_values(array_filter(
        $pontos,
        fn ($p) => $p['precisao_m'] === null || (float) $p['precisao_m'] <= PRECISAO_MAXIMA_M
    ));

    // Remove saltos isolados: rápido demais para chegar E para voltar
    $limpos = [];
    foreach ($bons as $i => $p) {
        $antes = $limpos ? $limpos[count($limpos) - 1] : null;
        $depois = $bons[$i + 1] ?? null;
        if ($antes && $depois && kmh($antes, $p) > VELOCIDADE_MAXIMA_KMH && kmh($p, $depois) > VELOCIDADE_MAXIMA_KMH) {
            continue;
        }
        $limpos[] = $p;
    }

    $trechos = [];
    $paradas = [];
    $trecho = [];
    $metros = 0.0;
    $ancora = null;   // último lugar onde houve movimento de verdade
    $visto = 0;       // última vez que o aparelho foi visto

    $parada = function (array $em, int $ate) use (&$paradas): void {
        if ($ate - (int) $em['ts'] >= PARADA_MINIMA_S) {
            $paradas[] = ['lat' => (float) $em['lat'], 'lon' => (float) $em['lon'], 'de' => (int) $em['ts'], 'ate' => $ate];
        }
    };
    $xy = fn (array $p) => [(float) $p['lat'], (float) $p['lon']];

    foreach ($limpos as $p) {
        $ts = (int) $p['ts'];
        if ($ancora === null) {
            $ancora = $p;
            $trecho = [$xy($p)];
            $visto = $ts;
            continue;
        }
        $d = distancia_m($ancora, $p);
        if ($ts - $visto > LACUNA_S && $d > LACUNA_M) {
            $parada($ancora, $visto);
            $trechos[] = $trecho;
            $trecho = [$xy($p)];
            $ancora = $p;
        } elseif ($d > max(MOVIMENTO_MINIMO_M, (float) $p['precisao_m'])) {
            $parada($ancora, $ts);
            $metros += $d;
            $trecho[] = $xy($p);
            $ancora = $p;
        }
        $visto = $ts;
    }
    if ($ancora !== null) {
        $parada($ancora, $visto);
        $trechos[] = $trecho;
    }

    $ultimo = $limpos ? $limpos[count($limpos) - 1] : null;

    return [
        'trechos' => $trechos,
        'paradas' => $paradas,
        'km' => round($metros / 1000, 2),
        'pontos' => count($pontos),
        'ignorados' => count($pontos) - count($limpos),
        'inicio' => $limpos ? (int) $limpos[0]['ts'] : null,
        'ultimo' => $ultimo ? [
            'lat' => (float) $ultimo['lat'],
            'lon' => (float) $ultimo['lon'],
            'ts' => (int) $ultimo['ts'],
            'bateria' => $ultimo['bateria'] === null ? null : (int) $ultimo['bateria'],
        ] : null,
    ];
}
