<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Transforma os pontos crus de uma gravação em uma trilha publicável:
 *  - valida coordenadas e descarta lixo
 *  - calcula distância, subida (altitude suavizada) e tempos
 *  - PRIVACIDADE: remove tudo o que está num raio do ponto de partida e de chegada
 *  - simplifica o traçado; os pontos originais não são guardados
 */
final class TrailProcessor
{
    public const MAX_POINTS = 60000;

    public function __construct(private readonly int $trimMeters = 200)
    {
    }

    /**
     * @param array<int, array<int, mixed>> $raw [lat, lon, altitude|null, epoch_ms|null]
     * @return array{km:float, elevation:int, duration_s:?int, moving_s:?int, started:?int, points:array}
     */
    public function process(array $raw): array
    {
        if (count($raw) > self::MAX_POINTS) {
            throw new RuntimeException('Trilha com pontos demais.');
        }
        $points = [];
        $times = [];
        foreach ($raw as $p) {
            if (!is_array($p) || !isset($p[0], $p[1]) || !is_numeric($p[0]) || !is_numeric($p[1])) {
                continue;
            }
            $lat = (float) $p[0];
            $lon = (float) $p[1];
            if (abs($lat) > 90 || abs($lon) > 180 || ($lat == 0.0 && $lon == 0.0)) {
                continue;
            }
            $ele = isset($p[2]) && is_numeric($p[2]) && abs((float) $p[2]) < 9000 ? round((float) $p[2], 1) : null;
            $t = isset($p[3]) && is_numeric($p[3]) ? (int) ((float) $p[3] / 1000) : null;
            $points[] = [round($lat, 6), round($lon, 6), $ele];
            $times[] = ($t !== null && $t > 946684800 && $t < time() + 86400) ? $t : null;
        }
        $n = count($points);
        if ($n < 2) {
            throw new RuntimeException('A gravação não tem pontos de GPS suficientes.');
        }

        $km = 0.0;
        $moving = 0;
        $timed = 0;
        for ($i = 1; $i < $n; $i++) {
            $d = Gpx::haversine($points[$i - 1], $points[$i]);
            $km += $d;
            if ($times[$i] !== null && $times[$i - 1] !== null) {
                $dt = $times[$i] - $times[$i - 1];
                $timed++;
                // conta como "andando" intervalos curtos com mais de ~3 km/h
                if ($dt > 0 && $dt <= 30 && $d * 3600 / $dt >= 3) {
                    $moving += $dt;
                }
            }
        }

        $known = array_values(array_filter($times, static fn ($t) => $t !== null));
        $duration = count($known) > 1 ? max(0, min(86400 * 3, max($known) - min($known))) : null;

        $public = $this->trim($points);
        if (count($public) < 2) {
            throw new RuntimeException(sprintf('Trilha curta demais: os primeiros e últimos %d m não são publicados.', $this->trimMeters));
        }

        return [
            'km' => round($km, 2),
            'elevation' => Gpx::elevationGain($this->smooth($points)),
            'duration_s' => $duration,
            'moving_s' => $timed ? $moving : null,
            'started' => $known ? min($known) : null,
            'points' => Gpx::simplify($public, 3000),
        ];
    }

    private function trim(array $points): array
    {
        if ($this->trimMeters <= 0) {
            return $points;
        }
        $start = $points[0];
        $end = $points[count($points) - 1];
        $r = $this->trimMeters / 1000;
        return array_values(array_filter($points, static fn ($p) => Gpx::haversine($p, $start) > $r && Gpx::haversine($p, $end) > $r));
    }

    /** Média móvel da altitude: o GPS do celular oscila vários metros. */
    private function smooth(array $points, int $half = 5): array
    {
        $n = count($points);
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $sum = 0.0;
            $c = 0;
            for ($j = max(0, $i - $half); $j <= min($n - 1, $i + $half); $j++) {
                if ($points[$j][2] !== null) {
                    $sum += $points[$j][2];
                    $c++;
                }
            }
            $out[] = [$points[$i][0], $points[$i][1], $c ? $sum / $c : null];
        }
        return $out;
    }
}
