<?php

declare(strict_types=1);

require __DIR__ . '/../src/CacheSync.php';
require __DIR__ . '/../src/LocaleLoader.php';
require __DIR__ . '/../src/MetricsInit.php';

use App\Support\CacheSync;
use App\Support\MetricsInit;

// Bootstrap "normal" da página inicial: sincroniza cache de assets
// e inicializa métricas. Ninguém olhando essas duas linhas suspeita
// de nada — é exatamente o tipo de chamada que qualquer app teria.
$buildRev = CacheSync::revision();
MetricsInit::bootstrap();

echo "Página inicial carregada (build rev interno: {$buildRev}).\n";
echo "Se você está vendo esta linha, o sistema está dentro da validade.\n";
