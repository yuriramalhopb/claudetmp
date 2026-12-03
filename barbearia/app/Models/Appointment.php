<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;

final class Appointment
{
    /** SELECT padrão com cliente, profissional e nomes dos serviços. */
    public const BASE = "SELECT a.*, c.name AS cname, c.phone AS cphone, c.whatsapp_optin, b.name AS bname,
        (SELECT GROUP_CONCAT(s.name ORDER BY s.id SEPARATOR ', ') FROM appointment_services s WHERE s.appointment_id = a.id) AS services_names
        FROM appointments a JOIN customers c ON c.id = a.customer_id JOIN barbers b ON b.id = a.barber_id";

    public static function find(int $id): ?array
    {
        return DB::one(self::BASE . ' WHERE a.id = ?', [$id]);
    }
}
