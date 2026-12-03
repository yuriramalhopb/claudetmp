<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Core\HttpException;
use App\Models\Appointment;
use App\Services\Loyalty;
use App\Services\Messages;
use App\Services\Phone;
use App\Services\Whatsapp;

final class CustomerController extends AdminController
{
    private const BASE = "SELECT c.*,
        (SELECT COUNT(*) FROM appointments a WHERE a.customer_id = c.id AND a.status = 'done') AS visits,
        (SELECT MAX(a.starts_at) FROM appointments a WHERE a.customer_id = c.id AND a.status = 'done') AS last_visit,
        (SELECT COALESCE(SUM(a.paid_total),0) FROM appointments a WHERE a.customer_id = c.id AND a.status = 'done') AS spent
        FROM customers c";

    public function index(): string
    {
        $q = $this->req->str('q');
        $filter = $this->req->str('filtro');
        $sql = self::BASE . ' WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $digits = preg_replace('/\D+/', '', $q);
            $sql .= ' AND (c.name LIKE ? OR c.email LIKE ?' . ($digits !== '' ? ' OR c.phone LIKE ?' : '') . ')';
            array_push($params, '%' . $q . '%', '%' . $q . '%');
            if ($digits !== '') {
                $params[] = '%' . $digits . '%';
            }
        }
        $sql .= match ($filter) {
            'inativos' => ' AND (SELECT MAX(a.starts_at) FROM appointments a WHERE a.customer_id = c.id AND a.status = \'done\') < DATE_SUB(NOW(), INTERVAL 45 DAY)',
            'aniversario' => ' AND MONTH(c.birthday) = MONTH(CURDATE())',
            'novos' => ' AND c.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)',
            'bloqueados' => ' AND c.blocked = 1',
            default => '',
        };
        $sort = $this->req->str('ordem');
        $sql .= match ($sort) {
            'recentes' => ' ORDER BY c.created_at DESC',
            'visitas' => ' ORDER BY visits DESC',
            'gasto' => ' ORDER BY spent DESC',
            'ultima' => ' ORDER BY last_visit DESC',
            default => ' ORDER BY c.name',
        };
        $page = max(1, $this->req->int('pagina', 1));
        $total = (int)DB::val('SELECT COUNT(*) FROM (' . $sql . ') t', $params);
        $per = 50;
        $rows = DB::all($sql . ' LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $params);

        if ($this->req->str('export') === 'csv' && $this->isAdmin()) {
            $all = DB::all($sql, $params);
            Audit::log('customers.export', null, null, count($all) . ' clientes');
            send_csv('clientes-' . date('Ymd') . '.csv', ['Nome', 'WhatsApp', 'E-mail', 'Aniversário', 'Visitas', 'Última visita', 'Total gasto', 'Aceita WhatsApp'],
                array_map(static fn($c) => [$c['name'], $c['phone'], $c['email'], $c['birthday'], $c['visits'], $c['last_visit'], $c['spent'], $c['whatsapp_optin'] ? 'sim' : 'não'], $all));
        }
        return $this->view('admin/customers', [
            'title' => 'Clientes', 'nav' => 'clientes', 'rows' => $rows, 'q' => $q, 'filter' => $filter, 'sort' => $sort,
            'page' => $page, 'pages' => (int)ceil($total / $per), 'total' => $total, 'isAdmin' => $this->isAdmin(),
        ]);
    }

    public function create(): string
    {
        return $this->view('admin/customer-form', ['title' => 'Novo cliente', 'nav' => 'clientes', 'c' => null]);
    }

    public function store(): never
    {
        $data = $this->validated(null);
        $id = DB::insert('customers', $data + ['source' => 'admin']);
        Audit::log('customer.create', 'customer', $id);
        flash('ok', 'Cliente cadastrado.');
        $this->redirect('/admin/clientes/' . $id);
    }

    public function show(int $id): string
    {
        $c = DB::one(self::BASE . ' WHERE c.id = ?', [$id]) ?? throw new HttpException(404, 'Cliente não encontrado.');
        $own = $this->ownBarber();
        return $this->view('admin/customer', [
            'title' => $c['name'],
            'nav' => 'clientes',
            'c' => $c,
            'history' => DB::all(Appointment::BASE . ' WHERE a.customer_id = ?' . ($own ? ' AND a.barber_id = ' . (int)$own : '') . ' ORDER BY a.starts_at DESC LIMIT 40', [$id]),
            'loyalty' => Loyalty::progress($id),
            'messages' => DB::all('SELECT id, kind, status, scheduled_at, sent_at, body FROM message_queue WHERE customer_id = ? ORDER BY id DESC LIMIT 15', [$id]),
            'isAdmin' => $this->isAdmin(),
            'waMode' => Whatsapp::mode(),
        ]);
    }

    public function edit(int $id): string
    {
        $c = DB::one('SELECT * FROM customers WHERE id = ?', [$id]) ?? throw new HttpException(404, 'Cliente não encontrado.');
        return $this->view('admin/customer-form', ['title' => 'Editar cliente', 'nav' => 'clientes', 'c' => $c]);
    }

    public function update(int $id): never
    {
        DB::one('SELECT id FROM customers WHERE id = ?', [$id]) ?? throw new HttpException(404);
        DB::update('customers', $id, $this->validated($id));
        Audit::log('customer.update', 'customer', $id);
        flash('ok', 'Cliente atualizado.');
        $this->redirect('/admin/clientes/' . $id);
    }

    public function delete(int $id): never
    {
        if ((int)DB::val('SELECT COUNT(*) FROM appointments WHERE customer_id = ?', [$id]) > 0) {
            $this->fail('Este cliente tem histórico de atendimentos e não pode ser excluído. Marque como "bloqueado" se não quiser mais agendamentos dele.', '/admin/clientes/' . $id);
        }
        DB::run('DELETE FROM message_queue WHERE customer_id = ?', [$id]);
        DB::delete('customers', $id);
        Audit::log('customer.delete', 'customer', $id);
        flash('ok', 'Cliente excluído.');
        $this->redirect('/admin/clientes');
    }

    /** Mensagem avulsa para o cliente (entra na fila; no modo manual vira link wa.me). */
    public function message(int $id): never
    {
        $c = DB::one('SELECT * FROM customers WHERE id = ?', [$id]) ?? throw new HttpException(404);
        $text = $this->req->str('text');
        if ($text === '') {
            $this->fail('Escreva a mensagem.', '/admin/clientes/' . $id);
        }
        if (!$c['whatsapp_optin']) {
            $this->fail('Este cliente optou por não receber mensagens.', '/admin/clientes/' . $id);
        }
        $qid = Messages::enqueue('broadcast', ['phone' => $c['phone'], 'customer_id' => $id, 'optin' => true],
            \App\Services\Scheduler::customerVars($c), ['body' => $text]);
        flash($qid ? 'ok' : 'error', $qid ? 'Mensagem criada. Veja em WhatsApp → Fila.' : 'WhatsApp está desligado nas configurações.');
        $this->redirect('/admin/clientes/' . $id);
    }

    private function validated(?int $id): array
    {
        $name = $this->req->str('name');
        $phone = Phone::normalize($this->req->str('phone'));
        $url = $id ? '/admin/clientes/' . $id . '/editar' : '/admin/clientes/novo';
        if (mb_strlen($name) < 2) {
            $this->fail('Informe o nome.', $url);
        }
        if (!$phone) {
            $this->fail('WhatsApp inválido. Use DDD + número, ex.: (11) 99999-8888.', $url);
        }
        $dup = DB::val('SELECT id FROM customers WHERE phone = ? AND id <> ?', [$phone, $id ?? 0]);
        if ($dup) {
            $this->fail('Já existe um cliente com esse WhatsApp.', $url);
        }
        $email = $this->req->str('email');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('E-mail inválido.', $url);
        }
        $bd = $this->req->str('birthday');
        return [
            'name' => mb_substr($name, 0, 120),
            'phone' => $phone,
            'email' => $email ?: null,
            'birthday' => is_valid_date($bd) ? $bd : null,
            'notes' => mb_substr($this->req->str('notes'), 0, 5000) ?: null,
            'whatsapp_optin' => $this->req->bool('whatsapp_optin') ? 1 : 0,
            'blocked' => $this->req->bool('blocked') ? 1 : 0,
        ];
    }
}
