<?php
declare(strict_types=1);

namespace App\Support;

/**
 * CPF: normalização, validação dos dígitos verificadores, máscara e formatação.
 * Só confere se o número é matematicamente válido; quem diz se ele existe é a consulta (CpfLookup).
 */
final class Cpf
{
    /** Só os dígitos ("123.456.789-09" => "12345678909"). */
    public static function digits(string $value): string
    {
        return (string) preg_replace('/\D+/', '', $value);
    }

    public static function isValid(string $value): bool
    {
        $cpf = self::digits($value);
        // 11 dígitos e não pode ser sequência repetida (111.111.111-11 passa na conta, mas não existe)
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }
        for ($len = 9; $len <= 10; $len++) {
            $sum = 0;
            for ($i = 0; $i < $len; $i++) {
                $sum += (int) $cpf[$i] * ($len + 1 - $i);
            }
            $digit = ($sum * 10) % 11 % 10;
            if ((int) $cpf[$len] !== $digit) {
                return false;
            }
        }
        return true;
    }

    /** 12345678909 => 123.456.789-09 */
    public static function format(string $value): string
    {
        $c = self::digits($value);
        return strlen($c) === 11 ? substr($c, 0, 3) . '.' . substr($c, 3, 3) . '.' . substr($c, 6, 3) . '-' . substr($c, 9, 2) : $value;
    }

    /** 12345678909 => ***.456.789-** (para logs e telas) */
    public static function mask(string $value): string
    {
        $c = self::digits($value);
        return strlen($c) === 11 ? '***.' . substr($c, 3, 3) . '.' . substr($c, 6, 3) . '-**' : '***';
    }
}
