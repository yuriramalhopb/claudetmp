<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\DB;
use App\Models\Setting;

/** Criação, remarcação e cancelamento de agendamentos (com trava contra horário duplicado). */
final class Booking
{
    /**
     * @param array{name:string,phone:string,email?:string,birthday?:string,optin?:bool,services:int[],barber_id?:int,
     *              date:string,time:string,notes?:string,source?:string,created_by?:?int,force?:bool,status?:string} $in
     * @return int id do agendamento
     */
    public static function create(array $in): int
    {
        $source = in_array($in['source'] ?? 'online', ['online', 'admin', 'walkin'], true) ? ($in['source'] ?? 'online') : 'online';
        $online = $source === 'online';
        $name = trim((string)($in['name'] ?? ''));
        if (mb_strlen($name) < 2) {
            throw new BookingException('Informe seu nome.');
        }
        $phone = Phone::normalize((string)($in['phone'] ?? ''));
        if (!$phone) {
            throw new BookingException('Informe um WhatsApp válido com DDD, por exemplo (11) 99999-8888.');
        }
        $date = (string)($in['date'] ?? '');
        $time = (string)($in['time'] ?? '');
        if (!is_valid_date($date) || !is_valid_time($time)) {
            throw new BookingException('Escolha uma data e um horário.');
        }
        $services = array_values(array_unique(array_map('intval', $in['services'] ?? [])));
        if (!$services) {
            throw new BookingException('Escolha pelo menos um serviço.');
        }
        $force = !empty($in['force']) && !$online;
        $startTs = strtotime($date . ' ' . $time);
        $barberId = (int)($in['barber_id'] ?? 0);

        if ($online) {
            $free = Availability::slots($date, $services, $barberId ?: null)[$time] ?? [];
            if (!$free) {
                throw new BookingException('Esse horário acabou de ser ocupado. Escolha outro, por favor.');
            }
            $barberId = $barberId ?: self::leastBusy($free, $date);
        } elseif ($barberId <= 0) {
            throw new BookingException('Escolha o profissional.');
        }

        $status = $in['status'] ?? ($online ? (Setting::bool('auto_confirm') ? 'confirmed' : 'pending') : 'confirmed');
        if (!in_array($status, ['pending', 'confirmed'], true)) {
            $status = 'confirmed';
        }

        $id = DB::tx(function () use ($in, $name, $phone, $date, $time, $services, $force, $startTs, $barberId, $online, $source, $status): int {
            if (!DB::val('SELECT id FROM barbers WHERE id = ? AND active = 1 FOR UPDATE', [$barberId])) {
                throw new BookingException('Profissional indisponível.');
            }
            $q = Catalog::quote($services, $barberId, $online);
            if (!$q) {
                throw new BookingException('Esse profissional não realiza um dos serviços escolhidos.');
            }
            $endTs = $startTs + $q['duration'] * 60;
            if (!$force && !Availability::isFree($barberId, $startTs, $endTs, null, $online)) {
                throw new BookingException('Esse horário não está mais disponível. Escolha outro, por favor.');
            }

            $customerId = self::upsertCustomer($name, $phone, $in, $source);
            if ($online) {
                $active = (int)DB::val(
                    "SELECT COUNT(*) FROM appointments WHERE customer_id = ? AND status IN ('pending','confirmed') AND starts_at > ?",
                    [$customerId, now()]
                );
                if ($active >= max(1, Setting::int('max_active_per_phone', 3))) {
                    throw new BookingException('Você já tem agendamentos em aberto. Cancele um deles ou fale com a gente pelo WhatsApp.');
                }
            }
            $apptId = DB::insert('appointments', [
                'customer_id' => $customerId,
                'barber_id' => $barberId,
                'starts_at' => date('Y-m-d H:i:s', $startTs),
                'ends_at' => date('Y-m-d H:i:s', $endTs),
                'status' => $status,
                'source' => $source,
                'services_total' => $q['price'],
                'notes' => mb_substr(trim((string)($in['notes'] ?? '')), 0, 500) ?: null,
                'token' => bin2hex(random_bytes(20)),
                'created_by' => $in['created_by'] ?? null,
                'booked_at' => now(),
            ]);
            foreach ($q['items'] as $it) {
                DB::insert('appointment_services', [
                    'appointment_id' => $apptId,
                    'service_id' => $it['id'],
                    'name' => $it['name'],
                    'price' => $it['price'],
                    'duration_min' => $it['duration_min'],
                ]);
            }
            return $apptId;
        });

        Audit::log('appointment.create', 'appointment', $id, $source);
        Messages::onCreated($id);
        return $id;
    }

    /**
     * @param string $by 'customer' | 'staff'
     */
    public static function reschedule(int $id, string $date, string $time, string $by = 'staff', ?int $barberId = null, bool $force = false): void
    {
        if (!is_valid_date($date) || !is_valid_time($time)) {
            throw new BookingException('Escolha uma data e um horário.');
        }
        $startTs = strtotime($date . ' ' . $time);
        DB::tx(function () use ($id, $startTs, $by, $barberId, $force): void {
            $a = DB::one('SELECT * FROM appointments WHERE id = ? FOR UPDATE', [$id]);
            if (!$a || !in_array($a['status'], ['pending', 'confirmed'], true)) {
                throw new BookingException('Este agendamento não pode mais ser remarcado.');
            }
            $barber = $barberId ?: (int)$a['barber_id'];
            if (!DB::val('SELECT id FROM barbers WHERE id = ? AND active = 1 FOR UPDATE', [$barber])) {
                throw new BookingException('Profissional indisponível.');
            }
            $dur = strtotime($a['ends_at']) - strtotime($a['starts_at']);
            $endTs = $startTs + $dur;
            $customer = $by === 'customer';
            if ($customer && $startTs < time() + Setting::int('min_notice_min', 60) * 60) {
                throw new BookingException('Esse horário é muito próximo. Escolha outro.');
            }
            if (!($force && !$customer) && !Availability::isFree($barber, $startTs, $endTs, $id, $customer)) {
                throw new BookingException('Esse horário não está mais disponível. Escolha outro, por favor.');
            }
            $status = $a['status'];
            if ($customer && !Setting::bool('auto_confirm')) {
                $status = 'pending';
            }
            DB::update('appointments', $id, [
                'starts_at' => date('Y-m-d H:i:s', $startTs),
                'ends_at' => date('Y-m-d H:i:s', $endTs),
                'barber_id' => $barber,
                'status' => $status,
                'booked_at' => now(),
            ]);
        });
        Audit::log('appointment.reschedule', 'appointment', $id, $by);
        Messages::cancelPending($id, ['reminder_24h', 'reminder_2h', 'review_request']);
        Messages::onRescheduled($id, $by);
    }

    public static function cancel(int $id, string $by = 'staff', string $reason = ''): void
    {
        $changed = DB::run(
            "UPDATE appointments SET status = 'cancelled', cancelled_by = ?, cancel_reason = ? WHERE id = ? AND status IN ('pending','confirmed')",
            [$by === 'customer' ? 'customer' : 'staff', mb_substr($reason, 0, 255) ?: null, $id]
        );
        if ($changed < 1) {
            throw new BookingException('Este agendamento não pode mais ser cancelado.');
        }
        Audit::log('appointment.cancel', 'appointment', $id, $by);
        Messages::cancelPending($id, ['received', 'confirmation', 'reschedule', 'reminder_24h', 'reminder_2h', 'review_request']);
        Messages::onCancelled($id, $by);
    }

    public static function confirm(int $id): void
    {
        if (DB::run("UPDATE appointments SET status = 'confirmed' WHERE id = ? AND status = 'pending'", [$id]) > 0) {
            Audit::log('appointment.confirm', 'appointment', $id);
            Messages::cancelPending($id, ['received']);
            Messages::onConfirmed($id);
        }
    }

    /** O cliente pode cancelar/remarcar pelo link? */
    public static function customerCanChange(array $appt): bool
    {
        if (!in_array($appt['status'], ['pending', 'confirmed'], true)) {
            return false;
        }
        $limit = Setting::int('cancel_limit_hours', 2) * 3600;
        return strtotime($appt['starts_at']) - time() >= $limit;
    }

    private static function upsertCustomer(string $name, string $phone, array $in, string $source): int
    {
        $row = DB::one('SELECT * FROM customers WHERE phone = ? FOR UPDATE', [$phone]);
        $birthday = (string)($in['birthday'] ?? '');
        $birthday = is_valid_date($birthday) ? $birthday : null;
        $email = filter_var($in['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null;
        if ($row) {
            if ($row['blocked']) {
                throw new BookingException('Não foi possível concluir o agendamento. Fale com a barbearia pelo WhatsApp.');
            }
            $upd = [];
            if (!$row['email'] && $email) {
                $upd['email'] = $email;
            }
            if (!$row['birthday'] && $birthday) {
                $upd['birthday'] = $birthday;
            }
            if (array_key_exists('optin', $in) && (int)$in['optin'] !== (int)$row['whatsapp_optin'] && $source === 'online') {
                $upd['whatsapp_optin'] = $in['optin'] ? 1 : 0;
            }
            if ($upd) {
                DB::update('customers', (int)$row['id'], $upd);
            }
            return (int)$row['id'];
        }
        return DB::insert('customers', [
            'name' => mb_substr($name, 0, 120),
            'phone' => $phone,
            'email' => $email,
            'birthday' => $birthday,
            'whatsapp_optin' => array_key_exists('optin', $in) ? ($in['optin'] ? 1 : 0) : 1,
            'source' => $source,
        ]);
    }

    /** Entre os profissionais livres, escolhe o que tem menos atendimentos no dia. */
    private static function leastBusy(array $barberIds, string $date): int
    {
        $best = $barberIds[0];
        $bestCount = PHP_INT_MAX;
        foreach ($barberIds as $bid) {
            $c = (int)DB::val(
                "SELECT COUNT(*) FROM appointments WHERE barber_id = ? AND DATE(starts_at) = ? AND status NOT IN ('cancelled','no_show')",
                [$bid, $date]
            );
            if ($c < $bestCount) {
                $best = $bid;
                $bestCount = $c;
            }
        }
        return (int)$best;
    }
}
