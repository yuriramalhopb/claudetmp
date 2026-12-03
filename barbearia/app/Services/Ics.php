<?php
declare(strict_types=1);

namespace App\Services;

final class Ics
{
    public static function appointment(array $ctx): string
    {
        $esc = static fn(string $s): string => str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], $s);
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Barbearia//Agendamento//PT-BR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:appt-' . $ctx['id'] . '@' . (parse_url(abs_url('/'), PHP_URL_HOST) ?: 'barbearia'),
            'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DTSTART:' . gmdate('Ymd\THis\Z', strtotime($ctx['starts_at'])),
            'DTEND:' . gmdate('Ymd\THis\Z', strtotime($ctx['ends_at'])),
            'SUMMARY:' . $esc((string)setting('shop_name') . ' — ' . $ctx['services_names']),
            'DESCRIPTION:' . $esc('Profissional: ' . $ctx['bname'] . "\nGerenciar: " . abs_url('/agendamento/' . $ctx['token'])),
            'LOCATION:' . $esc((string)setting('shop_address', '')),
            'BEGIN:VALARM',
            'TRIGGER:-PT2H',
            'ACTION:DISPLAY',
            'DESCRIPTION:Horário na barbearia em 2 horas',
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ];
        return implode("\r\n", $lines) . "\r\n";
    }
}
