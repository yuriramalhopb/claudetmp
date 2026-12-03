<?php
declare(strict_types=1);

namespace App\Core;

/** Criptografia simétrica (libsodium) para segredos guardados no banco (tokens de API). */
final class Crypto
{
    private static function key(): string
    {
        $k = (string)env('APP_KEY', '');
        if ($k === '') {
            throw new \RuntimeException('APP_KEY não configurada no .env (rode php bin/install.php).');
        }
        return hash('sha256', $k, true);
    }

    public static function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return 'enc:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key()));
    }

    public static function decrypt(string $stored): ?string
    {
        if (!str_starts_with($stored, 'enc:')) {
            return $stored;
        }
        $raw = base64_decode(substr($stored, 4), true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, self::key());
        return $plain === false ? null : $plain;
    }
}
