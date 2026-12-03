<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\HttpException;
use App\Core\RateLimit;
use App\Models\Setting;
use App\Services\Availability;
use App\Services\Booking;
use App\Services\BookingException;
use App\Services\Catalog;
use App\Services\Ics;
use App\Services\Loyalty;
use App\Services\Messages;

final class BookingController extends Controller
{
    /* ------------------------------------------------------------ assistente de agendamento */

    public function form(): string
    {
        $services = [];
        foreach (DB::all('SELECT id, category, name, description, duration_min, price FROM services WHERE active = 1 AND online = 1 ORDER BY category, sort_order, name') as $s) {
            $services[] = ['id' => (int)$s['id'], 'cat' => $s['category'], 'name' => $s['name'], 'desc' => $s['description'], 'dur' => (int)$s['duration_min'], 'price' => (float)$s['price']];
        }
        $barbers = [];
        foreach (Catalog::barbers() as $b) {
            $ov = [];
            foreach (DB::all('SELECT service_id, price, duration_min FROM barber_services WHERE barber_id = ?', [$b['id']]) as $r) {
                $ov[(int)$r['service_id']] = ['price' => $r['price'] !== null ? (float)$r['price'] : null, 'dur' => $r['duration_min'] !== null ? (int)$r['duration_min'] : null];
            }
            $barbers[] = ['id' => (int)$b['id'], 'name' => $b['name'], 'bio' => $b['bio'], 'photo' => upload_url($b['photo']), 'rating' => $b['rating'], 'ov' => $ov];
        }
        return $this->view('site/booking', [
            'title' => 'Agendar horário',
            'boot' => [
                'services' => $services,
                'barbers' => $barbers,
                'maxDays' => Setting::int('max_days_ahead', 30),
                'pre' => ['service' => $this->req->int('servico'), 'barber' => $this->req->int('barbeiro')],
            ],
        ]);
    }

    /** GET /api/slots?date=Y-m-d&services=1,2&barber=0  (ou appt=TOKEN para remarcação) */
    public function slots(): never
    {
        [$services, $barber, $exclude] = $this->slotContext();
        $date = $this->req->str('date');
        $slots = Availability::slots($date, $services, $barber ?: null, $exclude);
        $this->json(['date' => $date, 'slots' => array_keys($slots)]);
    }

    /** GET /api/days?from=Y-m-d&count=21&services=1,2&barber=0 */
    public function days(): never
    {
        [$services, $barber, $exclude] = $this->slotContext();
        $from = $this->req->str('from', date('Y-m-d'));
        if (!is_valid_date($from) || $from < date('Y-m-d')) {
            $from = date('Y-m-d');
        }
        $count = max(1, min(45, $this->req->int('count', 21)));
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $d = date('Y-m-d', strtotime($from . ' +' . $i . ' days'));
            $out[$d] = count(Availability::slots($d, $services, $barber ?: null, $exclude));
        }
        $this->json(['days' => $out]);
    }

    /** @return array{0:int[],1:int,2:?int} */
    private function slotContext(): array
    {
        if (($token = $this->req->str('appt')) !== '') {
            $a = $this->byToken($token);
            $ids = array_map('intval', array_column(DB::all('SELECT service_id FROM appointment_services WHERE appointment_id = ? AND service_id IS NOT NULL', [$a['id']]), 'service_id'));
            return [$ids, (int)$a['barber_id'], (int)$a['id']];
        }
        return [$this->req->ints('services'), $this->req->int('barber'), null];
    }

    /** POST /api/agendar */
    public function store(): never
    {
        if ($this->req->str('website') !== '') {            // honeypot
            $this->json(['ok' => true, 'url' => url('/')]);
        }
        if (!RateLimit::allow('book:' . $this->req->ip(), 8, 3600)) {
            $this->json(['ok' => false, 'error' => 'Muitos pedidos em pouco tempo. Tente de novo mais tarde ou chame a gente no WhatsApp.'], 429);
        }
        try {
            $id = Booking::create([
                'name' => $this->req->str('name'),
                'phone' => $this->req->str('phone'),
                'email' => $this->req->str('email'),
                'birthday' => $this->req->str('birthday'),
                'optin' => $this->req->bool('optin'),
                'services' => $this->req->ints('services'),
                'barber_id' => $this->req->int('barber'),
                'date' => $this->req->str('date'),
                'time' => $this->req->str('time'),
                'notes' => $this->req->str('notes'),
                'source' => 'online',
            ]);
        } catch (BookingException $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
        $token = (string)DB::val('SELECT token FROM appointments WHERE id = ?', [$id]);
        $this->json(['ok' => true, 'url' => url('/agendamento/' . $token)]);
    }

    /* ------------------------------------------------------------ página do cliente */

    public function show(string $token): string
    {
        $ctx = $this->ctxByToken($token);
        $loyalty = Loyalty::progress((int)$ctx['customer_id']);
        return $this->view('site/appointment', [
            'title' => 'Seu agendamento',
            'a' => $ctx,
            'canChange' => Booking::customerCanChange($ctx),
            'loyalty' => $loyalty,
            'review' => DB::one('SELECT rating FROM reviews WHERE appointment_id = ?', [$ctx['id']]),
        ]);
    }

    public function cancel(string $token): never
    {
        $a = $this->byToken($token);
        if (!Booking::customerCanChange($a)) {
            flash('error', 'Não dá mais para cancelar por aqui. Fale com a gente pelo WhatsApp.');
            $this->redirect('/agendamento/' . $token);
        }
        try {
            Booking::cancel((int)$a['id'], 'customer', $this->req->str('reason'));
            flash('ok', 'Agendamento cancelado.');
        } catch (BookingException $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/agendamento/' . $token);
    }

    public function rescheduleForm(string $token): string
    {
        $ctx = $this->ctxByToken($token);
        if (!Booking::customerCanChange($ctx)) {
            flash('error', 'Não dá mais para remarcar por aqui. Fale com a gente pelo WhatsApp.');
            $this->redirect('/agendamento/' . $token);
        }
        return $this->view('site/reschedule', [
            'title' => 'Remarcar horário',
            'a' => $ctx,
            'boot' => ['token' => $token, 'maxDays' => Setting::int('max_days_ahead', 30)],
        ]);
    }

    public function reschedule(string $token): never
    {
        $a = $this->byToken($token);
        if (!Booking::customerCanChange($a)) {
            $this->json(['ok' => false, 'error' => 'Não dá mais para remarcar por aqui.'], 422);
        }
        if (!RateLimit::allow('resched:' . $a['id'], 6, 3600)) {
            $this->json(['ok' => false, 'error' => 'Muitas remarcações. Fale com a gente pelo WhatsApp.'], 429);
        }
        try {
            Booking::reschedule((int)$a['id'], $this->req->str('date'), $this->req->str('time'), 'customer');
        } catch (BookingException $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
        flash('ok', 'Horário remarcado!');
        $this->json(['ok' => true, 'url' => url('/agendamento/' . $token)]);
    }

    public function ics(string $token): never
    {
        $ctx = $this->ctxByToken($token);
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="horario-barbearia.ics"');
        echo Ics::appointment($ctx);
        exit;
    }

    /* ------------------------------------------------------------ avaliação */

    public function reviewForm(string $token): string
    {
        $ctx = $this->ctxByToken($token);
        return $this->view('site/review', [
            'title' => 'Avaliar atendimento',
            'a' => $ctx,
            'done' => (bool)DB::val('SELECT id FROM reviews WHERE appointment_id = ?', [$ctx['id']]),
        ]);
    }

    public function reviewStore(string $token): never
    {
        $a = $this->ctxByToken($token);
        if ($a['status'] !== 'done') {
            $this->fail('Você só pode avaliar depois do atendimento.', '/avaliar/' . $token);
        }
        $rating = $this->req->int('rating');
        if ($rating < 1 || $rating > 5) {
            $this->fail('Escolha de 1 a 5 estrelas.', '/avaliar/' . $token);
        }
        if (!RateLimit::allow('review:' . $this->req->ip(), 10, 3600)) {
            $this->fail('Muitas tentativas. Tente de novo mais tarde.', '/avaliar/' . $token);
        }
        try {
            DB::insert('reviews', [
                'appointment_id' => $a['id'],
                'barber_id' => $a['barber_id'],
                'customer_id' => $a['customer_id'],
                'rating' => $rating,
                'comment' => mb_substr($this->req->str('comment'), 0, 1000) ?: null,
                'published' => $rating >= 3 ? 1 : 0,   // notas baixas ficam para o dono revisar antes de aparecer no site
            ]);
            if ($rating <= 2) {
                \App\Services\StaffEvent::add(null, 'review', 'Avaliação baixa (' . $rating . '★)', $a['cname'] . ' avaliou ' . $a['bname'], '/admin/avaliacoes');
            }
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
        }
        flash('ok', 'Obrigado pela avaliação!');
        $this->redirect('/avaliar/' . $token);
    }

    /* ------------------------------------------------------------ util */

    private function byToken(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{40}$/', $token)) {
            throw new HttpException(404);
        }
        $a = DB::one('SELECT * FROM appointments WHERE token = ?', [$token]);
        if (!$a) {
            throw new HttpException(404);
        }
        return $a;
    }

    private function ctxByToken(string $token): array
    {
        $a = $this->byToken($token);
        return Messages::context((int)$a['id']) ?? throw new HttpException(404);
    }
}
