<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Models\Setting;

/** Cálculo de horários livres por profissional. */
final class Availability
{
    /**
     * Horários livres do dia.
     *
     * @return array<string,int[]> "HH:MM" => ids dos profissionais livres nesse horário
     */
    public static function slots(
        string $date,
        array $serviceIds,
        ?int $barberId = null,
        ?int $excludeAppointment = null,
        bool $respectNotice = true,
        bool $onlineOnly = true
    ): array {
        if (!is_valid_date($date)) {
            return [];
        }
        $now = time();
        if ($respectNotice) {
            $max = date('Y-m-d', strtotime('+' . Setting::int('max_days_ahead', 30) . ' days'));
            if ($date < date('Y-m-d') || $date > $max) {
                return [];
            }
        }
        $step = max(5, Setting::int('slot_step', 30));
        $earliest = $respectNotice ? $now + Setting::int('min_notice_min', 60) * 60 : 0;
        $weekday = (int)date('w', strtotime($date));
        $out = [];

        foreach (self::eligibleBarbers($serviceIds, $barberId, $onlineOnly) as $b) {
            $durSec = $b['duration'] * 60;
            $hours = DB::all(
                'SELECT start_time, end_time FROM barber_hours WHERE barber_id = ? AND weekday = ? ORDER BY start_time',
                [$b['id'], $weekday]
            );
            if (!$hours) {
                continue;
            }
            $busy = self::busy((int)$b['id'], $date, $excludeAppointment);
            foreach ($hours as $h) {
                $from = strtotime($date . ' ' . $h['start_time']);
                $to = strtotime($date . ' ' . $h['end_time']);
                for ($t = $from; $t + $durSec <= $to; $t += $step * 60) {
                    if ($t < $earliest || self::overlaps($busy, $t, $t + $durSec)) {
                        continue;
                    }
                    $out[date('H:i', $t)][] = (int)$b['id'];
                }
            }
        }
        ksort($out);
        return $out;
    }

    /** Quantidade de horários livres por dia (para mostrar dias cheios/fechados no calendário). */
    public static function days(string $from, int $count, array $serviceIds, ?int $barberId = null): array
    {
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $d = date('Y-m-d', strtotime($from . ' +' . $i . ' days'));
            $out[$d] = count(self::slots($d, $serviceIds, $barberId));
        }
        return $out;
    }

    /** Profissionais que executam TODOS os serviços, com duração/preço calculados. */
    public static function eligibleBarbers(array $serviceIds, ?int $barberId, bool $onlineOnly = true): array
    {
        $sql = 'SELECT * FROM barbers WHERE active = 1' . ($onlineOnly ? ' AND accepts_online = 1' : '') . ($barberId ? ' AND id = ?' : '') . ' ORDER BY sort_order, name';
        $out = [];
        foreach (DB::all($sql, $barberId ? [$barberId] : []) as $b) {
            $q = Catalog::quote($serviceIds, (int)$b['id'], $onlineOnly);
            if ($q) {
                $b['duration'] = $q['duration'];
                $b['price'] = $q['price'];
                $out[] = $b;
            }
        }
        return $out;
    }

    /** O intervalo está livre para o profissional? (usado dentro da transação de reserva) */
    public static function isFree(int $barberId, int $startTs, int $endTs, ?int $exclude = null, bool $checkHours = true): bool
    {
        $date = date('Y-m-d', $startTs);
        if ($checkHours) {
            $weekday = (int)date('w', $startTs);
            $ok = false;
            foreach (DB::all('SELECT start_time, end_time FROM barber_hours WHERE barber_id = ? AND weekday = ?', [$barberId, $weekday]) as $h) {
                if ($startTs >= strtotime($date . ' ' . $h['start_time']) && $endTs <= strtotime($date . ' ' . $h['end_time'])) {
                    $ok = true;
                    break;
                }
            }
            if (!$ok) {
                return false;
            }
        }
        // Atendimento que atravessa a meia-noite: confere os dois dias.
        $dayEnd = date('Y-m-d', $endTs - 1);
        foreach (array_unique([$date, $dayEnd]) as $d) {
            if (self::overlaps(self::busy($barberId, $d, $exclude), $startTs, $endTs)) {
                return false;
            }
        }
        return true;
    }

    /** @return array<int,array{0:int,1:int}> intervalos ocupados (agendamentos + folgas) do dia */
    public static function busy(int $barberId, string $date, ?int $exclude = null): array
    {
        $ds = $date . ' 00:00:00';
        $de = date('Y-m-d H:i:s', strtotime($date . ' +1 day'));
        $sql = "SELECT starts_at, ends_at FROM appointments
                WHERE barber_id = ? AND status NOT IN ('cancelled','no_show') AND starts_at < ? AND ends_at > ?";
        $params = [$barberId, $de, $ds];
        if ($exclude) {
            $sql .= ' AND id <> ?';
            $params[] = $exclude;
        }
        $rows = DB::all($sql, $params);
        $rows = array_merge($rows, DB::all(
            'SELECT starts_at, ends_at FROM time_off WHERE (barber_id IS NULL OR barber_id = ?) AND starts_at < ? AND ends_at > ?',
            [$barberId, $de, $ds]
        ));
        return array_map(static fn($r) => [strtotime($r['starts_at']), strtotime($r['ends_at'])], $rows);
    }

    private static function overlaps(array $busy, int $s, int $e): bool
    {
        foreach ($busy as [$bs, $be]) {
            if ($s < $be && $e > $bs) {
                return true;
            }
        }
        return false;
    }
}
