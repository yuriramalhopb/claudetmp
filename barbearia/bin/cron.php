<?php
declare(strict_types=1);

// Rode a cada minuto: * * * * * php /caminho/bin/cron.php
if (PHP_SAPI !== 'cli') {
    exit('CLI apenas');
}
require dirname(__DIR__) . '/app/bootstrap.php';

$summary = \App\Services\Scheduler::run();
if (in_array('-v', $argv, true)) {
    echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
}
