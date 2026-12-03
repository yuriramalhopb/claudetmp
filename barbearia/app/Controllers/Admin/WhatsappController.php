<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Core\HttpException;
use App\Models\Setting;
use App\Services\Messages;
use App\Services\Phone;
use App\Services\Scheduler;
use App\Services\Whatsapp;

final class WhatsappController extends AdminController
{
    public function index(): string
    {
        $counts = ['pending' => 0, 'sent' => 0, 'failed' => 0, 'manual' => 0, 'cancelled' => 0, 'sending' => 0];
        foreach (DB::all('SELECT status, COUNT(*) AS n FROM message_queue GROUP BY status') as $r) {
            $counts[$r['status']] = (int)$r['n'];
        }
        $last = Setting::get('cron_last_run');
        return $this->view('admin/whatsapp', [
            'title' => 'WhatsApp',
            'nav' => 'whatsapp',
            'mode' => Whatsapp::mode(),
            'counts' => $counts,
            'cronLast' => $last,
            'cronOk' => $last && strtotime($last) > time() - 600,
            'manual' => DB::all("SELECT m.*, c.name AS cname FROM message_queue m LEFT JOIN customers c ON c.id = m.customer_id WHERE m.status = 'manual' ORDER BY m.scheduled_at LIMIT 40"),
            'failed' => DB::all("SELECT m.*, c.name AS cname FROM message_queue m LEFT JOIN customers c ON c.id = m.customer_id WHERE m.status = 'failed' ORDER BY m.id DESC LIMIT 10"),
            'cronToken' => (string)env('CRON_TOKEN', ''),
            'cronPath' => BASE_PATH . '/bin/cron.php',
        ]);
    }

    public function queue(): string
    {
        $status = $this->req->str('status');
        $sql = 'SELECT m.*, c.name AS cname FROM message_queue m LEFT JOIN customers c ON c.id = m.customer_id';
        $params = [];
        if (in_array($status, ['pending', 'sent', 'failed', 'manual', 'cancelled'], true)) {
            $sql .= ' WHERE m.status = ?';
            $params[] = $status;
        }
        return $this->view('admin/whatsapp-queue', [
            'title' => 'Fila de mensagens', 'nav' => 'whatsapp', 'status' => $status,
            'rows' => DB::all($sql . ' ORDER BY m.id DESC LIMIT 200', $params), 'mode' => Whatsapp::mode(),
        ]);
    }

    public function retry(int $id): never
    {
        DB::run("UPDATE message_queue SET status = 'pending', attempts = 0, error = NULL, scheduled_at = ? WHERE id = ? AND status = 'failed'", [now(), $id]);
        flash('ok', 'Mensagem recolocada na fila.');
        $this->back('/admin/whatsapp/fila');
    }

    public function cancel(int $id): never
    {
        DB::run("UPDATE message_queue SET status = 'cancelled' WHERE id = ? AND status IN ('pending','manual','failed')", [$id]);
        flash('ok', 'Mensagem cancelada.');
        $this->back('/admin/whatsapp/fila');
    }

    public function markSent(int $id): never
    {
        DB::run("UPDATE message_queue SET status = 'sent', sent_at = ? WHERE id = ? AND status = 'manual'", [now(), $id]);
        $this->back('/admin/whatsapp');
    }

    public function sendNow(): never
    {
        if (!Whatsapp::driver()) {
            $this->fail('O envio automático está desligado (modo manual ou desligado).', '/admin/whatsapp');
        }
        $s = Messages::process(40);
        flash('ok', "Enviadas: {$s['sent']} · falharam: {$s['failed']} · tentarão de novo: {$s['retry']}" . ($s['skipped'] ? " · adiadas (horário de silêncio): {$s['skipped']}" : ''));
        $this->back('/admin/whatsapp');
    }

    public function test(): never
    {
        $phone = Phone::normalize($this->req->str('phone'));
        if (!$phone) {
            $this->fail('Informe um número válido com DDD.', '/admin/whatsapp/config');
        }
        $text = 'Teste do sistema da ' . setting('shop_name') . ' ✅ Se você recebeu esta mensagem, o WhatsApp está configurado.';
        $driver = Whatsapp::driver();
        if (!$driver) {
            $this->redirect(wa_link($phone, $text));
        }
        // Cloud API só aceita texto livre dentro da janela de 24h; o erro do provedor é mostrado como veio.
        $res = $driver->send($phone, $text);
        Audit::log('whatsapp.test', null, null, $res['ok'] ? 'ok' : (string)$res['error']);
        flash($res['ok'] ? 'ok' : 'error', $res['ok'] ? 'Mensagem de teste enviada!' : 'Falhou: ' . $res['error']);
        $this->redirect('/admin/whatsapp/config');
    }

    /* ------------------------------------------------------------ modelos */

    public function templates(): string
    {
        Messages::ensureTemplates();
        return $this->view('admin/whatsapp-templates', [
            'title' => 'Modelos de mensagem',
            'nav' => 'whatsapp',
            'rows' => DB::all('SELECT * FROM message_templates ORDER BY FIELD(code, ' . DB::in(array_keys(Messages::DEFAULTS)) . ')', array_keys(Messages::DEFAULTS)),
            'mode' => Whatsapp::mode(),
        ]);
    }

    public function saveTemplates(): never
    {
        $tpl = (array)$this->req->input('tpl', []);
        foreach (array_keys(Messages::DEFAULTS) as $code) {
            $t = $tpl[$code] ?? null;
            if (!is_array($t)) {
                continue;
            }
            $body = trim((string)($t['body'] ?? ''));
            if ($body === '') {
                continue;
            }
            $wa = trim((string)($t['wa_template'] ?? ''));
            DB::update('message_templates', $code, [
                'body' => mb_substr($body, 0, 2000),
                'enabled' => !empty($t['enabled']) ? 1 : 0,
                'wa_template' => preg_match('/^[a-z0-9_]{1,100}$/', $wa) ? $wa : null,
                'wa_params' => max(0, min(count(Messages::TEMPLATE_VARS), (int)($t['wa_params'] ?? 0))),
            ], 'code');
        }
        Audit::log('whatsapp.templates');
        flash('ok', 'Modelos salvos.');
        $this->redirect('/admin/whatsapp/modelos');
    }

    public function resetTemplate(string $code): never
    {
        if (!isset(Messages::DEFAULTS[$code])) {
            throw new HttpException(404);
        }
        DB::update('message_templates', $code, ['body' => Messages::DEFAULTS[$code][1], 'enabled' => 1], 'code');
        flash('ok', 'Modelo restaurado para o texto original.');
        $this->redirect('/admin/whatsapp/modelos');
    }

    /* ------------------------------------------------------------ campanhas */

    public function campaign(): string
    {
        return $this->view('admin/whatsapp-campaign', ['title' => 'Campanha', 'nav' => 'whatsapp', 'mode' => Whatsapp::mode(), 'sample' => Messages::DEFAULTS['reactivation'][1]]);
    }

    public function sendCampaign(): never
    {
        $text = $this->req->str('text');
        $segment = $this->req->str('segment', 'all');
        if (mb_strlen($text) < 5) {
            $this->fail('Escreva a mensagem da campanha.', '/admin/whatsapp/campanha');
        }
        $sql = 'SELECT * FROM customers c WHERE c.whatsapp_optin = 1 AND c.blocked = 0';
        $params = [];
        switch ($segment) {
            case 'inactive':
                $days = max(7, $this->req->int('days', 45));
                $sql .= " AND (SELECT MAX(a.starts_at) FROM appointments a WHERE a.customer_id = c.id AND a.status = 'done') < ?";
                $params[] = date('Y-m-d H:i:s', time() - $days * 86400);
                break;
            case 'birthday':
                $sql .= ' AND MONTH(c.birthday) = MONTH(CURDATE())';
                break;
            case 'new':
                $sql .= ' AND c.created_at >= ?';
                $params[] = date('Y-m-d H:i:s', time() - 30 * 86400);
                break;
            case 'all':
                break;
            default:
                $this->fail('Público inválido.', '/admin/whatsapp/campanha');
        }
        $customers = DB::all($sql . ' ORDER BY c.id LIMIT 500', $params);
        if ($this->req->str('action') === 'preview') {
            flash('ok', count($customers) . ' cliente(s) receberiam esta mensagem (máximo de 500 por envio).');
            $this->remember();
            $this->redirect('/admin/whatsapp/campanha');
        }
        $n = 0;
        foreach ($customers as $c) {
            if (Messages::enqueue('broadcast', ['phone' => $c['phone'], 'customer_id' => (int)$c['id'], 'optin' => true], Scheduler::customerVars($c), ['body' => $text])) {
                $n++;
            }
        }
        Audit::log('whatsapp.campaign', null, null, "$segment: $n mensagens");
        flash('ok', $n . ' mensagem(ns) colocadas na fila' . (Whatsapp::mode() === 'manual' ? ' (modo manual: abra a fila para enviar uma a uma).' : '. O envio acontece aos poucos para evitar bloqueio.'));
        $this->redirect('/admin/whatsapp/fila');
    }

    /* ------------------------------------------------------------ provedor */

    public function config(): string
    {
        $secrets = [];
        foreach (Setting::SECRETS as $k) {
            $secrets[$k] = (string)Setting::get($k) !== '';
        }
        return $this->view('admin/whatsapp-config', [
            'title' => 'Configurar WhatsApp',
            'nav' => 'whatsapp',
            'drivers' => Whatsapp::DRIVERS,
            'secrets' => $secrets,
            'webhookUrl' => abs_url('/'),
        ]);
    }

    public function saveConfig(): never
    {
        $driver = $this->req->str('wa_driver');
        if (!isset(Whatsapp::DRIVERS[$driver])) {
            $this->fail('Escolha um provedor.', '/admin/whatsapp/config');
        }
        $values = ['wa_driver' => $driver];
        foreach (['wa_cloud_phone_id', 'wa_cloud_lang', 'wa_evo_url', 'wa_evo_instance', 'wa_zapi_instance', 'wa_hook_url'] as $k) {
            $values[$k] = $this->req->str($k);
        }
        foreach (['wa_evo_url', 'wa_hook_url'] as $k) {
            if ($values[$k] !== '' && !preg_match('#^https?://#i', $values[$k])) {
                $this->fail('A URL precisa começar com http:// ou https://', '/admin/whatsapp/config');
            }
        }
        $values['wa_delay_ms'] = (string)max(0, min(10000, $this->req->int('wa_delay_ms', 1200)));
        Setting::setMany($values);
        // Segredos: campo em branco mantém o valor atual.
        foreach (Setting::SECRETS as $k) {
            $v = trim((string)$this->req->input($k, ''));
            if ($v !== '') {
                Setting::set($k, $v);
            }
        }
        Audit::log('whatsapp.config', null, null, $driver);
        flash('ok', 'Configuração salva. Use "Enviar mensagem de teste" para conferir.');
        $this->redirect('/admin/whatsapp/config');
    }
}
