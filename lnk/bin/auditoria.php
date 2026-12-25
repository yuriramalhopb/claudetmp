<?php
declare(strict_types=1);

// Confere a assinatura de toda a auditoria. Sai com código 1 se houver problema (serve para o cron).

PHP_SAPI === 'cli' || exit(1);
$app = require __DIR__ . '/../app/bootstrap.php';

$r = $app->auditoria->verificarIntegridade();
echo $r['problema'] ?? "Auditoria íntegra. Registros conferidos: {$r['conferidos']}"
    . ($r['sem_selo'] ? " ({$r['sem_selo']} antigos sem selo)" : '') . '.';
echo "\n";
exit($r['problema'] ? 1 : 0);
