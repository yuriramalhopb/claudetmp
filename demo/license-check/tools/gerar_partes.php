<?php

declare(strict_types=1);

/**
 * Gera as duas constantes ofuscadas (parte A e parte B) a partir de
 * uma data de expiração real, pra colar em CacheSync.php e
 * LocaleLoader.php. Rode assim:
 *
 *   php tools/gerar_partes.php "2027-06-30 23:59:59" "0x5A3C9E17"
 *
 * O segundo argumento (a máscara) é opcional — se não passar, uma
 * é sorteada. Guarde a máscara e o resultado em lugar seguro: quem
 * tiver os dois sabe reconstruir a data de expiração.
 */

$dataExpiracao = $argv[1] ?? null;
if ($dataExpiracao === null) {
    fwrite(STDERR, "Uso: php gerar_partes.php \"AAAA-MM-DD HH:MM:SS\" [mascara_hex]\n");
    exit(1);
}

$exp = strtotime($dataExpiracao . ' UTC');
if ($exp === false) {
    fwrite(STDERR, "Data inválida.\n");
    exit(1);
}

$mascara = isset($argv[2])
    ? (int) hexdec(ltrim($argv[2], '0xX'))
    : random_int(0, 0x7FFFFFFF);

$parteA = $exp ^ $mascara;

printf("Data de expiração : %s (timestamp %d)\n", date('Y-m-d H:i:s', $exp), $exp);
printf("Máscara (parte B) : 0x%08X\n", $mascara);
printf("Parte A           : 0x%08X\n", $parteA);
printf("\n");
printf("Cole em CacheSync.php   -> private const BUILD_REV   = 0x%08X;\n", $parteA);
printf("Cole em LocaleLoader.php -> private const CATALOG_REV = 0x%08X;\n", $mascara);
