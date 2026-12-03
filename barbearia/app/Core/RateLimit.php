<?php
declare(strict_types=1);

namespace App\Core;

/** Limitador simples guardado no MySQL (funciona em hospedagem compartilhada). */
final class RateLimit
{
    public static function hit(string $key): void
    {
        DB::insert('rate_hits', ['k' => substr($key, 0, 190), 'created_at' => now()]);
    }

    public static function count(string $key, int $windowSeconds): int
    {
        return (int)DB::val(
            'SELECT COUNT(*) FROM rate_hits WHERE k = ? AND created_at >= ?',
            [substr($key, 0, 190), date('Y-m-d H:i:s', time() - $windowSeconds)]
        );
    }

    public static function clear(string $key): void
    {
        DB::run('DELETE FROM rate_hits WHERE k = ?', [substr($key, 0, 190)]);
    }

    /** Registra e devolve true se ainda está dentro do limite. */
    public static function allow(string $key, int $max, int $windowSeconds): bool
    {
        if (self::count($key, $windowSeconds) >= $max) {
            return false;
        }
        self::hit($key);
        return true;
    }

    public static function prune(): void
    {
        DB::run('DELETE FROM rate_hits WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }
}
