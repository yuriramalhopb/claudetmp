<?php
declare(strict_types=1);

function env(string $key, ?string $default = null): ?string
{
    return App\Core\Env::get($key, $default);
}

function env_bool(string $key, bool $default = false): bool
{
    $v = env($key);
    return $v === null || $v === '' ? $default : in_array(strtolower($v), ['1', 'true', 'yes', 'on', 'sim'], true);
}

function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return rtrim((string) env('APP_URL', ''), '/') . '/' . ltrim($path, '/');
}

function mask_email(string $email): string
{
    [$u, $d] = array_pad(explode('@', $email, 2), 2, '');
    return substr($u, 0, 1) . str_repeat('•', max(2, strlen($u) - 1)) . '@' . substr($d, 0, 1) . str_repeat('•', 3) . substr((string) strrchr($d, '.'), 0);
}

function fmt_dt(?string $dt, string $format = 'd/m/Y H:i'): string
{
    return $dt ? date($format, strtotime($dt)) : '—';
}

/** "há 5 min", "há 2 h", "ontem 14:10", "03/12 09:00" */
function ago(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    $t = strtotime($dt);
    $d = time() - $t;
    if ($d < 60) { return 'agora há pouco'; }
    if ($d < 3600) { return 'há ' . intdiv($d, 60) . ' min'; }
    if ($d < 86400 && date('Y-m-d', $t) === date('Y-m-d')) { return 'há ' . intdiv($d, 3600) . ' h'; }
    if (date('Y-m-d', $t) === date('Y-m-d', strtotime('-1 day'))) { return 'ontem ' . date('H:i', $t); }
    return date('d/m H:i', $t);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(App\Core\Session::csrf()) . '">';
}

/** Log de erro em stderr (vira log do pod/container); nunca grava segredo nem senha. */
function app_log(string $msg): void
{
    file_put_contents('php://stderr', '[' . date('c') . '] ' . $msg . "\n");
}
