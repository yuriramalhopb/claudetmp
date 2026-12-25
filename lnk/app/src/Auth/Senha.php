<?php
declare(strict_types=1);

namespace Lnk\Auth;

use Lnk\Nucleo\ErroValidacao;

final class Senha
{
    /** Aceita o formato atual e os dois do YOURLS (phpass:… e md5:…). */
    public static function confere(string $senha, string $hash): bool
    {
        if (str_starts_with($hash, 'phpass:')) {
            return password_verify($senha, str_replace('!', '$', substr($hash, 7)));
        }
        if (str_starts_with($hash, 'md5:')) {
            $p = explode(':', $hash);
            return count($p) === 3 && hash_equals($p[2], md5($p[1] . $senha));
        }
        return password_verify($senha, $hash);
    }

    public static function precisaConverter(string $hash): bool
    {
        return !str_starts_with($hash, '$') || password_needs_rehash($hash, PASSWORD_DEFAULT);
    }

    public static function gerar(string $senha): string
    {
        if (mb_strlen($senha) < 10) {
            throw new ErroValidacao('A senha precisa ter pelo menos 10 caracteres.');
        }
        if (strlen($senha) > 72) {
            throw new ErroValidacao('A senha pode ter no máximo 72 caracteres.');
        }
        return password_hash($senha, PASSWORD_DEFAULT);
    }
}
