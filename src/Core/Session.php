<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with((string) env('APP_URL'), 'https://');
        session_name($https ? '__Host-alterarad' : 'alterarad');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        $ttl = max(5, (int) env('SESSION_IDLE_MINUTES', '30')) * 60;
        if (env('SESSION_DRIVER', 'db') === 'db') {
            session_set_save_handler(new DbSessionHandler($ttl), true);
        }
        ini_set('session.gc_maxlifetime', (string) $ttl);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        session_start();
    }

    public static function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function checkCsrf(?string $token): bool
    {
        return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    public static function flash(string $type, string $msg): void
    {
        $_SESSION['flash'][] = [$type, $msg];
    }

    /** @return list<array{0:string,1:string}> */
    public static function pullFlash(): array
    {
        $f = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $f;
    }
}
