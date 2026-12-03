<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;

/** Folgas, férias, feriados e bloqueios de agenda. */
final class TimeOffController extends AdminController
{
    public function index(): string
    {
        return $this->view('admin/timeoff', [
            'title' => 'Folgas e feriados',
            'nav' => 'folgas',
            'rows' => DB::all(
                'SELECT t.*, b.name AS bname FROM time_off t LEFT JOIN barbers b ON b.id = t.barber_id WHERE t.ends_at >= ? ORDER BY t.starts_at',
                [date('Y-m-d H:i:s', time() - 86400)]
            ),
            'barbers' => DB::all('SELECT id, name FROM barbers WHERE active = 1 ORDER BY sort_order, name'),
        ]);
    }

    public function store(): never
    {
        $sd = $this->req->str('start_date');
        $ed = $this->req->str('end_date', $sd);
        if (!is_valid_date($sd) || !is_valid_date($ed) || $ed < $sd) {
            $this->fail('Informe uma data inicial e final válidas.', '/admin/folgas');
        }
        $allDay = $this->req->bool('all_day');
        $st = $allDay ? '00:00' : $this->req->str('start_time', '00:00');
        $et = $allDay ? '23:59' : $this->req->str('end_time', '23:59');
        if (!is_valid_time($st) || !is_valid_time($et)) {
            $this->fail('Horário inválido.', '/admin/folgas');
        }
        $starts = $sd . ' ' . $st . ':00';
        $ends = $ed . ' ' . $et . ':' . ($allDay ? '59' : '00');
        if ($ends <= $starts) {
            $this->fail('O fim precisa ser depois do início.', '/admin/folgas');
        }
        $barber = $this->req->int('barber_id') ?: null;
        $id = DB::insert('time_off', ['barber_id' => $barber, 'starts_at' => $starts, 'ends_at' => $ends, 'reason' => mb_substr($this->req->str('reason'), 0, 190) ?: null]);
        $conflicts = (int)DB::val(
            "SELECT COUNT(*) FROM appointments WHERE status IN ('pending','confirmed') AND starts_at < ? AND ends_at > ?" . ($barber ? ' AND barber_id = ' . (int)$barber : ''),
            [$ends, $starts]
        );
        Audit::log('timeoff.create', 'time_off', $id);
        flash('ok', 'Bloqueio criado.' . ($conflicts ? " Atenção: já existem $conflicts agendamento(s) nesse período — remarque ou cancele pela agenda." : ''));
        $this->redirect('/admin/folgas');
    }

    public function delete(int $id): never
    {
        DB::delete('time_off', $id);
        Audit::log('timeoff.delete', 'time_off', $id);
        flash('ok', 'Bloqueio removido.');
        $this->redirect('/admin/folgas');
    }
}
