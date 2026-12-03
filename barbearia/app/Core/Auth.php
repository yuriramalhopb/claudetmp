<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $id = Session::get('uid');
        if (!$id) {
            return null;
        }
        // Expira por inatividade (8h) e se o navegador mudou.
        $last = (int)Session::get('last', 0);
        $ua = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
        if (($last && time() - $last > 8 * 3600) || Session::get('ua') !== $ua) {
            Session::destroy();
            return null;
        }
        $u = DB::one(
            'SELECT u.*, b.name AS barber_name FROM users u LEFT JOIN barbers b ON b.id = u.barber_id WHERE u.id = ? AND u.active = 1',
            [$id]
        );
        if (!$u) {
            Session::destroy();
            return null;
        }
        Session::put('last', time());
        return self::$user = $u;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function is(string ...$roles): bool
    {
        $r = self::role();
        return $r !== null && in_array($r, $roles, true);
    }

    /** Barbeiro logado (só quando o perfil é "barber"). */
    public static function barberId(): ?int
    {
        $u = self::user();
        return $u && $u['role'] === 'barber' && $u['barber_id'] ? (int)$u['barber_id'] : null;
    }

    /** Retorna null em caso de sucesso, ou a mensagem de erro. */
    public static function attempt(string $email, string $password, string $ip): ?string
    {
        $email = mb_strtolower(trim($email));
        if (RateLimit::count('login:' . $email, 900) >= 5 || RateLimit::count('login-ip:' . $ip, 900) >= 25) {
            return 'Muitas tentativas. Aguarde 15 minutos e tente de novo.';
        }
        $u = DB::one('SELECT * FROM users WHERE email = ? AND active = 1', [$email]);
        // Sempre roda um verify para não vazar (por tempo) se o e-mail existe.
        $hash = $u['password_hash'] ?? password_hash('x', PASSWORD_DEFAULT);
        $ok = password_verify($password, $hash) && $u;
        if (!$ok) {
            RateLimit::hit('login:' . $email);
            RateLimit::hit('login-ip:' . $ip);
            return 'E-mail ou senha incorretos.';
        }
        if (password_needs_rehash($u['password_hash'], self::algo())) {
            DB::update('users', (int)$u['id'], ['password_hash' => self::hash($password)]);
        }
        DB::update('users', (int)$u['id'], ['last_login_at' => now()]);
        RateLimit::clear('login:' . $email);
        self::login($u);
        return null;
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::put('uid', (int)$user['id']);
        Session::put('last', time());
        Session::put('ua', hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? ''));
        Session::put('_csrf', bin2hex(random_bytes(32)));
        self::$loaded = false;
        self::$user = null;
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user = null;
        self::$loaded = true;
    }

    public static function hash(string $password): string
    {
        return password_hash($password, self::algo());
    }

    private static function algo(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    }

    /** Política mínima de senha. Retorna mensagem de erro ou null. */
    public static function passwordError(string $p): ?string
    {
        if (strlen($p) < 8) {
            return 'A senha precisa ter pelo menos 8 caracteres.';
        }
        if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
            return 'A senha precisa ter letras e números.';
        }
        return null;
    }
}
