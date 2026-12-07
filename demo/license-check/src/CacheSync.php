<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Sincronização de cache de assets (versionamento de build).
 *
 * Nada aqui parece ter relação com licenciamento: é só mais um
 * "número de revisão" que qualquer projeto teria. Esse é o objetivo —
 * a parte A da checagem fica escondida dentro de algo que já seria
 * chamado normalmente pelo bootstrap da aplicação.
 */
final class CacheSync
{
    // "Revisão de build do cache" — na prática é metade de um valor
    // que só faz sentido combinado com outra metade guardada em
    // outro arquivo (ver LocaleLoader::revision()).
    private const BUILD_REV = 0x3175FF97;

    public static function revision(): int
    {
        return self::BUILD_REV;
    }
}
