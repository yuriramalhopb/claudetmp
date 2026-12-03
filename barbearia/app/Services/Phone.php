<?php
declare(strict_types=1);

namespace App\Services;

final class Phone
{
    /**
     * Normaliza para só dígitos com DDI (55 por padrão). Retorna null se inválido.
     * Aceita "(11) 99999-8888", "+55 11 99999-8888", "11999998888"...
     */
    public static function normalize(string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', $raw) ?? '';
        $d = ltrim($d, '0');
        if (strlen($d) === 10 || strlen($d) === 11) {   // DDD + número (Brasil)
            $d = '55' . $d;
        }
        if (strlen($d) < 12 || strlen($d) > 15) {
            return null;
        }
        if (str_starts_with($d, '55')) {
            $local = substr($d, 2);
            if (strlen($local) < 10 || strlen($local) > 11) {
                return null;
            }
            // Celular tem 9 depois do DDD
            if (strlen($local) === 11 && $local[2] !== '9') {
                return null;
            }
        }
        return $d;
    }

    public static function format(string $n): string
    {
        if (str_starts_with($n, '55') && in_array(strlen($n), [12, 13], true)) {
            $l = substr($n, 2);
            $ddd = substr($l, 0, 2);
            $rest = substr($l, 2);
            $cut = strlen($rest) === 9 ? 5 : 4;
            return '(' . $ddd . ') ' . substr($rest, 0, $cut) . '-' . substr($rest, $cut);
        }
        return '+' . $n;
    }

    public static function waLink(string $n, string $text = ''): string
    {
        $n = preg_replace('/\D+/', '', $n) ?? '';
        if (strlen($n) === 10 || strlen($n) === 11) {
            $n = '55' . $n;
        }
        return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
    }
}
