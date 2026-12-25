<?php
declare(strict_types=1);

namespace Lnk\Nucleo;

final class Texto
{
    public static function corta(string $s, int $max): string
    {
        return mb_substr(mb_scrub($s, 'UTF-8'), 0, $max, 'UTF-8');
    }

    public static function like(string $s): string
    {
        return '%' . addcslashes($s, '%_\\') . '%';
    }
}
