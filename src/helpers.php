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

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(App\Core\Session::csrf()) . '">';
}
