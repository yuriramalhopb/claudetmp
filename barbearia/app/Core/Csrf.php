<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        $t = Session::get('_csrf');
        if (!is_string($t) || strlen($t) < 32) {
            $t = bin2hex(random_bytes(32));
            Session::put('_csrf', $t);
        }
        return $t;
    }

    public static function verify(Request $req): void
    {
        $sent = (string)($req->post['_token'] ?? $req->header('X-CSRF-Token'));
        $real = (string)Session::get('_csrf', '');
        if ($real === '' || $sent === '' || !hash_equals($real, $sent)) {
            throw new HttpException(419, 'Sua sessão expirou. Volte, recarregue a página e tente de novo.');
        }
    }
}
