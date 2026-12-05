<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;
use App\Core\Session;
use App\Directory\DirectoryFactory;

final class Auth
{
    /** @return array{sam:string,name:string,dn:string,level:string,mail:string}|null */
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        $u = self::user();
        if (!$u) {
            return false;
        }
        $idle = (int) env('SESSION_IDLE_MINUTES', '30') * 60;
        if (time() - ($_SESSION['last'] ?? 0) > $idle) {
            self::forget();
            return false;
        }
        $_SESSION['last'] = time();
        // Reconfere a cada 5 min se a pessoa ainda está no grupo (saiu do N2? perde o acesso na hora).
        if (time() - ($_SESSION['level_checked'] ?? 0) > 300) {
            $level = DirectoryFactory::get()->levelOf($u['dn']);
            if ($level === null) {
                Audit::log(['action' => 'acesso.negado', 'result' => 'negado', 'detail' => 'Removido dos grupos N2/N3 durante a sessão.']);
                self::forget();
                return false;
            }
            $_SESSION['user']['level'] = $level;
            $_SESSION['level_checked'] = time();
        }
        return true;
    }

    /** N3 = acesso total (edita, gerencia destinatários, ignora contas protegidas). */
    public static function isFull(): bool
    {
        return (self::user()['level'] ?? '') === 'N3';
    }

    /** N2 e N3 alteram usuários; quem está logado já pertence a um dos dois grupos. */
    public static function canEdit(): bool
    {
        return in_array(self::user()['level'] ?? '', ['N2', 'N3'], true);
    }

    public static function ip(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR']) && self::trusted($ip)) {
            $cand = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
            if (filter_var($cand, FILTER_VALIDATE_IP)) {
                return $cand;
            }
        }
        return $ip;
    }

    /** TRUSTED_PROXY: IPs ou CIDRs separados por vírgula (ex.: 10.128.0.0/14 no OpenShift). Vazio = não confia. */
    private static function trusted(string $ip): bool
    {
        foreach (array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXY', '')))) as $net) {
            if ($net === $ip) {
                return true;
            }
            if (str_contains($net, '/')) {
                [$base, $bits] = explode('/', $net, 2);
                $a = @inet_pton($ip); $b = @inet_pton($base); $bits = (int) $bits;
                if ($a === false || $b === false || strlen($a) !== strlen($b) || $bits < 0 || $bits > strlen($a) * 8) {
                    continue;
                }
                $full = intdiv($bits, 8); $rest = $bits % 8;
                if (substr($a, 0, $full) !== substr($b, 0, $full)) {
                    continue;
                }
                if ($rest === 0 || ((ord($a[$full]) ^ ord($b[$full])) >> (8 - $rest)) === 0) {
                    return true;
                }
            }
        }
        return false;
    }

    /** @return string|null mensagem de erro (null = logado) */
    public static function attempt(string $login, string $password): ?string
    {
        $login = trim($login);
        $ip = self::ip();
        $lock = (int) env('LOGIN_LOCK_MINUTES', '15');
        $max = (int) env('LOGIN_MAX_ATTEMPTS', '5');
        $since = date('Y-m-d H:i:s', time() - $lock * 60);
        $byIp = (int) Db::val('SELECT COUNT(*) FROM login_attempts WHERE ok = 0 AND ip = ? AND created_at > ?', [$ip, $since]);
        $byLogin = (int) Db::val('SELECT COUNT(*) FROM login_attempts WHERE ok = 0 AND login = ? AND created_at > ?', [mb_strtolower($login), $since]);
        if ($byIp >= $max * 2 || $byLogin >= $max) {
            Audit::log(['action' => 'login.bloqueado', 'result' => 'negado', 'actor_sam' => $login ?: '-', 'detail' => "Muitas tentativas; bloqueado por {$lock} min."]);
            return "Muitas tentativas. Tente novamente em {$lock} minutos.";
        }

        $dir = DirectoryFactory::get();
        $profile = $dir->authenticate($login, $password);
        Db::exec('INSERT INTO login_attempts (ip, login, ok, created_at) VALUES (?,?,?,NOW())', [$ip, mb_strtolower($login), $profile ? 1 : 0]);

        if (!$profile) {
            Audit::log(['action' => 'login.falha', 'result' => 'erro', 'actor_sam' => $login ?: '-', 'detail' => 'Usuário ou senha inválidos no AD.']);
            return 'Usuário ou senha inválidos.';
        }
        $level = $dir->levelOf($profile['dn']);
        if ($level === null) {
            Audit::log(['action' => 'acesso.negado', 'result' => 'negado', 'actor_sam' => $profile['sam'], 'actor_name' => $profile['attrs']['displayName'],
                'detail' => 'Autenticou no AD mas não pertence aos grupos N2/N3.']);
            Notifier::notify('acesso.negado', 'Acesso negado: usuário sem grupo N2/N3', [
                'Usuário' => $profile['sam'] . ' — ' . $profile['attrs']['displayName'], 'Motivo' => 'Autenticou no AD, mas não pertence aos grupos N2/N3.',
            ], [], null, ['actor_sam' => $profile['sam'], 'actor_name' => $profile['attrs']['displayName'], 'actor_level' => '']);
            return 'Você não tem permissão para acessar este sistema (grupo N2/N3 do AD).';
        }
        session_regenerate_id(true);
        $_SESSION['user'] = ['sam' => $profile['sam'], 'name' => $profile['attrs']['displayName'] ?: $profile['sam'], 'dn' => $profile['dn'],
            'level' => $level, 'mail' => $profile['attrs']['mail']];
        $_SESSION['last'] = time();
        $_SESSION['level_checked'] = time();
        Audit::log(['action' => 'login.ok', 'detail' => "Entrou como {$level}."]);
        return null;
    }

    public static function logout(): void
    {
        if (self::user()) {
            Audit::log(['action' => 'logout']);
        }
        self::forget();
    }

    private static function forget(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
