<?php
declare(strict_types=1);

const PRECISAO_MAXIMA_M = 100;  // ignora pontos com erro maior que isso
const MOVIMENTO_MINIMO_M = 30;  // abaixo disso é "tremida" do GPS
const VELOCIDADE_MAXIMA_KMH = 300;
const PARADA_MINIMA_S = 60;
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

/** Transforma os pontos brutos (em ordem de tempo) em trechos, paradas, linha do tempo e totais. */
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
    $eventos = [];
    $trecho = [];
    $percurso = null;   // deslocamento em andamento
    $metros = 0.0;
    $cronometrados = 0.0; // metros percorridos com tempo conhecido
    $movendo = 0;
    $parado = 0;
    $maxGps = null;
    $maxCalculada = null;
    $ancora = null;     // último lugar onde houve movimento de verdade
    $visto = 0;         // última vez que o aparelho foi visto

    $fechar = function () use (&$percurso, &$eventos): void {
        if ($percurso !== null) {
            $eventos[] = ['tipo' => 'percurso', 'de' => $percurso['de'], 'ate' => $percurso['ate'],
                'km' => round($percurso['m'] / 1000, 2)];
            $percurso = null;
        }
    };
    $parada = function (array $em, int $ate) use (&$paradas, &$eventos, &$parado, $fechar): bool {
        $de = (int) $em['ts'];
        if ($ate - $de < PARADA_MINIMA_S) {
            return false;
        }
        $fechar();
        $p = ['lat' => (float) $em['lat'], 'lon' => (float) $em['lon'], 'de' => $de, 'ate' => $ate];
        $paradas[] = $p;
        $eventos[] = ['tipo' => 'parada'] + $p;
        $parado += $ate - $de;
        return true;
    };
    $xy = fn (array $p) => [(float) $p['lat'], (float) $p['lon'], (int) $p['ts']];

    foreach ($limpos as $p) {
        $ts = (int) $p['ts'];
        $vel = $p['velocidade'] === null ? null : (float) $p['velocidade'];
        if ($vel !== null && $vel >= 0 && $vel <= VELOCIDADE_MAXIMA_KMH) {
            $maxGps = max($maxGps ?? 0.0, $vel);
        }
        if ($ancora === null) {
            $ancora = $p;
            $trecho = [$xy($p)];
            $visto = $ts;
            continue;
        }
        $d = distancia_m($ancora, $p);
        if ($ts - $visto > LACUNA_S && $d > LACUNA_M) {
            $parada($ancora, $visto);
            $fechar();
            $eventos[] = ['tipo' => 'sem_sinal', 'de' => $visto, 'ate' => $ts];
            $trechos[] = $trecho;
            $trecho = [$xy($p)];
            $ancora = $p;
        } elseif ($d > max(MOVIMENTO_MINIMO_M, (float) $p['precisao_m'])) {
            $dt = $ts - (int) $ancora['ts'];
            // Só é parada se algum ponto chegou enquanto o aparelho ainda estava perto do ancoradouro
            // (visto != ts do ancoradouro). Senão, é apenas o intervalo normal entre dois pontos em
            // movimento contínuo — sem isso, qualquer viagem mais lenta que o limite viraria "parada".
            $parou = $visto !== (int) $ancora['ts'] && $parada($ancora, $ts);
            $percurso ??= ['de' => $parou ? $ts : (int) $ancora['ts'], 'ate' => $ts, 'm' => 0.0];
            $percurso['ate'] = $ts;
            $percurso['m'] += $d;
            $metros += $d;
            if (!$parou && $dt > 0) {
                $movendo += $dt;
                $cronometrados += $d;
                if ($dt >= 10) {
                    $maxCalculada = max($maxCalculada ?? 0.0, min($d / $dt * 3.6, VELOCIDADE_MAXIMA_KMH));
                }
            }
            $trecho[] = $xy($p);
            $ancora = $p;
        }
        $visto = $ts;
    }
    if ($ancora !== null) {
        $parada($ancora, $visto);
        $fechar();
        $trechos[] = $trecho;
    }

    $ultimo = $limpos ? $limpos[count($limpos) - 1] : null;
    $max = $maxGps ?? $maxCalculada;

    return [
        'trechos' => $trechos,
        'paradas' => $paradas,
        'eventos' => $eventos,
        'km' => round($metros / 1000, 2),
        'movimento_s' => $movendo,
        'parado_s' => $parado,
        'vel_max' => $max === null ? null : (int) round($max),
        'vel_media' => $movendo > 0 ? (int) round($cronometrados / $movendo * 3.6) : null,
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
