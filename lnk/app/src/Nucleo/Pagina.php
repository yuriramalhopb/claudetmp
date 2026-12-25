<?php
declare(strict_types=1);

namespace Lnk\Nucleo;

final class Pagina
{
    public function __construct(
        public readonly array $itens,
        public readonly int $numero,
        public readonly bool $temMais,
    ) {}
}
