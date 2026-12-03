<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Core\HttpException;
use App\Services\Phone;
use App\Services\Uploader;

final class BarberController extends AdminController
{
    public function index(): string
    {
        return $this->view('admin/barbers', [
            'title' => 'Equipe',
            'nav' => 'equipe',
            'rows' => DB::all(
                "SELECT b.*, (SELECT COUNT(*) FROM barber_services bs WHERE bs.barber_id = b.id) AS services_count,
                        (SELECT COUNT(*) FROM barber_hours h WHERE h.barber_id = b.id) AS hours_count
                 FROM barbers b ORDER BY b.active DESC, b.sort_order, b.name"
            ),
        ]);
    }

    public function create(): string
    {
        return $this->form(null);
    }

    public function edit(int $id): string
    {
        $b = DB::one('SELECT * FROM barbers WHERE id = ?', [$id]) ?? throw new HttpException(404);
        return $this->form($b);
    }

    private function form(?array $b): string
    {
        $hours = array_fill(0, 7, []);
        $linked = [];
        if ($b) {
            foreach (DB::all('SELECT weekday, start_time, end_time FROM barber_hours WHERE barber_id = ? ORDER BY weekday, start_time', [$b['id']]) as $h) {
                $hours[(int)$h['weekday']][] = [substr($h['start_time'], 0, 5), substr($h['end_time'], 0, 5)];
            }
            foreach (DB::all('SELECT * FROM barber_services WHERE barber_id = ?', [$b['id']]) as $r) {
                $linked[(int)$r['service_id']] = $r;
            }
        } else {
            foreach ([1, 2, 3, 4, 5] as $wd) {
                $hours[$wd] = [['09:00', '12:00'], ['13:30', '19:00']];
            }
            $hours[6] = [['09:00', '17:00']];
        }
        return $this->view('admin/barber-form', [
            'title' => $b ? 'Editar profissional' : 'Novo profissional',
            'nav' => 'equipe',
            'b' => $b,
            'hours' => $hours,
            'linked' => $linked,
            'services' => DB::all('SELECT id, category, name, price, duration_min FROM services WHERE active = 1 ORDER BY category, sort_order, name'),
            'newBarber' => !$b,
        ]);
    }

    public function store(): never
    {
        $this->save(null);
    }

    public function update(int $id): never
    {
        DB::one('SELECT id FROM barbers WHERE id = ?', [$id]) ?? throw new HttpException(404);
        $this->save($id);
    }

    private function save(?int $id): never
    {
        $url = $id ? '/admin/equipe/' . $id . '/editar' : '/admin/equipe/novo';
        $name = $this->req->str('name');
        if (mb_strlen($name) < 2) {
            $this->fail('Informe o nome do profissional.', $url);
        }
        $pct = $this->req->money('commission_pct');
        if ($pct < 0 || $pct > 100) {
            $this->fail('A comissão deve ficar entre 0% e 100%.', $url);
        }
        $phoneRaw = $this->req->str('phone');
        $phone = $phoneRaw !== '' ? Phone::normalize($phoneRaw) : null;
        if ($phoneRaw !== '' && !$phone) {
            $this->fail('WhatsApp do profissional inválido.', $url);
        }
        $data = [
            'name' => mb_substr($name, 0, 120),
            'bio' => mb_substr($this->req->str('bio'), 0, 500) ?: null,
            'phone' => $phone,
            'commission_pct' => $pct,
            'accepts_online' => $this->req->bool('accepts_online') ? 1 : 0,
            'active' => $this->req->bool('active') ? 1 : 0,
            'sort_order' => $this->req->int('sort_order'),
        ];
        $hours = $this->parseHours($url);

        $newPhoto = null;
        if ($file = $this->req->file('photo')) {
            try {
                $newPhoto = Uploader::image($file, 'barber', 900);
            } catch (\RuntimeException $e) {
                $this->fail($e->getMessage(), $url);
            }
        }

        $oldPhoto = $id ? DB::val('SELECT photo FROM barbers WHERE id = ?', [$id]) : null;
        $id = DB::tx(function () use ($id, $data, $newPhoto, $hours, $oldPhoto): int {
            if ($newPhoto) {
                $data['photo'] = $newPhoto;
            } elseif ($id && $this->req->bool('remove_photo')) {
                $data['photo'] = null;
            }
            if ($id) {
                DB::update('barbers', $id, $data);
            } else {
                $id = DB::insert('barbers', $data);
            }
            DB::run('DELETE FROM barber_hours WHERE barber_id = ?', [$id]);
            foreach ($hours as [$wd, $s, $e]) {
                DB::insert('barber_hours', ['barber_id' => $id, 'weekday' => $wd, 'start_time' => $s, 'end_time' => $e]);
            }
            DB::run('DELETE FROM barber_services WHERE barber_id = ?', [$id]);
            $valid = array_column(DB::all('SELECT id FROM services'), 'id');
            foreach ((array)$this->req->input('svc', []) as $sid => $_) {
                $sid = (int)$sid;
                if (!in_array($sid, array_map('intval', $valid), true)) {
                    continue;
                }
                $price = $this->req->post['price'][$sid] ?? '';
                $dur = $this->req->post['dur'][$sid] ?? '';
                DB::insert('barber_services', [
                    'barber_id' => $id,
                    'service_id' => $sid,
                    'price' => is_string($price) && trim($price) !== '' ? parse_money($price) : null,
                    'duration_min' => is_string($dur) && ctype_digit(trim($dur)) && (int)$dur >= 5 ? (int)$dur : null,
                ]);
            }
            return $id;
        });
        if (($newPhoto || $this->req->bool('remove_photo')) && $oldPhoto) {
            Uploader::delete((string)$oldPhoto);
        }
        Audit::log('barber.save', 'barber', $id, $data['name']);
        flash('ok', 'Profissional salvo.');
        $this->redirect('/admin/equipe');
    }

    /** @return array<int,array{0:int,1:string,2:string}> [weekday, início, fim] */
    private function parseHours(string $url): array
    {
        $out = [];
        $in = (array)$this->req->input('hours', []);
        for ($wd = 0; $wd < 7; $wd++) {
            foreach ((array)($in[$wd] ?? []) as $slot) {
                $s = trim((string)($slot['start'] ?? ''));
                $e = trim((string)($slot['end'] ?? ''));
                if ($s === '' && $e === '') {
                    continue;
                }
                if (!is_valid_time($s) || !is_valid_time($e) || $s >= $e) {
                    $this->fail('Horário de trabalho inválido em ' . WEEKDAYS[$wd] . ': o início precisa ser antes do fim.', $url);
                }
                $out[] = [$wd, $s, $e];
            }
        }
        return $out;
    }

    public function delete(int $id): never
    {
        if ((int)DB::val('SELECT COUNT(*) FROM appointments WHERE barber_id = ?', [$id]) > 0) {
            DB::update('barbers', $id, ['active' => 0]);
            flash('ok', 'Este profissional tem histórico, então foi apenas desativado.');
        } else {
            $photo = DB::val('SELECT photo FROM barbers WHERE id = ?', [$id]);
            DB::delete('barbers', $id);
            Uploader::delete($photo ? (string)$photo : null);
            flash('ok', 'Profissional excluído.');
        }
        Audit::log('barber.delete', 'barber', $id);
        $this->redirect('/admin/equipe');
    }
}
