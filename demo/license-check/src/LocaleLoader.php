<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Carregamento de catálogo de idiomas (i18n).
 *
 * De novo: parece só "mais um módulo de infraestrutura". A parte B
 * da checagem fica aqui, longe do arquivo que guarda a parte A e do
 * arquivo que realmente faz a validação (MetricsInit).
 */
final class LocaleLoader
{
    // "Revisão de catálogo de idiomas" — metade B do valor combinado.
    private const CATALOG_REV = 0x5A3C9E17;

    public static function revision(): int
    {
        return self::CATALOG_REV;
    }
}
