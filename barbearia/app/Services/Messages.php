<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Models\Setting;

/** Modelos de mensagem, fila de envio e gatilhos automáticos (WhatsApp). */
final class Messages
{
    /** Ordem das variáveis enviadas aos modelos aprovados da Meta ({{1}}, {{2}}...). */
    public const TEMPLATE_VARS = ['nome', 'servicos', 'barbeiro', 'data', 'hora', 'link', 'barbearia', 'total'];

    /** Só enviados em horário comercial (marketing/pós-venda). */
    private const QUIET_KINDS = ['birthday', 'reactivation', 'review_request', 'broadcast'];

    public const DEFAULTS = [
        'received' => ['Pedido recebido (aguardando confirmação)',
            "Olá, {nome}! Recebemos seu pedido de horário na *{barbearia}* ✂️\n\n📅 {dia_semana}, {data} às {hora}\n💈 {servicos}\n\nAssim que a gente confirmar, você recebe outra mensagem. Acompanhe aqui: {link}"],
        'confirmation' => ['Confirmação de agendamento',
            "Olá, {nome}! ✂️ Seu horário na *{barbearia}* está confirmado:\n\n📅 {dia_semana}, {data} às {hora}\n💈 {servicos}\n👤 Com {barbeiro}\n💰 {total}\n\nPara ver, remarcar ou cancelar: {link}\n📍 {endereco}"],
        'reschedule' => ['Horário remarcado',
            "{nome}, seu horário na *{barbearia}* foi remarcado:\n\n📅 {dia_semana}, {data} às {hora}\n💈 {servicos}\n👤 Com {barbeiro}\n\nDetalhes: {link}"],
        'cancellation' => ['Agendamento cancelado',
            "{nome}, seu horário de {data} às {hora} na *{barbearia}* foi cancelado. Quando quiser, é só agendar de novo: {link_agendar}"],
        'reminder_24h' => ['Lembrete (véspera)',
            "Oi, {nome}! Lembrete: {dia_semana}, {data} às {hora} você tem horário na *{barbearia}* com {barbeiro} ({servicos}).\n\nNão vai conseguir ir? Cancele ou remarque aqui: {link}"],
        'reminder_2h' => ['Lembrete (poucas horas antes)',
            "{nome}, é daqui a pouco! ⏰ Seu horário na *{barbearia}* é hoje às {hora} com {barbeiro}. Te esperamos!\n📍 {endereco}"],
        'review_request' => ['Pedido de avaliação (pós-atendimento)',
            "Valeu pela visita, {nome}! 💈 Como foi seu atendimento com {barbeiro}? Leva 10 segundos: {link_avaliacao}"],
        'birthday' => ['Parabéns de aniversário',
            "Parabéns, {nome}! 🎉 A equipe da *{barbearia}* deseja um dia incrível. Passa aqui pra ficar na régua: {link_agendar}"],
        'reactivation' => ['Cliente sumido (reativação)',
            "Fala, {nome}! Faz um tempinho que você não aparece na *{barbearia}* 💈 Que tal renovar o visual? Agende em 1 minuto: {link_agendar}"],
        'staff_new' => ['Aviso à equipe: novo agendamento',
            "📲 Novo agendamento online!\n👤 {cliente} ({telefone})\n📅 {dia_semana}, {data} às {hora}\n💈 {servicos}\n✂️ Profissional: {barbeiro}"],
        'staff_cancel' => ['Aviso à equipe: cancelamento',
            "❌ Cancelamento\n👤 {cliente}\n📅 {data} às {hora}\n💈 {servicos}\n✂️ Profissional: {barbeiro}"],
    ];

    /** Garante que todos os modelos existam (não sobrescreve os editados). */
    public static function ensureTemplates(): void
    {
        foreach (self::DEFAULTS as $code => [$label, $body]) {
            DB::run(
                'INSERT IGNORE INTO message_templates (code, label, body, enabled) VALUES (?, ?, ?, 1)',
                [$code, $label, $body]
            );
        }
    }

    /* ------------------------------------------------------------------ contexto */

    public static function context(int $apptId): ?array
    {
        $a = DB::one(
            'SELECT a.*, c.name AS cname, c.phone AS cphone, c.whatsapp_optin, b.name AS bname, b.phone AS bphone
             FROM appointments a JOIN customers c ON c.id = a.customer_id JOIN barbers b ON b.id = a.barber_id
             WHERE a.id = ?',
            [$apptId]
        );
        if (!$a) {
            return null;
        }
        $a['services_names'] = implode(', ', array_column(
            DB::all('SELECT name FROM appointment_services WHERE appointment_id = ? ORDER BY id', [$apptId]),
            'name'
        ));
        return $a;
    }

    public static function vars(array $ctx): array
    {
        $first = trim(explode(' ', trim($ctx['cname']))[0]);
        $total = (float)$ctx['services_total'] - (float)$ctx['discount'];
        return [
            'nome' => mb_convert_case($first, MB_CASE_TITLE, 'UTF-8'),
            'nome_completo' => $ctx['cname'],
            'cliente' => $ctx['cname'],
            'telefone' => Phone::format($ctx['cphone']),
            'barbearia' => (string)setting('shop_name'),
            'servicos' => $ctx['services_names'],
            'barbeiro' => $ctx['bname'],
            'data' => fdate($ctx['starts_at']),
            'hora' => ftime($ctx['starts_at']),
            'dia_semana' => weekday_name(substr($ctx['starts_at'], 0, 10)),
            'total' => money($total),
            'link' => abs_url('/agendamento/' . $ctx['token']),
            'link_avaliacao' => abs_url('/avaliar/' . $ctx['token']),
            'link_agendar' => abs_url('/agendar'),
            'endereco' => (string)setting('shop_address', ''),
        ];
    }

    public static function render(string $body, array $vars): string
    {
        $map = [];
        foreach ($vars as $k => $v) {
            $map['{' . $k . '}'] = (string)$v;
        }
        return trim(strtr($body, $map));
    }

    /* ------------------------------------------------------------------ fila */

    /**
     * @param array{phone:string,customer_id?:?int,optin?:bool} $to
     * @param array{appointment_id?:int,when?:string,dedupe?:string,body?:string} $opts
     * @return int|null id na fila, ou null se foi ignorado (desligado, sem opt-in, duplicado...)
     */
    public static function enqueue(string $kind, array $to, array $vars, array $opts = []): ?int
    {
        $mode = Whatsapp::mode();
        if ($mode === 'off') {
            return null;
        }
        $tpl = DB::one('SELECT * FROM message_templates WHERE code = ?', [$kind]);
        $text = $opts['body'] ?? null;
        if ($text === null) {
            if (!$tpl || !$tpl['enabled']) {
                return null;
            }
            $text = $tpl['body'];
        }
        if (array_key_exists('optin', $to) && !$to['optin']) {
            return null;
        }
        $phone = Phone::normalize((string)$to['phone']);
        if (!$phone) {
            return null;
        }
        $params = [];
        $waTpl = null;
        if ($tpl && $mode === 'cloud' && $tpl['wa_template'] !== null && $tpl['wa_template'] !== '' && (int)$tpl['wa_params'] >= 0) {
            $waTpl = $tpl['wa_template'];
            foreach (array_slice(self::TEMPLATE_VARS, 0, (int)$tpl['wa_params']) as $k) {
                $params[] = (string)($vars[$k] ?? '');
            }
        }
        try {
            $id = DB::insert('message_queue', [
                'customer_id' => $to['customer_id'] ?? null,
                'appointment_id' => $opts['appointment_id'] ?? null,
                'phone' => $phone,
                'kind' => $kind,
                'body' => self::render($text, $vars),
                'vars' => $waTpl ? json_encode($params, JSON_UNESCAPED_UNICODE) : null,
                'wa_template' => $waTpl,
                'status' => $mode === 'manual' ? 'manual' : 'pending',
                'scheduled_at' => $opts['when'] ?? now(),
                'dedupe_key' => $opts['dedupe'] ?? null,
            ]);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {   // dedupe_key duplicada
                return null;
            }
            throw $e;
        }
        self::scheduleFlush();
        return $id;
    }

    /** Envia pendentes logo após responder ao usuário (só com PHP-FPM; senão o cron faz). */
    private static bool $flushScheduled = false;

    private static function scheduleFlush(): void
    {
        if (self::$flushScheduled || PHP_SAPI === 'cli' || !function_exists('fastcgi_finish_request')) {
            return;
        }
        self::$flushScheduled = true;
        register_shutdown_function(static function (): void {
            fastcgi_finish_request();
            try {
                self::process(10);
            } catch (\Throwable $e) {
                error_log('flush mensagens: ' . $e->getMessage());
            }
        });
    }

    public static function cancelPending(int $apptId, array $kinds): void
    {
        DB::run(
            "UPDATE message_queue SET status = 'cancelled' WHERE appointment_id = ? AND status IN ('pending','manual') AND kind IN (" . DB::in($kinds) . ')',
            [$apptId, ...$kinds]
        );
    }

    /**
     * Envia as mensagens vencidas da fila.
     *
     * @return array{sent:int,failed:int,retry:int,skipped:int}
     */
    public static function process(int $limit = 30): array
    {
        $stats = ['sent' => 0, 'failed' => 0, 'retry' => 0, 'skipped' => 0];
        $driver = Whatsapp::driver();
        if (!$driver) {
            return $stats;
        }
        // Recupera mensagens presas em "sending" (queda no meio do envio).
        DB::run("UPDATE message_queue SET status = 'pending' WHERE status = 'sending' AND scheduled_at < ?", [date('Y-m-d H:i:s', time() - 1800)]);

        $limit = max(1, min(200, $limit));
        $rows = DB::all("SELECT * FROM message_queue WHERE status = 'pending' AND scheduled_at <= ? ORDER BY scheduled_at, id LIMIT $limit", [now()]);
        $delay = max(0, Setting::int('wa_delay_ms', 1200)) * 1000;
        $quiet = self::inQuietHours();
        foreach ($rows as $m) {
            if ($quiet && in_array($m['kind'], self::QUIET_KINDS, true)) {
                $stats['skipped']++;
                continue;
            }
            if (DB::run("UPDATE message_queue SET status = 'sending', attempts = attempts + 1 WHERE id = ? AND status = 'pending'", [$m['id']]) !== 1) {
                continue;
            }
            $attempts = (int)$m['attempts'] + 1;
            try {
                $res = $driver->send(
                    $m['phone'],
                    $m['body'],
                    $m['wa_template'],
                    $m['vars'] ? (array)json_decode($m['vars'], true) : []
                );
            } catch (\Throwable $e) {
                $res = ['ok' => false, 'id' => null, 'error' => $e->getMessage()];
            }
            if ($res['ok']) {
                DB::update('message_queue', (int)$m['id'], ['status' => 'sent', 'sent_at' => now(), 'provider_id' => $res['id'], 'error' => null]);
                $stats['sent']++;
            } elseif ($attempts >= 3) {
                DB::update('message_queue', (int)$m['id'], ['status' => 'failed', 'error' => mb_substr((string)$res['error'], 0, 500)]);
                $stats['failed']++;
            } else {
                DB::update('message_queue', (int)$m['id'], [
                    'status' => 'pending',
                    'error' => mb_substr((string)$res['error'], 0, 500),
                    'scheduled_at' => date('Y-m-d H:i:s', time() + 300 * $attempts),
                ]);
                $stats['retry']++;
            }
            if ($delay) {
                usleep($delay);
            }
        }
        return $stats;
    }

    public static function inQuietHours(?int $ts = null): bool
    {
        $ts ??= time();
        $now = date('H:i', $ts);
        $s = Setting::get('quiet_start', '21:00');
        $e = Setting::get('quiet_end', '08:00');
        if ($s === $e) {
            return false;
        }
        return $s < $e ? ($now >= $s && $now < $e) : ($now >= $s || $now < $e);
    }

    /* ------------------------------------------------------------------ gatilhos */

    public static function onCreated(int $id): void
    {
        $c = self::context($id);
        if (!$c) {
            return;
        }
        $kind = $c['status'] === 'pending' ? 'received' : 'confirmation';
        self::toCustomer($kind, $c, $kind === 'received' ? 'recv:' . $id : 'conf:' . $id . ':' . $c['starts_at']);
        if ($c['source'] === 'online') {
            self::notifyStaff('staff_new', $c, 'Novo agendamento', $c['cname'] . ' — ' . fdate($c['starts_at']) . ' ' . ftime($c['starts_at']) . ' (' . $c['services_names'] . ')');
        }
    }

    public static function onConfirmed(int $id): void
    {
        if ($c = self::context($id)) {
            self::toCustomer('confirmation', $c, 'conf:' . $id . ':' . $c['starts_at']);
        }
    }

    public static function onRescheduled(int $id, string $by): void
    {
        $c = self::context($id);
        if (!$c) {
            return;
        }
        self::toCustomer('reschedule', $c, 'resch:' . $id . ':' . $c['starts_at']);
        if ($by === 'customer') {
            StaffEvent::add((int)$c['barber_id'], 'reschedule', 'Cliente remarcou', $c['cname'] . ' → ' . fdate($c['starts_at']) . ' ' . ftime($c['starts_at']), '/admin/agendamentos/' . $id);
        }
    }

    public static function onCancelled(int $id, string $by): void
    {
        $c = self::context($id);
        if (!$c) {
            return;
        }
        if ($by === 'customer') {
            self::toCustomer('cancellation', $c, 'cancel:' . $id);
            self::notifyStaff('staff_cancel', $c, 'Cancelamento', $c['cname'] . ' cancelou ' . fdate($c['starts_at']) . ' ' . ftime($c['starts_at']));
        } else {
            self::toCustomer('cancellation', $c, 'cancel:' . $id);
        }
    }

    public static function toCustomer(string $kind, array $ctx, ?string $dedupe = null, ?string $when = null): ?int
    {
        return self::enqueue(
            $kind,
            ['phone' => $ctx['cphone'], 'customer_id' => (int)$ctx['customer_id'], 'optin' => (bool)$ctx['whatsapp_optin']],
            self::vars($ctx),
            ['appointment_id' => (int)$ctx['id'], 'dedupe' => $dedupe, 'when' => $when]
        );
    }

    private static function notifyStaff(string $kind, array $ctx, string $title, string $body): void
    {
        StaffEvent::add((int)$ctx['barber_id'], $kind, $title, $body, '/admin/agendamentos/' . $ctx['id']);
        if (!Setting::bool('staff_notify')) {
            return;
        }
        $phones = array_filter([$ctx['bphone'] ?? null, setting('staff_notify_phone', '')]);
        $seen = [];
        foreach ($phones as $p) {
            $n = Phone::normalize((string)$p);
            if (!$n || isset($seen[$n])) {
                continue;
            }
            $seen[$n] = true;
            self::enqueue($kind, ['phone' => $n], self::vars($ctx), [
                'appointment_id' => (int)$ctx['id'],
                'dedupe' => $kind . ':' . $ctx['id'] . ':' . $n . ':' . $ctx['starts_at'],
            ]);
        }
    }
}
