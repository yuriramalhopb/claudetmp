<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\DB;
use App\Core\HttpException;
use App\Models\Appointment;
use App\Models\Setting;
use App\Services\Availability;
use App\Services\Booking;
use App\Services\BookingException;
use App\Services\Checkout;
use App\Services\Loyalty;
use App\Services\Messages;
use App\Services\Whatsapp;

final class AppointmentController extends AdminController
{
    private const PPM = 1.3;   // pixels por minuto na grade da agenda

    /* ------------------------------------------------------------ agenda do dia */

    public function agenda(): string
    {
        $date = $this->dateParam();
        $own = $this->ownBarber();
        $barbers = DB::all('SELECT id, name FROM barbers WHERE active = 1 ORDER BY sort_order, name');
        if ($own) {
            $barbers = array_values(array_filter($barbers, static fn($b) => (int)$b['id'] === $own));
        } elseif (($f = $this->req->int('barbeiro')) > 0) {
            $barbers = array_values(array_filter($barbers, static fn($b) => (int)$b['id'] === $f));
        }
        $ids = array_map(static fn($b) => (int)$b['id'], $barbers) ?: [0];
        $appts = DB::all(
            Appointment::BASE . ' WHERE a.starts_at >= ? AND a.starts_at < ? AND a.barber_id IN (' . DB::in($ids) . ') ORDER BY a.starts_at',
            [$date . ' 00:00:00', date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00', ...$ids]
        );
        $weekday = (int)date('w', strtotime($date));
        $hours = DB::all('SELECT barber_id, start_time, end_time FROM barber_hours WHERE weekday = ? AND barber_id IN (' . DB::in($ids) . ')', [$weekday, ...$ids]);
        $off = DB::all(
            'SELECT barber_id, starts_at, ends_at, reason FROM time_off WHERE starts_at < ? AND ends_at > ? AND (barber_id IS NULL OR barber_id IN (' . DB::in($ids) . '))',
            [date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00', $date . ' 00:00:00', ...$ids]
        );

        // Limites verticais da grade
        $min = 8 * 60;
        $max = 20 * 60;
        if ($hours) {
            $min = min(array_map(fn($h) => $this->minutes($h['start_time']), $hours));
            $max = max(array_map(fn($h) => $this->minutes($h['end_time']), $hours));
        }
        foreach ($appts as $a) {
            if ($a['status'] === 'cancelled') {
                continue;
            }
            $min = min($min, intdiv($this->minutes(date('H:i', strtotime($a['starts_at']))), 60) * 60);
            $max = max($max, (int)ceil($this->minutes(date('H:i', strtotime($a['ends_at']))) / 60) * 60);
        }
        $min = intdiv($min, 60) * 60;
        $max = min(24 * 60, (int)ceil($max / 60) * 60);

        $cols = [];
        foreach ($barbers as $b) {
            $bid = (int)$b['id'];
            $blocks = [];
            $work = array_values(array_filter($hours, static fn($h) => (int)$h['barber_id'] === $bid));
            usort($work, static fn($x, $y) => strcmp($x['start_time'], $y['start_time']));
            $cursor = $min;
            foreach ($work as $w) {
                $s = $this->minutes($w['start_time']);
                $e = $this->minutes($w['end_time']);
                if ($s > $cursor) {
                    $blocks[] = $this->block($cursor, $s, $min, 'off', 'Fora do expediente');
                }
                $cursor = max($cursor, $e);
            }
            if (!$work) {
                $blocks[] = $this->block($min, $max, $min, 'off', 'Não atende neste dia');
            } elseif ($cursor < $max) {
                $blocks[] = $this->block($cursor, $max, $min, 'off', 'Fora do expediente');
            }
            foreach ($off as $o) {
                if ($o['barber_id'] !== null && (int)$o['barber_id'] !== $bid) {
                    continue;
                }
                $s = max($min, strtotime($o['starts_at']) < strtotime($date) ? $min : $this->minutes(date('H:i', strtotime($o['starts_at']))));
                $e = strtotime($o['ends_at']) >= strtotime($date . ' +1 day') ? $max : min($max, $this->minutes(date('H:i', strtotime($o['ends_at']))));
                if ($e > $s) {
                    $blocks[] = $this->block($s, $e, $min, 'timeoff', $o['reason'] ?: 'Folga / bloqueio');
                }
            }
            $items = [];
            foreach ($appts as $a) {
                if ((int)$a['barber_id'] !== $bid || $a['status'] === 'cancelled') {
                    continue;
                }
                $s = $this->minutes(date('H:i', strtotime($a['starts_at'])));
                $e = $this->minutes(date('H:i', strtotime($a['ends_at'])));
                if (date('Y-m-d', strtotime($a['ends_at'] . ' -1 second')) !== $date) {
                    $e = 24 * 60;
                }
                $a['top'] = round(($s - $min) * self::PPM, 1);
                $a['height'] = max(24.0, round(($e - $s) * self::PPM, 1));
                $items[] = $a;
            }
            $cols[] = ['barber' => $b, 'blocks' => $blocks, 'items' => $items];
        }

        return $this->view('admin/agenda', [
            'title' => 'Agenda',
            'nav' => 'agenda',
            'date' => $date,
            'cols' => $cols,
            'gridMin' => $min,
            'gridMax' => $max,
            'ppm' => self::PPM,
            'appts' => $appts,
            'allBarbers' => DB::all('SELECT id, name FROM barbers WHERE active = 1 ORDER BY sort_order, name'),
            'filterBarber' => $own ?: $this->req->int('barbeiro'),
        ]);
    }

    /* ------------------------------------------------------------ lista */

    public function index(): string
    {
        $from = $this->dateParam('de', date('Y-m-d'));
        $to = $this->dateParam('ate', date('Y-m-d', strtotime('+7 days')));
        $status = $this->req->str('status');
        $barber = $this->ownBarber() ?: $this->req->int('barbeiro');
        $q = $this->req->str('q');
        $sql = Appointment::BASE . ' WHERE a.starts_at >= ? AND a.starts_at < ?';
        $params = [$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'];
        if (isset(STATUS_LABELS[$status])) {
            $sql .= ' AND a.status = ?';
            $params[] = $status;
        }
        if ($barber) {
            $sql .= ' AND a.barber_id = ?';
            $params[] = $barber;
        }
        if ($q !== '') {
            $sql .= ' AND (c.name LIKE ? OR c.phone LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . preg_replace('/\D+/', '', $q) . '%';
        }
        $rows = DB::all($sql . ' ORDER BY a.starts_at LIMIT 500', $params);
        return $this->view('admin/appointments', [
            'title' => 'Agendamentos', 'nav' => 'agendamentos', 'rows' => $rows,
            'from' => $from, 'to' => $to, 'status' => $status, 'barber' => $barber, 'q' => $q,
            'barbers' => DB::all('SELECT id, name FROM barbers WHERE active = 1 ORDER BY sort_order, name'),
        ]);
    }

    /* ------------------------------------------------------------ novo */

    public function create(): string
    {
        $own = $this->ownBarber();
        return $this->view('admin/appointment-form', [
            'title' => 'Novo agendamento',
            'nav' => 'agenda',
            'services' => DB::all('SELECT id, category, name, duration_min, price FROM services WHERE active = 1 ORDER BY category, sort_order, name'),
            'barbers' => $own
                ? DB::all('SELECT id, name FROM barbers WHERE id = ?', [$own])
                : DB::all('SELECT id, name FROM barbers WHERE active = 1 ORDER BY sort_order, name'),
            'pre' => [
                'date' => $this->dateParam('data'),
                'time' => preg_match('/^\d{2}:\d{2}$/', $this->req->str('hora')) ? $this->req->str('hora') : '',
                'barber' => $own ?: $this->req->int('barbeiro'),
                'phone' => $this->req->str('telefone'),
            ],
        ]);
    }

    public function store(): never
    {
        $own = $this->ownBarber();
        $barber = $own ?: $this->req->int('barber_id');
        try {
            $id = Booking::create([
                'name' => $this->req->str('name'),
                'phone' => $this->req->str('phone'),
                'email' => $this->req->str('email'),
                'optin' => !$this->req->bool('no_optin'),
                'services' => $this->req->ints('services'),
                'barber_id' => $barber,
                'date' => $this->req->str('date'),
                'time' => $this->req->str('time'),
                'notes' => $this->req->str('notes'),
                'source' => $this->req->bool('walkin') ? 'walkin' : 'admin',
                'created_by' => Auth::id(),
                'force' => $this->req->bool('force'),
            ]);
        } catch (BookingException $e) {
            $this->fail($e->getMessage(), '/admin/agendamentos/novo?data=' . rawurlencode($this->req->str('date')));
        }
        flash('ok', 'Agendamento criado.');
        $this->redirect('/admin/agendamentos/' . $id);
    }

    /* ------------------------------------------------------------ detalhe e ações */

    public function show(int $id): string
    {
        $a = $this->find($id);
        $services = DB::all('SELECT * FROM appointment_services WHERE appointment_id = ? ORDER BY id', [$id]);
        $ctx = Messages::context($id);
        $vars = $ctx ? Messages::vars($ctx) : [];
        $quick = [];
        foreach (['confirmation', 'reminder_24h', 'reminder_2h', 'reschedule'] as $k) {
            $tpl = DB::one('SELECT label, body FROM message_templates WHERE code = ?', [$k]);
            if ($tpl) {
                $quick[$k] = ['label' => $tpl['label'], 'link' => wa_link($a['cphone'], Messages::render($tpl['body'], $vars))];
            }
        }
        return $this->view('admin/appointment', [
            'title' => 'Agendamento #' . $id,
            'nav' => 'agenda',
            'a' => $a,
            'services' => $services,
            'quick' => $quick,
            'loyalty' => Loyalty::progress((int)$a['customer_id']),
            'products' => DB::all('SELECT id, name, price, stock FROM products WHERE active = 1 AND stock > 0 ORDER BY name'),
            'sale' => DB::one('SELECT * FROM sales WHERE appointment_id = ?', [$id]),
            'barbers' => DB::all('SELECT id, name FROM barbers WHERE active = 1 ORDER BY sort_order, name'),
            'messages' => DB::all('SELECT kind, status, scheduled_at, sent_at, error FROM message_queue WHERE appointment_id = ? ORDER BY id DESC LIMIT 15', [$id]),
            'waMode' => Whatsapp::mode(),
            'isAdmin' => $this->isAdmin(),
            'review' => DB::one('SELECT rating, comment FROM reviews WHERE appointment_id = ?', [$id]),
        ]);
    }

    public function status(int $id): never
    {
        $a = $this->find($id);
        $action = $this->req->str('action');
        try {
            switch ($action) {
                case 'confirm':
                    Booking::confirm($id);
                    flash('ok', 'Agendamento confirmado.');
                    break;
                case 'start':
                    DB::run("UPDATE appointments SET status = 'in_progress' WHERE id = ? AND status IN ('pending','confirmed')", [$id]);
                    flash('ok', 'Atendimento iniciado.');
                    break;
                case 'noshow':
                    DB::run("UPDATE appointments SET status = 'no_show' WHERE id = ? AND status IN ('pending','confirmed','in_progress')", [$id]);
                    flash('ok', 'Marcado como falta.');
                    break;
                case 'undo':
                    DB::run("UPDATE appointments SET status = 'confirmed' WHERE id = ? AND status IN ('no_show','in_progress')", [$id]);
                    flash('ok', 'Status desfeito.');
                    break;
                case 'cancel':
                    Booking::cancel($id, 'staff', $this->req->str('reason'));
                    flash('ok', 'Agendamento cancelado e cliente avisado.');
                    break;
                case 'reopen':
                    if (!$this->isAdmin()) {
                        throw new HttpException(403, 'Só o administrador pode reabrir um atendimento.');
                    }
                    Checkout::reopen($id);
                    flash('ok', 'Atendimento reaberto; lançamentos e estoque foram revertidos.');
                    break;
                default:
                    flash('error', 'Ação inválida.');
            }
        } catch (BookingException $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/admin/agendamentos/' . $id);
    }

    public function checkout(int $id): never
    {
        $this->find($id);
        $products = [];
        foreach ((array)$this->req->input('products', []) as $pid => $qty) {
            if ((int)$qty > 0) {
                $products[(int)$pid] = (int)$qty;
            }
        }
        try {
            Checkout::complete($id, [
                'payment_method' => $this->req->str('payment_method', 'dinheiro'),
                'discount' => $this->req->money('discount'),
                'tip' => $this->req->money('tip'),
                'loyalty' => $this->req->bool('loyalty'),
                'products' => $products,
            ]);
            flash('ok', 'Atendimento concluído e pagamento registrado.');
        } catch (BookingException $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/admin/agendamentos/' . $id);
    }

    public function reschedule(int $id): never
    {
        $this->find($id);
        $barber = $this->ownBarber() ?: ($this->req->int('barber_id') ?: null);
        try {
            Booking::reschedule($id, $this->req->str('date'), $this->req->str('time'), 'staff', $barber, $this->req->bool('force'));
            flash('ok', 'Horário remarcado e cliente avisado.');
        } catch (BookingException $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/admin/agendamentos/' . $id);
    }

    public function notes(int $id): never
    {
        $this->find($id);
        DB::update('appointments', $id, ['notes' => mb_substr($this->req->str('notes'), 0, 500) ?: null]);
        flash('ok', 'Observação salva.');
        $this->redirect('/admin/agendamentos/' . $id);
    }

    /** Enfileira uma mensagem de um modelo para o cliente (envio automático ou fila manual). */
    public function message(int $id): never
    {
        $this->find($id);
        $kind = $this->req->str('kind');
        $ctx = Messages::context($id);
        if (!$ctx || !isset(Messages::DEFAULTS[$kind]) || str_starts_with($kind, 'staff_')) {
            $this->fail('Modelo inválido.', '/admin/agendamentos/' . $id);
        }
        if (!$ctx['whatsapp_optin']) {
            $this->fail('Este cliente optou por não receber mensagens.', '/admin/agendamentos/' . $id);
        }
        $q = Messages::toCustomer($kind, $ctx);
        flash($q ? 'ok' : 'error', $q
            ? (Whatsapp::mode() === 'manual' ? 'Mensagem criada em "WhatsApp → Fila": abra e envie com 1 clique.' : 'Mensagem enviada para a fila de envio.')
            : 'Não foi possível criar a mensagem (modelo desativado ou WhatsApp desligado).');
        $this->redirect('/admin/agendamentos/' . $id);
    }

    /* ------------------------------------------------------------ APIs auxiliares (JSON) */

    /** GET /admin/api/slots — horários livres sem regra de antecedência (equipe pode encaixar). */
    public function slots(): never
    {
        $date = $this->req->str('date');
        $barber = $this->ownBarber() ?: $this->req->int('barber');
        $exclude = $this->req->int('exclude') ?: null;
        $services = $this->req->ints('services');
        if (!$services || !$barber) {
            $this->json(['slots' => []]);
        }
        if ($exclude) {
            $this->authorizeAppointment($this->find($exclude));
        }
        $slots = Availability::slots($date, $services, $barber, $exclude, false, false);
        $this->json(['slots' => array_keys($slots)]);
    }

    /** GET /admin/api/clientes?q= — autocompletar cliente pelo telefone/nome. */
    public function customers(): never
    {
        $q = $this->req->str('q');
        if (mb_strlen($q) < 3) {
            $this->json(['items' => []]);
        }
        $digits = preg_replace('/\D+/', '', $q);
        $rows = DB::all(
            'SELECT id, name, phone, email FROM customers WHERE name LIKE ? ' . ($digits !== '' ? 'OR phone LIKE ? ' : '') . 'ORDER BY name LIMIT 8',
            $digits !== '' ? ['%' . $q . '%', '%' . $digits . '%'] : ['%' . $q . '%']
        );
        $this->json(['items' => array_map(static fn($r) => $r + ['fmt' => \App\Services\Phone::format($r['phone'])], $rows)]);
    }

    /* ------------------------------------------------------------ util */

    private function find(int $id): array
    {
        $a = Appointment::find($id);
        if (!$a) {
            throw new HttpException(404, 'Agendamento não encontrado.');
        }
        $this->authorizeAppointment($a);
        return $a;
    }

    private function minutes(string $hhmm): int
    {
        return (int)substr($hhmm, 0, 2) * 60 + (int)substr($hhmm, 3, 2);
    }

    private function block(int $from, int $to, int $min, string $type, string $label): array
    {
        return ['top' => round(($from - $min) * self::PPM, 1), 'height' => round(($to - $from) * self::PPM, 1), 'type' => $type, 'label' => $label];
    }
}
