<?php
declare(strict_types=1);

namespace Lnk\Seguranca;

/** Código de 6 dígitos dos aplicativos autenticadores (RFC 6238). */
final class Totp
{
    private const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const PERIODO = 30;

    public static function novoSegredo(): string
    {
        return self::base32(random_bytes(20));
    }

    public static function codigo(string $segredo, int $contador): string
    {
        $h = hash_hmac('sha1', pack('J', $contador), self::deBase32($segredo), true);
        $i = ord($h[19]) & 0x0f;
        $n = unpack('N', substr($h, $i, 4))[1] & 0x7fffffff;
        return str_pad((string) ($n % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Aceita um período para trás ou para frente (relógio do celular).
     * @return int|null o período usado, para não aceitar o mesmo código duas vezes
     */
    public static function conferir(string $segredo, string $codigo, int $ultimoUsado = 0, ?int $agora = null): ?int
    {
        $codigo = preg_replace('/\s+/', '', $codigo);
        $atual = intdiv($agora ?? time(), self::PERIODO);
        foreach ([0, -1, 1] as $desvio) {
            $contador = $atual + $desvio;
            if ($contador > $ultimoUsado && hash_equals(self::codigo($segredo, $contador), $codigo)) {
                return $contador;
            }
        }
        return null;
    }

    public static function endereco(string $segredo, string $login, string $emissor): string
    {
        return 'otpauth://totp/' . rawurlencode("$emissor:$login") . "?secret=$segredo&issuer=" . rawurlencode($emissor);
    }

    public static function base32(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $b) {
            $bits .= str_pad(decbin(ord($b)), 8, '0', STR_PAD_LEFT);
        }
        $saida = '';
        foreach (str_split($bits, 5) as $grupo) {
            $saida .= self::ALFABETO[bindec(str_pad($grupo, 5, '0'))];
        }
        return $saida;
    }

    private static function deBase32(string $texto): string
    {
        $bits = '';
        foreach (str_split($texto) as $c) {
            $bits .= str_pad(decbin((int) strpos(self::ALFABETO, $c)), 5, '0', STR_PAD_LEFT);
        }
        $bytes = '';
        foreach (str_split($bits, 8) as $grupo) {
            if (strlen($grupo) === 8) {
                $bytes .= chr(bindec($grupo));
            }
        }
        return $bytes;
    }
}
