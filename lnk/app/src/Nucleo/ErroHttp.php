<?php
declare(strict_types=1);

namespace Lnk\Nucleo;

final class ErroHttp extends \RuntimeException
{
    public function __construct(public readonly int $status, public readonly string $titulo, string $texto = '')
    {
        parent::__construct($texto);
    }
}
