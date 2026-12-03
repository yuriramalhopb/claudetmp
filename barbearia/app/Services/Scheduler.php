<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\RateLimit;
use App\Models\Setting;

/** Tarefas periódicas (rode a cada minuto): lembretes, avaliação, aniversário, reativação e envio da fila. */
final class Scheduler
{
    /** @return array<string,mixed> resumo do que foi feito */
    public static function run(): array
    {
        $lock = fopen(STORAGE_PATH . '/cache/cron.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            return ['skipped' => 'já existe uma execução em andamento'];
        }
        try {
            $summary = [
                'reminders' => self::reminders(),
                'reviews' => self::reviews(),
                'birthdays' => self::birthdays(),
                'reactivation' => self::reactivation(),
            ];
            $summary['send'] = Messages::process(40);
            Setting::set('cron_last_run', now());
            if ((int)date('i') === 0 || (int)date('i') === 30) {   // limpeza leve, 2x por hora
                RateLimit::prune();
                StaffEvent::prune();
            }
            return $summary;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** Lembretes antes do horário (só se o agendamento foi feito com antecedência maior que a janela). */
    public static function reminders(): int
    {
        $n = 0;
        $h1 = Setting::int('reminder1_hours', 24);
        $h2 = Setting::int('reminder2_hours', 2);
        foreach ([['reminder_24h', $h1, 'rem1'], ['reminder_2h', $h2, 'rem2']] as [$kind, $hours, $prefix]) {
            if ($hours <= 0) {
                continue;
            }
            $limit = date('Y-m-d H:i:s', time() + $hours * 3600);
            $rows = DB::all(
                "SELECT id, starts_at FROM appointments
                 WHERE status IN ('pending','confirmed') AND starts_at > ? AND starts_at <= ?
                   AND booked_at <= DATE_SUB(starts_at, INTERVAL ? HOUR)
                 ORDER BY starts_at LIMIT 200",
                [now(), $limit, $hours]
            );
            foreach ($rows as $r) {
                $ctx = Messages::context((int)$r['id']);
                if ($ctx && Messages::toCustomer($kind, $ctx, $prefix . ':' . $r['id'] . ':' . $r['starts_at'])) {
                    $n++;
                }
            }
        }
        return $n;
    }

    /** Pede avaliação depois do atendimento concluído. */
    public static function reviews(): int
    {
        if (!Setting::bool('review_enabled')) {
            return 0;
        }
        $delay = max(0, Setting::int('review_delay_min', 60));
        $rows = DB::all(
            "SELECT a.id FROM appointments a LEFT JOIN reviews r ON r.appointment_id = a.id
             WHERE a.status = 'done' AND r.id IS NULL AND a.completed_at <= ? AND a.completed_at >= ?
             LIMIT 100",
            [date('Y-m-d H:i:s', time() - $delay * 60), date('Y-m-d H:i:s', time() - 3 * 86400)]
        );
        $n = 0;
        foreach ($rows as $r) {
            $ctx = Messages::context((int)$r['id']);
            if ($ctx && Messages::toCustomer('review_request', $ctx, 'review:' . $r['id'])) {
                $n++;
            }
        }
        return $n;
    }

    public static function birthdays(): int
    {
        if (!Setting::bool('birthday_enabled') || (int)date('G') < 9) {
            return 0;
        }
        $n = 0;
        $year = date('Y');
        $rows = DB::all(
            "SELECT * FROM customers WHERE birthday IS NOT NULL AND DATE_FORMAT(birthday, '%m-%d') = ? AND whatsapp_optin = 1 AND blocked = 0 LIMIT 200",
            [date('m-d')]
        );
        foreach ($rows as $c) {
            $id = Messages::enqueue(
                'birthday',
                ['phone' => $c['phone'], 'customer_id' => (int)$c['id'], 'optin' => true],
                self::customerVars($c),
                ['dedupe' => 'bday:' . $c['id'] . ':' . $year]
            );
            if ($id) {
                $n++;
            }
        }
        return $n;
    }

    /** Chama de volta quem não aparece há N dias (e não tem horário marcado). */
    public static function reactivation(): int
    {
        $days = Setting::int('reactivation_days', 45);
        if ($days <= 0 || (int)date('G') < 9) {
            return 0;
        }
        $rows = DB::all(
            "SELECT c.* FROM customers c
             WHERE c.whatsapp_optin = 1 AND c.blocked = 0
               AND (SELECT MAX(a.starts_at) FROM appointments a WHERE a.customer_id = c.id AND a.status = 'done') <= ?
               AND NOT EXISTS (SELECT 1 FROM appointments a2 WHERE a2.customer_id = c.id AND a2.status IN ('pending','confirmed') AND a2.starts_at > ?)
               AND NOT EXISTS (SELECT 1 FROM message_queue m WHERE m.customer_id = c.id AND m.kind = 'reactivation' AND m.created_at > ?)
             LIMIT 20",
            [date('Y-m-d H:i:s', time() - $days * 86400), now(), date('Y-m-d H:i:s', time() - 90 * 86400)]
        );
        $n = 0;
        foreach ($rows as $c) {
            $id = Messages::enqueue(
                'reactivation',
                ['phone' => $c['phone'], 'customer_id' => (int)$c['id'], 'optin' => true],
                self::customerVars($c),
                ['dedupe' => 'react:' . $c['id'] . ':' . date('Ym')]
            );
            if ($id) {
                $n++;
            }
        }
        return $n;
    }

    public static function customerVars(array $c): array
    {
        $first = trim(explode(' ', trim((string)$c['name']))[0]);
        return [
            'nome' => mb_convert_case($first, MB_CASE_TITLE, 'UTF-8'),
            'nome_completo' => $c['name'],
            'cliente' => $c['name'],
            'barbearia' => (string)setting('shop_name'),
            'link_agendar' => abs_url('/agendar'),
            'endereco' => (string)setting('shop_address', ''),
        ];
    }
}
