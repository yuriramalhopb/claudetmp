<?php

declare(strict_types=1);

require __DIR__ . '/../src/CacheSync.php';
require __DIR__ . '/../src/LocaleLoader.php';
require __DIR__ . '/../src/MetricsInit.php';

use App\Support\MetricsInit;

// Página do dashboard: só chama MetricsInit::bootstrap(), igual a
// qualquer outra parte do sistema chamaria pra "iniciar telemetria".
// Mesmo que alguém remova a chamada aqui, index.php e relatorio.php
// continuam chamando a checagem em outro ponto do fluxo.
MetricsInit::bootstrap();

echo "Dashboard carregado normalmente.\n";
