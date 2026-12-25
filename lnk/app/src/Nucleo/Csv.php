<?php
declare(strict_types=1);

namespace Lnk\Nucleo;

/** Envia um CSV para download, linha a linha e sem limite de tamanho. */
final class Csv
{
    public static function enviar(string $nome, array $cabecalho, iterable $linhas): void
    {
        set_time_limit(0);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nome . '-' . date('Ymd-His') . '.csv"');
        $saida = fopen('php://output', 'w');
        fwrite($saida, "\xEF\xBB\xBF");
        self::linha($saida, $cabecalho);
        foreach ($linhas as $campos) {
            self::linha($saida, $campos);
        }
    }

    /** Planilhas executam células que começam com = + - @; o apóstrofo impede. */
    private static function linha($saida, array $campos): void
    {
        fputcsv($saida, array_map(function ($v) {
            $v = (string) $v;
            return $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'$v" : $v;
        }, $campos), ';', '"', '');
    }
}
