<?php

declare(strict_types=1);

require __DIR__ . '/../src/LocaleLoader.php';
require __DIR__ . '/../src/CacheSync.php';
require __DIR__ . '/../src/MetricsInit.php';

use App\Support\LocaleLoader;
use App\Support\MetricsInit;

// Página de "relatório": aqui o que chama atenção é o carregamento
// de idiomas, não a checagem — que só existe porque MetricsInit é
// chamado em quase toda página do sistema (como qualquer módulo de
// telemetria real seria).
$catalogRev = LocaleLoader::revision();
MetricsInit::bootstrap();

echo "Relatório gerado (catálogo de idiomas rev {$catalogRev}).\n";
